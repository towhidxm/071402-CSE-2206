<?php
require_once dirname(__DIR__, 2) . '/backend/includes/bootstrap.php';
if (!empty($_SESSION['account_id'])) {
    $to = ($_SESSION['account_type'] ?? '') === 'Institutional Account' ? '/institution.php' : '/app.php';
    header('Location: ' . app_base() . $to);
    exit;
}
header('Location: ' . app_base() . '/login.php');
exit;
