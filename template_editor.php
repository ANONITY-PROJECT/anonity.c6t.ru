<?php
// template_editor.php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// Проверяем доступ к template_editor.php
$permissions = $_SESSION['permissions'] ?? [];
if (!in_array('all', $permissions) && !in_array('edit_templates', $permissions)) {
    header('Location: admin_panel.php');
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? 'Модератор';

// Эта страница сейчас перенаправляет на moder_panel.php
// так как функционал редактора шаблонов объединен там
header('Location: moder_panel.php');
exit;
?>