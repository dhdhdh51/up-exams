<?php
// Admin authentication helper — include at top of every admin page
if (!defined('BASE_PATH')) {
    require_once dirname(__DIR__) . '/config.php';
    require_once dirname(__DIR__) . '/includes/functions.php';
}
bootApp();
Auth::requireAdmin();
