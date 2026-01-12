<?php
// get_application_history.php
error_reporting(0);
header('Content-Type: application/json');

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if ($data && isset($data['app_id'])) {
    $file_path = 'load/zayavki.json';
    
    if (file_exists($file_path)) {
        $content = file_get_contents($file_path);
        $applications = json_decode($content, true) ?? [];
        
        foreach ($applications as $app) {
            if ($app['id'] === $data['app_id']) {
                echo json_encode([
                    'success' => true,
                    'history' => $app['history'] ?? []
                ]);
                exit;
            }
        }
    }
}

echo json_encode(['success' => false, 'message' => 'Заявка не найдена']);
?>