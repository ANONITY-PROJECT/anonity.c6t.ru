<?php
// send_telegram_from_admin.php
header('Content-Type: application/json');
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if ($data && isset($data['completion_info'])) {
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
        echo json_encode(['success' => false, 'message' => 'Telegram не настроен. Проверьте настройки бота.']);
        exit;
    }
    
    $completion_info = $data['completion_info'];
    
    // Форматируем время обработки
    $processing_time = $completion_info['processing_time'] ?? 0;
    $time_str = '';
    if ($processing_time > 0) {
        $hours = floor($processing_time / 3600);
        $minutes = floor(($processing_time % 3600) / 60);
        $seconds = $processing_time % 60;
        $time_str = "⏱ <b>Время обработки:</b> {$hours}ч {$minutes}м {$seconds}с\n";
    }
    
    $message = "✅ <b>ЗАЯВКА ВЫПОЛНЕНА</b>\n\n";
    $message .= "👤 <b>Имя:</b> " . $completion_info['name'] . "\n";
    $message .= "📞 <b>Телефон:</b> " . $completion_info['phone'] . "\n";
    $message .= "⏰ <b>Время создания:</b> " . date('d.m.Y H:i', strtotime($completion_info['timestamp'])) . "\n";
    $message .= "🆔 <b>ID:</b> " . $completion_info['id'] . "\n";
    $message .= "👷 <b>Выполнил:</b> " . $completion_info['completed_by'] . "\n";
    $message .= "⏰ <b>Время выполнения:</b> " . date('d.m.Y H:i:s') . "\n";
    $message .= $time_str . "\n";
    $message .= "🎉 <b>Заявка успешно завершена!</b>";
    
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
        echo json_encode(['success' => true, 'message' => 'Уведомление о выполнении отправлено']);
    } else {
        error_log("Telegram API Error: HTTP $http_code - " . print_r($response, true));
        echo json_encode(['success' => false, 'message' => 'Ошибка отправки уведомления: ' . ($response['description'] ?? 'Unknown error')]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неверные данные']);
}
?>