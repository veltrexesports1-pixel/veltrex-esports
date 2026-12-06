<?php
/** VELTREX ADMIN — entry. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
redirect(vtx_base_path() . '/admin/dashboard.php');
