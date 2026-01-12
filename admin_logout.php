<?php
// admin_logout.php
session_start();

// Записываем лог выхода
if (isset($_SESSION['admin_name'])) {
    $log_file = 'logs/admin_logs.json';
    $logs = [];
    
    if (file_exists($log_file)) {
        $logs = json_decode(file_get_contents($log_file), true) ?? [];
    }
    
    $log_data = [
        'id' => uniqid(),
        'action' => 'user_logout',
        'user' => $_SESSION['admin_name'],
        'details' => 'Выход из системы',
        'timestamp' => date('Y-m-d H:i:s'),
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ];
    
    $logs[] = $log_data;
    file_put_contents($log_file, json_encode($logs, JSON_PRETTY_PRINT));
}

session_destroy();
header('Location: admin_login.php');
exit;
?>