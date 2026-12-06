<?php
/** VELTREX ADMIN — logout. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

// CSRF-safe logout: accept GET for convenience but require token when POST; regenerate session.
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_verify(); }
admin_logout();
redirect(vtx_base_path() . '/admin/login.php');
