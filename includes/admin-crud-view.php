<?php
/**
 * VELTREX ADMIN — read-only complete record view for generic CRUD modules.
 */
declare(strict_types=1);

function admin_crud_render_view(array $cfg, array $row, string $self, array $fields): void
{
    $title      = $cfg['title'] ?? 'Record';
    $adminTitle = 'View ' . $title;
    $admin_nav  = $cfg['nav'] ?? '';
    include dirname(__DIR__) . '/admin/includes/header.php';

    $labels = [];
    foreach ($fields as $field) {
        $labels[$field['name']] = $field['label'] ?? ucfirst(str_replace('_', ' ', $field['name']));
    }

    echo '<div class="panel"><div class="panel-head"><h3 class="mt-0">' . e($adminTitle) . '</h3>';
    echo '<a class="btn btn-ghost btn-sm" href="' . e($self) . '">← Back to list</a></div>';

    echo '<dl style="display:grid;grid-template-columns:minmax(120px,200px) 1fr;gap:8px 16px;font-size:14px;margin:0">';
    foreach ($row as $col => $val) {
        $label = $labels[$col] ?? ucfirst(str_replace('_', ' ', (string) $col));
        echo '<dt class="muted">' . e($label) . '</dt><dd style="margin:0;word-break:break-word">';
        if ($val === null || $val === '') {
            echo '<span class="muted">—</span>';
        } elseif (in_array($col, ['is_active','is_featured','is_online','is_open','is_read'], true)) {
            echo $val ? 'Yes' : 'No';
        } elseif (str_ends_with((string) $col, '_at') || in_array($col, ['start_date','end_date','published_at','scheduled_at','achieved_on','registration_deadline','joined_at'], true)) {
            echo e(human_date((string) $val, 'M j, Y H:i'));
        } else {
            echo nl2br(e(truncate((string) $val, 800)));
        }
        echo '</dd>';
    }
    echo '</dl>';

    foreach ($fields as $field) {
        if (($field['type'] ?? '') === 'image' && !empty($row[$field['name']])) {
            echo '<h4 class="mt-4">' . e($field['label'] ?? 'Image') . '</h4>'
                . '<img src="' . e(upload_url((string) $row[$field['name']])) . '" alt="" '
                . 'style="max-width:240px;border-radius:9px;margin-top:8px;border:1px solid var(--vtx-border-soft)">';
        }
    }

    echo '<div class="form-actions">';
    if (admin_can(($cfg['perm'] ?? '') . '.update')) {
        echo '<a class="btn btn-primary btn-sm" href="' . e($self . '?action=edit&id=' . (int) ($row['id'] ?? 0)) . '">Edit</a>';
    }
    echo '<a class="btn btn-ghost btn-sm" href="' . e($self) . '">Close</a></div></div>';

    include dirname(__DIR__) . '/admin/includes/footer.php';
}
