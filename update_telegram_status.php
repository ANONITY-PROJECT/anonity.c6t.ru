<?php
// update_telegram_status.php
error_reporting(0);
header('Content-Type: application/json');

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if ($data && isset($data['app_id'])) {
    $file_path = 'load/zayavki.json';
    
    if (file_exists($file_path)) {
        $content = file_get_contents($file_path);
        $applications = json_decode($content, true) ?? [];
        
        $updated = false;
        foreach ($applications as &$app) {
            if ($app['id'] === $data['app_id']) {
                $app['telegram_sent'] = $data['telegram_sent'] ?? true;
                $updated = true;
                break;
            }
        }
        
        if ($updated && file_put_contents($file_path, json_encode($applications, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Заявка не найдена']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Файл не существует']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неверные данные']);
}
?>