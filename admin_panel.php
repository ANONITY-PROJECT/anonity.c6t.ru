<?php
// admin_panel.php - ИСПРАВЛЕННАЯ ВЕРСИЯ
// Исправлено: предотвращение повторной отправки в Telegram при обновлении страницы
session_start();

// Используем токен формы для предотвращения повторных отправок
if (!isset($_SESSION['form_token'])) {
    $_SESSION['form_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? 'Пользователь';
$admin_login = $_SESSION['admin_login'] ?? '';
$admin_role = $_SESSION['admin_role'] ?? 'user';
$permissions = $_SESSION['permissions'] ?? [];

$can_access_reg = in_array('all', $permissions) || in_array('manage_users', $permissions);
$can_access_moder = in_array('all', $permissions) || in_array('edit_templates', $permissions);
$can_view_logs = in_array('all', $permissions) || in_array('view_logs', $permissions);

$message = '';
$message_type = '';

// Обработка POST запросов с защитой от повторной отправки
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Проверяем токен формы
    $form_token = $_POST['form_token'] ?? '';
    if (!hash_equals($_SESSION['form_token'], $form_token)) {
        $message = 'Ошибка безопасности. Пожалуйста, попробуйте еще раз.';
        $message_type = 'error';
    } else {
        // Генерируем новый токен для следующего запроса
        $_SESSION['form_token'] = bin2hex(random_bytes(32));
        
        $action = $_POST['action'] ?? '';
        $app_id = $_POST['app_id'] ?? '';
        $target_user = $_POST['target_user'] ?? '';
        
        $file_path = 'load/zayavki.json';
        $applications = [];
        
        if (file_exists($file_path)) {
            $content = file_get_contents($file_path);
            $applications = json_decode($content, true) ?? [];
        }
        
        $action_performed = false; // Флаг, что действие было выполнено
        
        switch ($action) {
            case 'accept':
                foreach ($applications as &$app) {
                    if ($app['id'] === $app_id && $app['status'] === 'новая') {
                        // Проверяем, не было ли уже выполнено это действие
                        $already_accepted = false;
                        foreach ($app['history'] as $history_item) {
                            if ($history_item['action'] === 'принята' && $history_item['user'] === $admin_name) {
                                $already_accepted = true;
                                break;
                            }
                        }
                        
                        if (!$already_accepted) {
                            $app['status'] = 'принята';
                            $app['assigned_to'] = $admin_name;
                            $app['assigned_time'] = date('Y-m-d H:i:s');
                            $app['accepted_time'] = date('Y-m-d H:i:s');
                            $app['history'][] = ['action' => 'принята', 'user' => $admin_name, 'timestamp' => date('Y-m-d H:i:s')];
                            $message = 'Заявка принята';
                            $message_type = 'success';
                            $action_performed = true;
                            
                            // Записываем лог
                            logAction('application_accepted', "Принята заявка #" . substr($app_id, 0, 8), $app_id);
                        } else {
                            $message = 'Заявка уже была принята ранее';
                            $message_type = 'warning';
                        }
                        break;
                    }
                }
                break;
                
            case 'reject':
                foreach ($applications as &$app) {
                    if ($app['id'] === $app_id && $app['status'] === 'новая') {
                        // Проверяем, не было ли уже выполнено это действие
                        $already_rejected = false;
                        foreach ($app['history'] as $history_item) {
                            if ($history_item['action'] === 'отклонена' && $history_item['user'] === $admin_name) {
                                $already_rejected = true;
                                break;
                            }
                        }
                        
                        if (!$already_rejected) {
                            $app['status'] = 'отклонена';
                            $app['assigned_to'] = $admin_name;
                            $app['history'][] = ['action' => 'отклонена', 'user' => $admin_name, 'timestamp' => date('Y-m-d H:i:s')];
                            $message = 'Заявка отклонена';
                            $message_type = 'warning';
                            $action_performed = true;
                            
                            // Записываем лог
                            logAction('application_rejected', "Отклонена заявка #" . substr($app_id, 0, 8), $app_id);
                        } else {
                            $message = 'Заявка уже была отклонена ранее';
                            $message_type = 'warning';
                        }
                        break;
                    }
                }
                break;
                
            case 'complete':
                foreach ($applications as &$app) {
                    if ($app['id'] === $app_id && ($app['status'] === 'принята' || $app['assigned_to'] === $admin_name)) {
                        // Проверяем, не была ли уже выполнена заявка
                        $already_completed = false;
                        foreach ($app['history'] as $history_item) {
                            if ($history_item['action'] === 'выполнена' && $history_item['user'] === $admin_name) {
                                $already_completed = true;
                                break;
                            }
                        }
                        
                        if (!$already_completed && $app['status'] !== 'выполнена') {
                            $app['status'] = 'выполнена';
                            $app['completed_by'] = $admin_name;
                            $app['completed_time'] = date('Y-m-d H:i:s');
                            
                            // Рассчитываем время обработки
                            if ($app['accepted_time']) {
                                $start = strtotime($app['accepted_time']);
                                $end = strtotime($app['completed_time']);
                                $app['processing_time'] = $end - $start; // в секундах
                            }
                            
                            $app['history'][] = ['action' => 'выполнена', 'user' => $admin_name, 'timestamp' => date('Y-m-d H:i:s')];
                            $message = 'Заявка выполнена';
                            $message_type = 'success';
                            $action_performed = true;
                            
                            // Отправляем уведомление в Telegram (редактируем существующее сообщение)
                            sendCompletionToTelegram($app, $admin_name);
                            
                            // Записываем лог
                            logAction('application_completed', "Выполнена заявка #" . substr($app_id, 0, 8), $app_id);
                        } else if ($app['status'] === 'выполнена') {
                            $message = 'Заявка уже была выполнена ранее';
                            $message_type = 'warning';
                        } else {
                            $message = 'Заявка уже была отмечена как выполненная';
                            $message_type = 'warning';
                        }
                        break;
                    }
                }
                break;
                
            case 'return':
                foreach ($applications as &$app) {
                    if ($app['id'] === $app_id && ($app['status'] === 'принята' || $app['status'] === 'передана')) {
                        // Проверяем, не была ли уже возвращена заявка
                        $already_returned = false;
                        foreach ($app['history'] as $history_item) {
                            if ($history_item['action'] === 'возвращена в новую' && $history_item['user'] === $admin_name) {
                                $already_returned = true;
                                break;
                            }
                        }
                        
                        if (!$already_returned) {
                            $app['status'] = 'новая';
                            $app['assigned_to'] = '';
                            $app['assigned_time'] = '';
                            $app['accepted_time'] = '';
                            $app['processing_time'] = null;
                            $app['completed_by'] = '';
                            $app['completed_time'] = '';
                            $app['history'][] = ['action' => 'возвращена в новую', 'user' => $admin_name, 'timestamp' => date('Y-m-d H:i:s')];
                            $message = 'Заявка возвращена в исходное состояние';
                            $message_type = 'success';
                            $action_performed = true;
                            
                            // Записываем лог
                            logAction('application_returned', "Возвращена заявка #" . substr($app_id, 0, 8), $app_id);
                        } else {
                            $message = 'Заявка уже была возвращена ранее';
                            $message_type = 'warning';
                        }
                        break;
                    }
                }
                break;
                
            case 'delete':
                if (in_array('all', $permissions) || $admin_role == 'admin') {
                    // Проверяем, не была ли уже удалена заявка
                    $application_exists = false;
                    foreach ($applications as $app) {
                        if ($app['id'] === $app_id) {
                            $application_exists = true;
                            break;
                        }
                    }
                    
                    if ($application_exists) {
                        $applications = array_filter($applications, function($app) use ($app_id) {
                            return $app['id'] !== $app_id;
                        });
                        $applications = array_values($applications);
                        $message = 'Заявка удалена';
                        $message_type = 'success';
                        $action_performed = true;
                        
                        // Записываем лог
                        logAction('application_deleted', "Удалена заявка #" . substr($app_id, 0, 8), $app_id);
                    } else {
                        $message = 'Заявка уже была удалена';
                        $message_type = 'warning';
                    }
                }
                break;
        }
        
        // Сохраняем изменения только если действие было выполнено
        if ($action_performed && file_put_contents($file_path, json_encode($applications, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
            // После успешного действия делаем редирект на ту же страницу (POST-REDIRECT-GET)
            // Это предотвращает повторную отправку при обновлении страницы
            $_SESSION['last_action_message'] = $message;
            $_SESSION['last_action_type'] = $message_type;
            header('Location: ' . $_SERVER['PHP_SELF'] . '?' . http_build_query($_GET));
            exit;
        } else if (!$message) {
            $message = 'Действие не выполнено';
            $message_type = 'error';
        }
    }
}

// Проверяем, есть ли сообщение из предыдущего действия (после редиректа)
if (isset($_SESSION['last_action_message'])) {
    $message = $_SESSION['last_action_message'];
    $message_type = $_SESSION['last_action_type'] ?? 'success';
    unset($_SESSION['last_action_message']);
    unset($_SESSION['last_action_type']);
}

// Функция записи логов
function logAction($action_type, $details, $app_id = '') {
    $log_file = 'logs/admin_logs.json';
    $logs = [];
    
    if (file_exists($log_file)) {
        $logs = json_decode(file_get_contents($log_file), true) ?? [];
    }
    
    $log_data = [
        'id' => uniqid(),
        'action' => $action_type,
        'user' => $_SESSION['admin_name'] ?? 'system',
        'details' => $details,
        'app_id' => $app_id,
        'timestamp' => date('Y-m-d H:i:s'),
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ];
    
    $logs[] = $log_data;
    
    // Сохраняем только последние 1000 записей
    if (count($logs) > 1000) {
        $logs = array_slice($logs, -1000);
    }
    
    file_put_contents($log_file, json_encode($logs, JSON_PRETTY_PRINT));
}

// Функция отправки уведомления о выполнении в Telegram
function sendCompletionToTelegram($app, $completed_by) {
    $config_file = 'logins/config.json';
    
    // Читаем конфигурацию
    if (file_exists($config_file)) {
        $config = json_decode(file_get_contents($config_file), true);
        $bot_token = $config['telegram_bot_token'] ?? '';
        $chat_id = $config['telegram_chat_id'] ?? '';
    }
    
    if (empty($bot_token) || empty($chat_id)) {
        error_log("Telegram не настроен: bot_token=$bot_token, chat_id=$chat_id");
        return false;
    }
    
    // Форматируем время обработки
    $processing_time = $app['processing_time'] ?? 0;
    $time_str = '';
    if ($processing_time > 0) {
        $hours = floor($processing_time / 3600);
        $minutes = floor(($processing_time % 3600) / 60);
        $seconds = $processing_time % 60;
        $time_str = "⏱ <b>Время обработки:</b> {$hours}ч {$minutes}м {$seconds}с\n";
    }
    
    $message = "✅ <b>ЗАЯВКА ВЫПОЛНЕНА</b>\n\n";
    $message .= "👤 <b>Имя:</b> " . $app['name'] . "\n";
    $message .= "📞 <b>Телефон:</b> " . $app['phone'] . "\n";
    $message .= "⏰ <b>Время создания:</b> " . date('d.m.Y H:i', strtotime($app['timestamp'])) . "\n";
    $message .= "🆔 <b>ID:</b> " . $app['id'] . "\n";
    $message .= "👷 <b>Выполнил:</b> " . $completed_by . "\n";
    $message .= "⏰ <b>Время выполнения:</b> " . date('d.m.Y H:i:s') . "\n";
    $message .= $time_str . "\n";
    $message .= "🎉 <b>Статус:</b> Выполнена ✅";
    
    // Проверяем, есть ли message_id для редактирования
    if (isset($app['telegram_message_id']) && $app['telegram_message_id']) {
        // Редактируем существующее сообщение
        $url = "https://api.telegram.org/bot{$bot_token}/editMessageText";
        
        $post_data = [
            'chat_id' => $chat_id,
            'message_id' => $app['telegram_message_id'],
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
            // Обновляем информацию о Telegram сообщении
            $file_path = 'load/zayavki.json';
            if (file_exists($file_path)) {
                $content = file_get_contents($file_path);
                $applications = json_decode($content, true) ?? [];
                
                foreach ($applications as &$application) {
                    if ($application['id'] === $app['id']) {
                        $application['telegram_completion_sent'] = true;
                        $application['telegram_completion_message_id'] = $app['telegram_message_id'];
                        $application['telegram_completion_time'] = date('Y-m-d H:i:s');
                        $application['telegram_message_edited'] = true;
                        break;
                    }
                }
                
                file_put_contents($file_path, json_encode($applications, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
            
            return true;
        } else {
            // Если редактирование не удалось, пробуем отправить новое сообщение
            error_log("Telegram editMessageText Error: HTTP $http_code - " . print_r($response, true));
            return sendNewTelegramMessage($bot_token, $chat_id, $message, $app);
        }
    } else {
        // Если нет message_id, отправляем новое сообщение
        return sendNewTelegramMessage($bot_token, $chat_id, $message, $app);
    }
}

// Функция отправки нового сообщения в Telegram (запасной вариант)
function sendNewTelegramMessage($bot_token, $chat_id, $message, $app) {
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
        // Обновляем информацию о Telegram сообщении
        $file_path = 'load/zayavki.json';
        if (file_exists($file_path)) {
            $content = file_get_contents($file_path);
            $applications = json_decode($content, true) ?? [];
            
            foreach ($applications as &$application) {
                if ($application['id'] === $app['id']) {
                    $application['telegram_completion_sent'] = true;
                    $application['telegram_completion_message_id'] = $response['result']['message_id'];
                    $application['telegram_completion_time'] = date('Y-m-d H:i:s');
                    break;
                }
            }
            
            file_put_contents($file_path, json_encode($applications, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        
        return true;
    } else {
        error_log("Telegram sendMessage Error: HTTP $http_code - " . print_r($response, true));
        return false;
    }
}

// Загружаем заявки
$file_path = 'load/zayavki.json';
$applications = [];

if (file_exists($file_path)) {
    $content = file_get_contents($file_path);
    $applications = json_decode($content, true) ?? [];
}

// Фильтруем заявки по правам
$filtered_applications = [];
foreach ($applications as $app) {
    if (in_array('all', $permissions) || in_array('view_all_applications', $permissions)) {
        $filtered_applications[] = $app;
    } else if (in_array('view_assigned_applications', $permissions) && $app['assigned_to'] === $admin_name) {
        $filtered_applications[] = $app;
    } else if ($app['status'] === 'новая') {
        $filtered_applications[] = $app;
    }
}

// Применяем фильтр по статусу, если указан
$status_filter = $_GET['status'] ?? 'all';
if ($status_filter !== 'all') {
    $filtered_applications = array_filter($filtered_applications, function($app) use ($status_filter) {
        return $app['status'] === $status_filter;
    });
}

// Применяем фильтр по дате, если указан
$date_filter = $_GET['date'] ?? '';
if ($date_filter) {
    $filtered_applications = array_filter($filtered_applications, function($app) use ($date_filter) {
        return date('Y-m-d', strtotime($app['timestamp'])) === $date_filter;
    });
}

usort($filtered_applications, function($a, $b) {
    return strtotime($b['timestamp']) - strtotime($a['timestamp']);
});

// Получаем пользователей для передачи
$users = [];
$login_file = 'logins/logins.json';
if (file_exists($login_file)) {
    $logins = json_decode(file_get_contents($login_file), true);
    foreach ($logins as $user) {
        if ($user['name'] !== $admin_name && ($user['is_active'] ?? true)) {
            $users[] = $user['name'];
        }
    }
}

// Статистика
$stats = [
    'total' => count($applications),
    'new' => count(array_filter($applications, function($app) { return $app['status'] === 'новая'; })),
    'accepted' => count(array_filter($applications, function($app) { return $app['status'] === 'принята'; })),
    'completed' => count(array_filter($applications, function($app) { return $app['status'] === 'выполнена'; })),
    'rejected' => count(array_filter($applications, function($app) { return $app['status'] === 'отклонена'; }))
];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель | Заявки</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f5f7fa; color: #333; }
        .admin-header { background: linear-gradient(135deg, #1e3a5f 0%, #2a4a7a 100%); color: white; padding: 20px 0; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .header-content { max-width: 1400px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .header-left { display: flex; align-items: center; gap: 20px; }
        .admin-logo { font-size: 28px; color: #d4af37; }
        .admin-title h1 { font-size: 24px; margin-bottom: 5px; }
        .admin-title p { font-size: 14px; opacity: 0.8; }
        .header-right { display: flex; align-items: center; gap: 20px; }
        .user-info { display: flex; align-items: center; gap: 10px; padding: 8px 15px; background: rgba(255,255,255,0.1); border-radius: 8px; }
        .logout-btn, .reg-btn, .moder-btn, .logs-btn { background: #d4af37; color: #1e3a5f; padding: 8px 15px; border-radius: 5px; text-decoration: none; font-weight: 600; transition: all 0.3s; }
        .logout-btn:hover, .reg-btn:hover, .moder-btn:hover, .logs-btn:hover { background: #e6c158; transform: translateY(-2px); }
        .admin-container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 10px; padding: 25px; text-align: center; box-shadow: 0 5px 15px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon { font-size: 40px; margin-bottom: 15px; }
        .stat-number { font-size: 32px; font-weight: 700; margin-bottom: 10px; }
        .stat-title { color: #666; font-size: 14px; }
        .total { color: #1e3a5f; } .new { color: #17a2b8; } .accepted { color: #28a745; } .completed { color: #20c997; } .rejected { color: #dc3545; }
        .applications-section { background: white; border-radius: 10px; padding: 30px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 2px solid #f0f8ff; }
        .section-title { color: #1e3a5f; font-size: 22px; }
        .refresh-btn { background: #1e3a5f; color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; font-weight: 500; }
        .filters { display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-group { display: flex; align-items: center; gap: 10px; }
        .filter-select, .filter-date { padding: 8px 12px; border: 1px solid #ddd; border-radius: 5px; }
        .applications-table { width: 100%; border-collapse: collapse; }
        .applications-table th { background: #f8f9fa; color: #1e3a5f; text-align: left; padding: 15px; border-bottom: 2px solid #e9ecef; font-weight: 600; }
        .applications-table td { padding: 15px; border-bottom: 1px solid #e9ecef; }
        .applications-table tr:hover { background: #f8f9fa; }
        .status-badge { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-new { background: #d1ecf1; color: #0c5460; } .status-accepted { background: #d4edda; color: #155724; } .status-completed { background: #c3e6cb; color: #155724; } .status-rejected { background: #f8d7da; color: #721c24; }
        .action-buttons { display: flex; gap: 5px; flex-wrap: wrap; }
        .action-btn { padding: 6px 12px; border: none; border-radius: 4px; font-size: 12px; cursor: pointer; font-weight: 500; transition: all 0.2s; }
        .btn-accept { background: #28a745; color: white; } .btn-reject { background: #dc3545; color: white; } .btn-complete { background: #20c997; color: white; } .btn-return { background: #6c757d; color: white; } .btn-delete { background: #343a40; color: white; }
        .action-btn:hover { opacity: 0.9; transform: translateY(-1px); }
        .message { padding: 15px; border-radius: 5px; margin-bottom: 20px; display: <?php echo $message ? 'block' : 'none'; ?>; }
        .message-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; } .message-warning { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; } .message-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center; }
        .modal-content { background: white; border-radius: 10px; padding: 30px; width: 90%; max-width: 500px; }
        .modal-header { margin-bottom: 20px; }
        .modal-title { color: #1e3a5f; font-size: 20px; }
        .modal-body select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; margin-bottom: 20px; }
        .modal-footer { display: flex; justify-content: flex-end; gap: 10px; }
        .role-badge { display: inline-block; padding: 3px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; margin-left: 5px; }
        .role-admin { background: #d4af37; color: #1e3a5f; } .role-manager { background: #17a2b8; color: white; } .role-operator { background: #6c757d; color: white; } .role-executor { background: #28a745; color: white; } .role-custom { background: #6f42c1; color: white; }
        .history-btn { background: #6f42c1; color: white; border: none; padding: 4px 8px; border-radius: 4px; font-size: 11px; cursor: pointer; }
        .time-info { font-size: 12px; color: #666; }
        .telegram-status { font-size: 10px; margin-top: 3px; }
        .telegram-sent { color: #28a745; }
        .telegram-not-sent { color: #dc3545; }
        .telegram-edited { color: #6f42c1; }
        @media (max-width: 768px) { .header-content { flex-direction: column; gap: 20px; } .applications-table { display: block; overflow-x: auto; } .action-buttons { flex-direction: column; } }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header class="admin-header">
        <div class="header-content">
            <div class="header-left">
                <div class="admin-logo"><i class="fas fa-shield-alt"></i></div>
                <div class="admin-title">
                    <h1>Админ-панель заявок</h1>
                    <p>Управление заявками на консультацию</p>
                </div>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <div>
                        <strong><?php echo htmlspecialchars($admin_name); ?></strong>
                        <span class="role-badge role-<?php echo $admin_role; ?>"><?php echo $admin_role; ?></span>
                        <div style="font-size: 12px;"><?php echo date('d.m.Y H:i'); ?></div>
                    </div>
                </div>
                <?php if ($can_view_logs): ?>
                <a href="admin_logs.php" class="logs-btn"><i class="fas fa-history"></i> Логи</a>
                <?php endif; ?>
                <?php if ($can_access_moder): ?>
                <a href="moder_panel.php" class="moder-btn"><i class="fas fa-edit"></i> Редактор</a>
                <?php endif; ?>
                <?php if ($can_access_reg): ?>
                <a href="reg.php" class="reg-btn"><i class="fas fa-users-cog"></i> Пользователи</a>
                <?php endif; ?>
                <a href="admin_logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Выйти</a>
            </div>
        </div>
    </header>

    <?php if ($message): ?>
    <div class="admin-container">
        <div class="message message-<?php echo $message_type; ?>"><i class="fas fa-info-circle"></i> <?php echo $message; ?></div>
    </div>
    <?php endif; ?>

    <div class="admin-container">
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon total"><i class="fas fa-file-alt"></i></div><div class="stat-number total"><?php echo $stats['total']; ?></div><div class="stat-title">Всего заявок</div></div>
            <div class="stat-card"><div class="stat-icon new"><i class="fas fa-clock"></i></div><div class="stat-number new"><?php echo $stats['new']; ?></div><div class="stat-title">Новые</div></div>
            <div class="stat-card"><div class="stat-icon accepted"><i class="fas fa-check-circle"></i></div><div class="stat-number accepted"><?php echo $stats['accepted']; ?></div><div class="stat-title">Принятые</div></div>
            <div class="stat-card"><div class="stat-icon completed"><i class="fas fa-check-double"></i></div><div class="stat-number completed"><?php echo $stats['completed']; ?></div><div class="stat-title">Выполненные</div></div>
            <div class="stat-card"><div class="stat-icon rejected"><i class="fas fa-times-circle"></i></div><div class="stat-number rejected"><?php echo $stats['rejected']; ?></div><div class="stat-title">Отклоненные</div></div>
        </div>

        <div class="applications-section">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-list"></i> Список заявок</h2>
                <button onclick="location.reload()" class="refresh-btn"><i class="fas fa-sync-alt"></i> Обновить</button>
            </div>
            
            <div class="filters">
                <div class="filter-group">
                    <label>Статус:</label>
                    <select class="filter-select" onchange="filterByStatus(this.value)">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Все</option>
                        <option value="новая" <?php echo $status_filter === 'новая' ? 'selected' : ''; ?>>Новые</option>
                        <option value="принята" <?php echo $status_filter === 'принята' ? 'selected' : ''; ?>>Принятые</option>
                        <option value="выполнена" <?php echo $status_filter === 'выполнена' ? 'selected' : ''; ?>>Выполненные</option>
                        <option value="отклонена" <?php echo $status_filter === 'отклонена' ? 'selected' : ''; ?>>Отклоненные</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Дата:</label>
                    <input type="date" class="filter-date" value="<?php echo $date_filter; ?>" onchange="filterByDate(this.value)">
                </div>
                <button class="action-btn btn-return" onclick="clearFilters()">Сбросить фильтры</button>
            </div>
            
            <?php if (empty($filtered_applications)): ?>
            <div style="text-align: center; padding: 40px; color: #666;">
                <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 20px; opacity: 0.5;"></i>
                <h3>Нет заявок</h3><p>Заявки пока не поступали или не соответствуют фильтру</p>
            </div>
            <?php else: ?>
            <table class="applications-table">
                <thead><tr><th>ID</th><th>Имя</th><th>Телефон</th><th>Дата</th><th>Статус</th><th>Ответственный</th><th>Время</th><th>Telegram</th><th>Действия</th></tr></thead>
                <tbody>
                    <?php foreach ($filtered_applications as $app): ?>
                    <tr>
                        <td><small><?php echo substr($app['id'], 0, 8); ?>...</small></td>
                        <td><strong><?php echo htmlspecialchars($app['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($app['phone']); ?></td>
                        <td><?php echo date('d.m.Y H:i', strtotime($app['timestamp'])); ?></td>
                        <td>
                            <?php 
                            $status_class = 'status-' . str_replace(' ', '-', $app['status']);
                            ?>
                            <span class="status-badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($app['status']); ?></span>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($app['assigned_to'] ?: '-'); ?>
                            <?php if ($app['completed_by']): ?><br><small>Выполнил: <?php echo htmlspecialchars($app['completed_by']); ?></small><?php endif; ?>
                        </td>
                        <td class="time-info">
                            <?php if ($app['accepted_time']): ?>
                            Принята: <?php echo date('H:i', strtotime($app['accepted_time'])); ?><br>
                            <?php endif; ?>
                            <?php if ($app['processing_time'] && $app['processing_time'] > 0): ?>
                            Обработка: <?php echo gmdate("H:i:s", $app['processing_time']); ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="telegram-status <?php echo ($app['telegram_sent'] ?? false) ? 'telegram-sent' : 'telegram-not-sent'; ?>">
                                <i class="fab fa-telegram"></i>
                                <?php echo ($app['telegram_sent'] ?? false) ? 'Отправлено' : 'Не отправлено'; ?>
                            </div>
                            <?php if ($app['status'] === 'выполнена' && ($app['telegram_completion_sent'] ?? false)): ?>
                            <div class="telegram-status <?php echo ($app['telegram_message_edited'] ?? false) ? 'telegram-edited' : 'telegram-sent'; ?>">
                                <i class="fas <?php echo ($app['telegram_message_edited'] ?? false) ? 'fa-edit' : 'fa-check-circle'; ?>"></i>
                                <?php echo ($app['telegram_message_edited'] ?? false) ? 'Сообщение отредактировано' : 'Уведомление отправлено'; ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($app['status'] === 'новая' && (in_array('all', $permissions) || in_array('accept_applications', $permissions))): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="form_token" value="<?php echo $_SESSION['form_token']; ?>">
                                    <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                    <button type="submit" name="action" value="accept" class="action-btn btn-accept"><i class="fas fa-check"></i> Принять</button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="form_token" value="<?php echo $_SESSION['form_token']; ?>">
                                    <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                    <button type="submit" name="action" value="reject" class="action-btn btn-reject" onclick="return confirm('Отклонить заявку?')"><i class="fas fa-times"></i> Отклонить</button>
                                </form>
                                <?php endif; ?>
                                
                                <?php if (($app['status'] === 'принята' || $app['status'] === 'передата') && $app['assigned_to'] === $admin_name): ?>
                                <?php if (in_array('all', $permissions) || in_array('complete_applications', $permissions)): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="form_token" value="<?php echo $_SESSION['form_token']; ?>">
                                    <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                    <button type="submit" name="action" value="complete" class="action-btn btn-complete" onclick="return confirm('Отметить заявку как выполненную и обновить сообщение в Telegram?')"><i class="fas fa-check-double"></i> Выполнено</button>
                                </form>
                                <?php endif; ?>
                                
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="form_token" value="<?php echo $_SESSION['form_token']; ?>">
                                    <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                    <button type="submit" name="action" value="return" class="action-btn btn-return" onclick="return confirm('Вернуть заявку в исходное состояние?')"><i class="fas fa-undo"></i> Вернуть</button>
                                </form>
                                <?php endif; ?>
                                
                                <button type="button" class="history-btn" onclick="openHistoryModal('<?php echo $app['id']; ?>')"><i class="fas fa-history"></i></button>
                                
                                <?php if (in_array('all', $permissions) || $admin_role == 'admin'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="form_token" value="<?php echo $_SESSION['form_token']; ?>">
                                    <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                    <button type="submit" name="action" value="delete" class="action-btn btn-delete" onclick="return confirm('Удалить заявку?')"><i class="fas fa-trash"></i></button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <div id="historyModal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3 class="modal-title"><i class="fas fa-history"></i> История заявки</h3></div>
            <div class="modal-body"><div id="historyContent"></div></div>
            <div class="modal-footer">
                <button type="button" class="action-btn btn-delete" onclick="closeHistoryModal()">Закрыть</button>
            </div>
        </div>
    </div>

    <script>
        function filterByStatus(status) {
            const url = new URL(window.location.href);
            if (status === 'all') {
                url.searchParams.delete('status');
            } else {
                url.searchParams.set('status', status);
            }
            window.location.href = url.toString();
        }
        
        function filterByDate(date) {
            const url = new URL(window.location.href);
            if (date) {
                url.searchParams.set('date', date);
            } else {
                url.searchParams.delete('date');
            }
            window.location.href = url.toString();
        }
        
        function clearFilters() {
            window.location.href = 'admin_panel.php';
        }
        
        async function openHistoryModal(appId) {
            try {
                const response = await fetch('get_application_history.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ app_id: appId })
                });
                const result = await response.json();
                if (result.success && result.history) {
                    let historyHtml = '<div style="max-height: 300px; overflow-y: auto;">';
                    result.history.forEach(item => {
                        historyHtml += `<div style="padding: 10px; border-bottom: 1px solid #eee;"><strong>${item.action}</strong><br><small>${item.user} - ${item.timestamp}</small></div>`;
                    });
                    historyHtml += '</div>';
                    document.getElementById('historyContent').innerHTML = historyHtml;
                    document.getElementById('historyModal').style.display = 'flex';
                } else {
                    alert('Не удалось загрузить историю');
                }
            } catch (error) {
                alert('Ошибка загрузки истории');
            }
        }
        function closeHistoryModal() {
            document.getElementById('historyModal').style.display = 'none';
            document.getElementById('historyContent').innerHTML = '';
        }
        document.getElementById('historyModal').addEventListener('click', function(e) {
            if (e.target === this) closeHistoryModal();
        });
        
        setTimeout(function() {
            const messages = document.querySelectorAll('.message');
            messages.forEach(msg => {
                msg.style.opacity = '0';
                setTimeout(() => msg.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>