<?php
/**
 * VELTREX ESPORTS — generic secure admin CRUD engine.
 *
 * One config per module; supports Create / Read / Update / Delete,
 * search, filters, sorting, pagination, confirmation dialogs, CSRF,
 * role-based permissions, image uploads, audit log.
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/uploads.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/admin-crud-view.php';

/**
 * Render + handle a full CRUD admin page.
 * The calling page must have already enforced admin_require('perm.view').
 */
function admin_crud(array $cfg): void
{
    $table   = $cfg['table'];
    $title   = $cfg['title'];
    $perm    = $cfg['perm'];
    $fields  = $cfg['fields'];
    $pk      = $cfg['pk'] ?? 'id';
    $action  = $_GET['action'] ?? 'list';
    $base    = vtx_base_path();
    $self    = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
    $self    = $self === false ? '' : $self;

    $safeTable = preg_replace('/[^a-z0-9_]/', '', $table) ?? '';
    $safePk    = preg_replace('/[^a-z0-9_]/', '', $pk) ?? 'id';

    // --------------------------------------------------------------
    // Handle POST actions
    // --------------------------------------------------------------
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $postAction = (string) ($_POST['_action'] ?? '');

        if ($postAction === 'delete') {
            admin_require($perm . '.delete');
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                admin_crud_delete($cfg, $id, $safeTable, $safePk);
            }
            flash('success', $title . ' deleted.');
            redirect($self);
        }

        $isEdit = $postAction === 'update';
        admin_require($isEdit ? $perm . '.update' : $perm . '.create');

        $id   = $isEdit ? (int) ($_POST['id'] ?? 0) : 0;
        $data = admin_crud_collect($fields, $_POST, $cfg, $id);

        // validation
        $errors = admin_crud_validate($fields, $data, $table, $safePk, $id);
        if ($errors) {
            foreach ($errors as $msg) { flash('error', $msg); }
            remember_old($_POST);
            redirect($self . '?action=' . ($isEdit ? 'edit&id=' . $id : 'create'));
        }

        // handle image uploads
        $data = admin_crud_handle_uploads($fields, $cfg, $data, $id);

        // slug generation
        if (!empty($cfg['slug_field'])) {
            $slugField = $cfg['slug_field'];
            $source    = $cfg['slug_from'] ?? 'name';
            $baseSlug  = trim((string) ($data[$slugField] ?? ''));
            if ($baseSlug === '') {
                $baseSlug = slugify((string) ($data[$source] ?? $title));
            } else {
                $baseSlug = slugify($baseSlug);
            }
            $data[$slugField] = unique_slug($safeTable, $slugField, $baseSlug, $id ?: null);
        }

        // user callback
        if (isset($cfg['prepare']) && is_callable($cfg['prepare'])) {
            $data = ($cfg['prepare'])($data, $_POST, $id);
        }

        try {
            if ($isEdit) {
                $set   = [];
                $params= [];
                foreach ($data as $col => $val) {
                    $set[] = "`{$col}` = ?";
                    $params[] = $val;
                }
                $set[] = "`updated_at` = NOW()";
                $params[] = $id;
                $sql = "UPDATE `{$safeTable}` SET " . implode(', ', $set) . " WHERE `{$safePk}` = ?";
                VeltrexDatabase::query($sql, $params);
                admin_audit(admin_id(), 'update', $safeTable, $id, null);
            } else {
                $cols   = array_keys($data);
                $colsSql= implode(',', array_map(fn($c) => "`{$c}`", $cols));
                $place  = implode(',', array_fill(0, count($cols), '?'));
                $params = array_values($data);
                $sql    = "INSERT INTO `{$safeTable}` ({$colsSql}, created_at, updated_at) VALUES ({$place}, NOW(), NOW())";
                $newId  = VeltrexDatabase::insert($sql, $params);
                admin_audit(admin_id(), 'create', $safeTable, (int) $newId, null);
            }
            if (isset($cfg['after_save']) && is_callable($cfg['after_save'])) {
                ($cfg['after_save'])($data, $id ?: (int) ($newId ?? 0), $isEdit);
            }
            flash('success', $title . ($isEdit ? ' updated.' : ' created.'));
        } catch (Throwable $e) {
            error_log('[VELTREX admin-crud] ' . $e->getMessage());
            flash('error', 'Could not save. ' . (vtx_config('app.debug') ? $e->getMessage() : 'Please check your input and try again.'));
        }
        clear_old();
        redirect($self);
    }

    // --------------------------------------------------------------
    // VIEW (read-only complete record)
    // --------------------------------------------------------------
    if ($action === 'view') {
        admin_require($perm . '.view');
        $id = (int) ($_GET['id'] ?? 0);
        try {
            $row = VeltrexDatabase::fetch("SELECT * FROM `{$safeTable}` WHERE `{$safePk}` = ? LIMIT 1", [$id]) ?? [];
        } catch (Throwable $e) { $row = []; }
        if (!$row) { flash('error', 'Record not found.'); redirect($self); }
        admin_crud_render_view($cfg, $row, $self, $fields);
        return;
    }

    // --------------------------------------------------------------
    // CREATE / EDIT forms
    // --------------------------------------------------------------
    if ($action === 'create' || $action === 'edit') {
        $isEdit = $action === 'edit';
        admin_require($perm . ($isEdit ? '.update' : '.create'));
        $row = [];
        if ($isEdit) {
            $id = (int) ($_GET['id'] ?? 0);
            try {
                $row = VeltrexDatabase::fetch("SELECT * FROM `{$safeTable}` WHERE `{$safePk}` = ? LIMIT 1", [$id]) ?? [];
            } catch (Throwable $e) { $row = []; }
            if (!$row) { flash('error', 'Record not found.'); redirect($self); }
        }
        admin_crud_render_form($cfg, $row, $isEdit, $self, $fields);
        return;
    }

    // --------------------------------------------------------------
    // LIST
    // --------------------------------------------------------------
    $perPage = (int) ($cfg['per_page'] ?? 20);
    $page    = max(1, (int) ($_GET['page'] ?? 1));
    $search  = trim((string) ($_GET['q'] ?? ''));
    $sort    = (string) ($_GET['sort'] ?? ($cfg['default_sort'] ?? $safePk));
    $dir     = strtoupper((string) ($_GET['dir'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

    // whitelist sortable columns
    $sortable = array_map(fn($c) => $c['key'], array_filter($cfg['list_columns'], fn($c) => !empty($c['sortable'])));
    $sortable[] = $safePk;
    if (!in_array($sort, $sortable, true)) { $sort = $cfg['default_sort'] ?? $safePk; }
    // disallow injection: only word chars + dots
    if (!preg_match('/^[a-zA-Z0-9_.]+$/', $sort)) { $sort = $safePk; }

    $where  = ['1=1'];
    $params = [];
    if ($search !== '' && !empty($cfg['search_fields'])) {
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $search) . '%';
        $ors  = [];
        foreach ($cfg['search_fields'] as $sf) {
            if (!preg_match('/^[a-zA-Z0-9_.]+$/', $sf)) continue;
            $ors[] = "`{$sf}` LIKE ?";
            $params[] = $like;
        }
        if ($ors) { $where[] = '(' . implode(' OR ', $ors) . ')'; }
    }
    // filters
    $activeFilters = [];
    foreach (($cfg['filters'] ?? []) as $filter) {
        $fkey = $filter['key'];
        $fval = $_GET['f_' . $fkey] ?? '';
        if (is_string($fval) && $fval !== '') {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $fkey)) continue;
            $where[] = "`{$fkey}` = ?";
            $params[] = $fval;
            $activeFilters['f_' . $fkey] = $fval;
        }
    }
    // base where (e.g. exclude archived)
    if (!empty($cfg['base_where'])) { $where[] = $cfg['base_where']; }

    $whereSql = implode(' AND ', $where);
    try {
        $total = VeltrexDatabase::count("SELECT COUNT(*) FROM `{$safeTable}` WHERE {$whereSql}", $params);
    } catch (Throwable $e) { $total = 0; }

    $pg = paginate($total, $perPage, $page, admin_query_url($activeFilters + ['q' => $search, 'sort' => $sort, 'dir' => $dir], $self));
    $orderSql = $sort . ' ' . $dir;
    // stable secondary order
    $orderSql .= ', ' . $safePk . ' ' . $dir;

    $listParams = array_merge($params, [$pg['per_page'], $pg['offset']]);
    try {
        $rows = VeltrexDatabase::fetchAll(
            "SELECT * FROM `{$safeTable}` WHERE {$whereSql} ORDER BY {$orderSql} LIMIT ? OFFSET ?",
            $listParams
        );
    } catch (Throwable $e) {
        $rows = [];
        flash('error', 'Could not load records.');
    }

    // Render
    $adminTitle = $title;
    $admin_nav  = $cfg['nav'] ?? '';
    include dirname(__DIR__) . '/admin/includes/header.php';

    echo '<div class="panel">';
    echo '<div class="panel-head"><h3>' . e($title) . ' <span class="muted">(' . $total . ')</span></h3>';
    if (admin_can($perm . '.create')) {
        echo '<a class="btn btn-primary btn-sm" href="' . e($self . '?action=create') . '">+ Add ' . e(rtrim($title, 's')) . '</a>';
    }
    echo '</div>';

    // toolbar
    echo '<form class="admin-toolbar" method="get" data-filter>';
    echo '<input type="hidden" name="sort" value="' . e($sort) . '"><input type="hidden" name="dir" value="' . e($dir) . '">';
    echo '<div class="search"><input type="search" name="q" value="' . e($search) . '" placeholder="Search…" aria-label="Search"></div>';
    foreach (($cfg['filters'] ?? []) as $filter) {
        $cur = (string) ($_GET['f_' . $filter['key']] ?? '');
        echo '<select name="f_' . e($filter['key']) . '" aria-label="' . e($filter['label']) . '">';
        echo '<option value="">All ' . e($filter['label']) . '</option>';
        foreach ($filter['options'] as $optVal => $optLabel) {
            echo '<option value="' . e((string) $optVal) . '"' . ($cur === (string) $optVal ? ' selected' : '') . '>' . e((string) $optLabel) . '</option>';
        }
        echo '</select>';
    }
    echo '<button class="btn btn-ghost btn-sm" type="submit">Filter</button>';
    echo '<a class="btn btn-ghost btn-sm" href="' . e($self) . '">Reset</a>';
    echo '</form>';

    // table
    echo '<div class="table-wrap"><table class="data"><thead><tr>';
    foreach ($cfg['list_columns'] as $col) {
        $sortableCol = !empty($col['sortable']);
        echo '<th>';
        if ($sortableCol) {
            $newDir = ($sort === $col['key'] && $dir === 'ASC') ? 'DESC' : 'ASC';
            $url = admin_query_url(['sort' => $col['key'], 'dir' => $newDir, 'q' => $search] + $activeFilters + ['page' => 1], $self);
            echo '<a href="' . e($url) . '" style="color:inherit">' . e($col['label']);
            if ($sort === $col['key']) { echo $dir === 'ASC' ? ' ▲' : ' ▼'; }
            echo '</a>';
        } else {
            echo e($col['label']);
        }
        echo '</th>';
    }
    echo '<th>Actions</th></tr></thead><tbody>';

    if (!$rows) {
        echo '<tr><td colspan="' . (count($cfg['list_columns']) + 1) . '"><div class="empty-state">No records found.</div></td></tr>';
    }
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($cfg['list_columns'] as $col) {
            echo '<td>' . admin_crud_cell($col, $row) . '</td>';
        }
        $rid = (int) $row[$safePk];
        echo '<td><div class="actions">';
        if (admin_can($perm . '.view')) { echo '<a href="' . e($self . '?action=view&id=' . $rid) . '">View</a>'; }
        if (isset($cfg['view_url']) && is_callable($cfg['view_url'])) {
            $vu = $cfg['view_url']($row);
            if ($vu) { echo '<a href="' . e($vu) . '" target="_blank" rel="noopener" title="Open public page">Public</a>'; }
        }
        if (admin_can($perm . '.update')) { echo '<a href="' . e($self . '?action=edit&id=' . $rid) . '">Edit</a>'; }
        if (admin_can($perm . '.delete')) {
            echo '<form method="post" style="display:inline" data-confirm-dialog="dlg-del-' . $rid . '">'
                . csrf_field() . '<input type="hidden" name="_action" value="delete"><input type="hidden" name="id" value="' . $rid . '">'
                . '<button type="submit" class="btn-xs">Delete</button></form>';
        }
        echo '</div></td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';

    // confirmation dialogs
    if (admin_can($perm . '.delete')) {
        foreach ($rows as $row) {
            $rid = (int) $row[$safePk];
            echo '<dialog class="confirm" id="dlg-del-' . $rid . '">'
                . '<h3>Delete this record?</h3><p class="muted">This action cannot be undone.</p>'
                . '<div class="form-actions"><button class="btn btn-ghost btn-sm" type="button" data-dialog-cancel>Cancel</button>'
                . '<button class="btn btn-danger btn-sm" type="button" data-dialog-confirm>Delete</button></div></dialog>';
        }
    }

    echo render_pagination($pg);
    echo '</div>';

    include dirname(__DIR__) . '/admin/includes/footer.php';
}

function admin_query_url(array $params, string $self): string
{
    $clean = array_filter($params, fn($v) => $v !== null && $v !== '');
    $qs = http_build_query($clean);
    return $self . ($qs ? '?' . $qs : '');
}

function admin_crud_cell(array $col, array $row): string
{
    $key = $col['key'];
    $val = $row[$key] ?? null;
    $type = $col['type'] ?? 'text';
    return match ($type) {
        'image'    => $val ? '<img class="thumb" src="' . e(upload_url((string) $val)) . '" alt="" loading="lazy">' : '<span class="muted">—</span>',
        'status'   => '<span class="status status-' . e(strtolower(str_replace(' ', '-', (string) $val))) . '">' . e((string) $val) . '</span>',
        'bool'     => $val ? '<span class="badge badge-green">Yes</span>' : '<span class="badge badge-muted">No</span>',
        'date'     => e(human_date($val ? (string) $val : null, 'M j, Y')),
        'datetime' => e(human_date($val ? (string) $val : null, 'M j, Y H:i')),
        'number'   => e((string) $val),
        'price'    => e(format_money((float) $val)),
        'truncate' => e(truncate((string) $val, (int) ($col['length'] ?? 60))),
        'callable' => isset($col['render']) && is_callable($col['render']) ? ($col['render'])($row) : e((string) $val),
        default    => e((string) $val),
    };
}

/** Collect whitelisted field data from POST. */
function admin_crud_collect(array $fields, array $post, array $cfg, int $id): array
{
    $data = [];
    foreach ($fields as $field) {
        $name = $field['name'];
        $type = $field['type'] ?? 'text';
        if (in_array($type, ['image', 'file'], true)) {
            continue; // handled separately
        }
        if (($field['readonly'] ?? false)) { continue; }

        if ($type === 'checkbox') {
            $data[$name] = !empty($post[$name]) ? 1 : 0;
            continue;
        }
        if ($type === 'number') {
            $raw = $post[$name] ?? '';
            if ($raw === '' || $raw === null) {
                if (!empty($field['nullable'])) {
                    $data[$name] = null;
                } elseif (array_key_exists('default', $field)) {
                    $data[$name] = $field['default'];
                } else {
                    $data[$name] = 0; // NOT NULL numeric columns default to 0
                }
            } elseif (isset($field['step']) && str_contains((string)$field['step'], '.')) {
                $data[$name] = (float) $raw;
            } else {
                $data[$name] = (int) $raw;
            }
            continue;
        }
        $raw = $post[$name] ?? '';
        if (is_array($raw)) { $raw = implode(',', $raw); }
        $value = trim((string) $raw);
        if ($value === '' && array_key_exists('default', $field) && !$id) { $value = (string) $field['default']; }
        if ($type === 'email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) { $value = ''; }
        if (($type === 'url' || $type === 'image') && $value !== '') { $value = safe_url($value); }
        $maxLen = (int) ($field['maxlength'] ?? 0);
        if ($maxLen > 0 && mb_strlen($value) > $maxLen) { $value = mb_substr($value, 0, $maxLen); }
        if ($value === '' && !empty($field['nullable'])) { $data[$name] = null; continue; }
        $data[$name] = $value;
    }
    // defaults for unchecked checkboxes not present etc. handled above.
    // apply defaults for NOT NULL columns with no value
    foreach ($fields as $field) {
        $name = $field['name'];
        if (!array_key_exists($name, $data)) { continue; }
        if ($data[$name] === '' && isset($field['default']) && !empty($field['required'])) { $data[$name] = $field['default']; }
    }
    return $data;
}

function admin_crud_validate(array $fields, array $data, string $table, string $pk, int $id): array
{
    $errors = [];
    foreach ($fields as $field) {
        $name = $field['name'];
        $label = $field['label'] ?? $name;
        $type = $field['type'] ?? 'text';
        if (in_array($type, ['image', 'file'], true)) { continue; }

        if (!empty($field['required'])) {
            $val = $data[$name] ?? null;
            if ($val === null || $val === '' || $val === []) {
                $errors[] = "{$label} is required.";
            }
        }
        if (($type === 'email') && !empty($data[$name]) && !filter_var($data[$name], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "{$label} must be a valid email.";
        }
        // unique
        if (!empty($field['unique']) && isset($data[$name]) && $data[$name] !== '' && $data[$name] !== null) {
            $safeTable = preg_replace('/[^a-z0-9_]/', '', $table) ?? '';
            $safeCol   = preg_replace('/[^a-z0-9_]/', '', $name) ?? '';
            try {
                $exists = VeltrexDatabase::fetch(
                    "SELECT `{$pk}` FROM `{$safeTable}` WHERE `{$safeCol}` = ?" . ($id ? " AND `{$pk}` <> ?" : '') . ' LIMIT 1',
                    $id ? [$data[$name], $id] : [$data[$name]]
                );
                if ($exists) { $errors[] = "{$label} must be unique."; }
            } catch (Throwable $e) { /* ignore */ }
        }
    }
    return $errors;
}

function admin_crud_handle_uploads(array $fields, array $cfg, array $data, int $id): array
{
    $maxBytes = (int) vtx_config('security.max_upload_bytes', 10 * 1024 * 1024);
    foreach ($fields as $field) {
        if (($field['type'] ?? '') !== 'image') { continue; }
        $name = $field['name'];
        $uploadDir = VTX_ROOT . '/' . trim((string) ($cfg['upload_dir'] ?? 'uploads'), '/');
        $relativeBase = trim((string) ($cfg['upload_dir'] ?? 'uploads'), '/');

        if (!empty($_FILES[$name]) && is_array($_FILES[$name]) && ($_FILES[$name]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $result = vtx_handle_upload($_FILES[$name], $uploadDir, VTX_IMAGE_MIMES, $maxBytes, $relativeBase);
            if ($result->ok && $result->relative) {
                // remove previously stored image when replacing
                if ($id) {
                    try {
                        $safeTable = preg_replace('/[^a-z0-9_]/', '', (string) $cfg['table']);
                        $safeName  = preg_replace('/[^a-z0-9_]/', '', $name);
                        $old = VeltrexDatabase::scalar("SELECT `{$safeName}` FROM `{$safeTable}` WHERE id = ?", [$id]);
                        if (is_string($old) && $old !== '') { vtx_delete_upload($old); }
                    } catch (Throwable $e) { /* ignore */ }
                }
                $data[$name] = $result->relative;
            } elseif (!$result->ok && $result->message !== 'No file uploaded.') {
                flash('error', $name . ': ' . $result->message);
            }
        }
        // checkbox to clear image
        if (!empty($_POST[$name . '_clear'])) {
            $data[$name] = null;
            if ($id) {
                try {
                    $safeTable = preg_replace('/[^a-z0-9_]/', '', (string) $cfg['table']);
                    $safeName  = preg_replace('/[^a-z0-9_]/', '', $name);
                    $old = VeltrexDatabase::scalar("SELECT `{$safeName}` FROM `{$safeTable}` WHERE id = ?", [$id]);
                    if (is_string($old) && $old !== '') { vtx_delete_upload($old); }
                } catch (Throwable $e) { /* ignore */ }
            }
        }
        // no upload + editing => keep existing value
        if (!isset($data[$name]) && $id) { unset($data[$name]); }
    }
    return $data;
}

function admin_crud_delete(array $cfg, int $id, string $safeTable, string $safePk): void
{
    // remove uploaded images owned by this row
    foreach ($cfg['fields'] as $field) {
        if (($field['type'] ?? '') === 'image') {
            try {
                $path = VeltrexDatabase::scalar("SELECT `{$field['name']}` FROM `{$safeTable}` WHERE `{$safePk}` = ?", [$id]);
                vtx_delete_upload(is_string($path) ? $path : null);
            } catch (Throwable $e) { /* ignore */ }
        }
    }
    if (isset($cfg['before_delete']) && is_callable($cfg['before_delete'])) {
        ($cfg['before_delete'])($id);
    }
    try {
        VeltrexDatabase::query("DELETE FROM `{$safeTable}` WHERE `{$safePk}` = ?", [$id]);
        admin_audit(admin_id(), 'delete', $safeTable, $id, null);
    } catch (Throwable $e) {
        flash('error', 'Could not delete (it may be referenced elsewhere).');
    }
}

function admin_crud_render_form(array $cfg, array $row, bool $isEdit, string $self, array $fields): void
{
    $adminTitle = ($isEdit ? 'Edit ' : 'Add ') . $cfg['title'];
    $admin_nav  = $cfg['nav'] ?? '';
    $old        = $_SESSION['_old'] ?? [];
    include dirname(__DIR__) . '/admin/includes/header.php';

    echo '<div class="panel"><div class="panel-head"><h3>' . e($adminTitle) . '</h3>'
        . '<a class="btn btn-ghost btn-sm" href="' . e($self) . '">← Back to list</a></div>';

    echo '<form method="post" enctype="multipart/form-data" class="admin-form" novalidate>';
    echo csrf_field();
    echo '<input type="hidden" name="_action" value="' . ($isEdit ? 'update' : 'create') . '">';
    if ($isEdit) { echo '<input type="hidden" name="id" value="' . (int) $row['id'] . '">'; }

    echo '<div class="form-grid">';
    foreach ($fields as $field) {
        $name = $field['name'];
        $type = $field['type'] ?? 'text';
        $label = $field['label'] ?? ucfirst(str_replace('_', ' ', $name));
        $value = old_admin($name, $old, $row[$name] ?? ($field['default'] ?? ''));
        $required = !empty($field['required']);
        $full = !empty($field['full']) || in_array($type, ['textarea', 'image'], true);
        $idAttr = 'f-' . $name;

        echo '<div class="field' . ($full ? ' full' : '') . '">';
        echo '<label for="' . e($idAttr) . '">' . e($label) . ($required ? ' <span class="req">*</span>' : '') . '</label>';

        switch ($type) {
            case 'textarea':
                echo '<textarea id="' . e($idAttr) . '" name="' . e($name) . '"' . ($required ? ' required' : '') . ' rows="5">' . e((string) $value) . '</textarea>';
                break;
            case 'select':
                echo '<select id="' . e($idAttr) . '" name="' . e($name) . '"' . ($required ? ' required' : '') . '>';
                if (!$required) { echo '<option value="">—</option>'; }
                foreach (($field['options'] ?? []) as $optVal => $optLabel) {
                    echo '<option value="' . e((string) $optVal) . '"' . ((string) $value === (string) $optVal ? ' selected' : '') . '>' . e((string) $optLabel) . '</option>';
                }
                echo '</select>';
                break;
            case 'checkbox':
                echo '<label class="checkbox"><input type="checkbox" name="' . e($name) . '" value="1"' . (!empty($value) ? ' checked' : '') . '> ' . e($field['checkbox_label'] ?? $label) . '</label>';
                break;
            case 'image':
                $current = (string) $value;
                if ($current !== '') {
                    echo '<img src="' . e(upload_url($current)) . '" alt="" style="max-width:140px;border-radius:9px;margin-bottom:8px;border:1px solid var(--vtx-border-soft)">';
                    echo '<label class="checkbox"><input type="checkbox" name="' . e($name) . '_clear" value="1"> Remove current image</label>';
                }
                echo '<input type="file" id="' . e($idAttr) . '" name="' . e($name) . '" accept="image/png,image/jpeg,image/gif,image/webp">';
                echo '<span class="hint">PNG, JPG, GIF or WEBP. Max ' . (int) (vtx_config('security.max_upload_bytes', 10485760) / 1024 / 1024) . ' MB. Re-encoded server-side.</span>';
                break;
            case 'number':
                echo '<input type="number" id="' . e($idAttr) . '" name="' . e($name) . '" value="' . e((string) $value) . '"'
                    . (isset($field['min']) ? ' min="' . e((string) $field['min']) . '"' : '')
                    . (isset($field['max']) ? ' max="' . e((string) $field['max']) . '"' : '')
                    . ' step="' . e((string) ($field['step'] ?? '1')) . '"' . ($required ? ' required' : '') . '>';
                break;
            case 'date':
            case 'datetime-local':
                echo '<input type="' . e($type) . '" id="' . e($idAttr) . '" name="' . e($name) . '" value="' . e(admin_date_value((string) $value, $type)) . '"' . ($required ? ' required' : '') . '>';
                break;
            default:
                $itype = match ($type) { 'email' => 'email', 'url' => 'url', 'password' => 'password', 'hidden' => 'hidden', default => 'text' };
                echo '<input type="' . e($itype) . '" id="' . e($idAttr) . '" name="' . e($name) . '" value="' . e((string) $value) . '"'
                    . (isset($field['maxlength']) ? ' maxlength="' . (int) $field['maxlength'] . '"' : '')
                    . ($required ? ' required' : '') . '>';
        }
        if (!empty($field['hint'])) { echo '<span class="hint">' . e($field['hint']) . '</span>'; }
        echo '</div>';
    }
    echo '</div>';

    echo '<div class="form-actions"><button type="submit" class="btn btn-primary">' . ($isEdit ? 'Save changes' : 'Create') . '</button>'
        . '<a class="btn btn-ghost" href="' . e($self) . '">Cancel</a></div>';
    echo '</form></div>';

    include dirname(__DIR__) . '/admin/includes/footer.php';
    clear_old();
}

function old_admin(string $name, array $old, mixed $fallback): string
{
    if (array_key_exists($name, $old)) { return is_string($old[$name]) ? $old[$name] : (string) $old[$name]; }
    return (string) $fallback;
}

function admin_date_value(string $value, string $type): string
{
    if ($value === '') { return ''; }
    try {
        $dt = new DateTimeImmutable($value);
        return $type === 'datetime-local' ? $dt->format('Y-m-d\TH:i') : $dt->format('Y-m-d');
    } catch (Throwable $e) {
        return '';
    }
}
