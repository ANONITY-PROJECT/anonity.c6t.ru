<?php
// get_user_details.php
session_start();
error_reporting(0);
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if ($data && isset($data['login'])) {
    $login_file = 'logins/logins.json';
    
    if (file_exists($login_file)) {
        $content = file_get_contents($login_file);
        $users = json_decode($content, true) ?? [];
        
        foreach ($users as $user) {
            if ($user['login'] === $data['login']) {
                echo json_encode([
                    'success' => true,
                    'user' => $user
                ]);
                exit;
            }
        }
    }
}

echo json_encode(['success' => false, 'message' => 'Пользователь не найден']);
?>