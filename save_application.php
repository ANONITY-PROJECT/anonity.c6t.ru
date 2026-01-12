<?php
// save_application.php
error_reporting(0);
header('Content-Type: application/json');

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if ($data && isset($data['name']) && isset($data['phone'])) {
    // Создаем папку load если её нет
    if (!is_dir('load')) {
        mkdir('load', 0777, true);
    }
    
    // Формируем данные для сохранения
    $application = [
        'id' => $data['id'] ?? uniqid(),
        'name' => htmlspecialchars($data['name']),
        'phone' => htmlspecialchars($data['phone']),
        'timestamp' => $data['timestamp'] ?? date('Y-m-d H:i:s'),
        'status' => 'новая',
        'assigned_to' => '',
        'assigned_time' => '',
        'accepted_time' => '',
        'completed_by' => '',
        'completed_time' => '',
        'processing_time' => null,
        'history' => [['action' => 'создана', 'user' => 'система', 'timestamp' => date('Y-m-d H:i:s')]],
        'telegram_sent' => false,
        'telegram_message_id' => null
    ];
    
    // Читаем существующие заявки
    $file_path = 'load/zayavki.json';
    $applications = [];
    
    if (file_exists($file_path)) {
        $content = file_get_contents($file_path);
        $applications = json_decode($content, true) ?? [];
    }
    
    // Добавляем новую заявку
    $applications[] = $application;
    
    // Сохраняем в файл
    if (file_put_contents($file_path, json_encode($applications, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
        // Отправляем в Telegram
        $telegram_sent = sendToTelegram($application);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Заявка сохранена', 
            'id' => $application['id'],
            'telegram_sent' => $telegram_sent
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка записи в файл']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неверные данные']);
}

function sendToTelegram($application) {
    $config_file = 'logins/config.json';
    $bot_token = '';
    $chat_id = '';
    
    // Читаем конфигурацию
    if (file_exists($config_file)) {
        $config = json_decode(file_get_contents($config_file), true);
        $bot_token = $config['telegram_bot_token'] ?? '';
        $chat_id = $config['telegram_chat_id'] ?? '';
    }
    
    if (empty($bot_token) || empty($chat_id)) {
        return false;
    }
    
    $message = "📱 <b>НОВАЯ ЗАЯВКА</b>\n\n";
    $message .= "👤 <b>Имя:</b> " . $application['name'] . "\n";
    $message .= "📞 <b>Телефон:</b> " . $application['phone'] . "\n";
    $message .= "⏰ <b>Время:</b> " . date('d.m.Y H:i', strtotime($application['timestamp'])) . "\n";
    $message .= "🆔 <b>ID:</b> " . $application['id'] . "\n\n";
    $message .= "🔘 <b>Статус:</b> Ожидает обработки";
    
    $url = "https://api.telegram.org/bot{$bot_token}/sendMessage";
    
    $post_data = [
        'chat_id' => $chat_id,
        'text' => $message,
        'parse_mode' => 'HTML'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $response = json_decode($result, true);
    
    if ($response && $response['ok']) {
        updateTelegramMessageId($application['id'], $response['result']['message_id']);
        return true;
    }
    
    // Логируем ошибку
    error_log("Telegram API Error: HTTP $http_code - " . print_r($response, true));
    
    return false;
}

function updateTelegramMessageId($app_id, $message_id) {
    $file_path = 'load/zayavki.json';
    
    if (file_exists($file_path)) {
        $content = file_get_contents($file_path);
        $applications = json_decode($content, true) ?? [];
        
        foreach ($applications as &$app) {
            if ($app['id'] === $app_id) {
                $app['telegram_message_id'] = $message_id;
                $app['telegram_sent'] = true;
                break;
            }
        }
        
        file_put_contents($file_path, json_encode($applications, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
?>