<?php
// install.php - универсальный установщик системы версия 3.1 (с улучшениями)

session_start();
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$error = '';
$success = '';

// Обработка формы установки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step == 3) {
    $telegram_bot_token = trim($_POST['telegram_bot_token'] ?? '');
    $telegram_chat_id = trim($_POST['telegram_chat_id'] ?? '');
    $admin_login = trim($_POST['admin_login'] ?? 'admin');
    $admin_password = trim($_POST['admin_password'] ?? '');
    $admin_name = trim($_POST['admin_name'] ?? 'Администратор');
    
    if (empty($telegram_bot_token) || empty($telegram_chat_id) || empty($admin_password)) {
        $error = 'Заполните все обязательные поля';
        $step = 2; // Возвращаем на шаг 2 при ошибке
    } else {
        // Создаем все файлы
        if (createSystemFiles($telegram_bot_token, $telegram_chat_id, $admin_login, $admin_password, $admin_name)) {
            $success = 'Система успешно установлена!';
            $step = 4;
        } else {
            $error = 'Ошибка при создании файлов. Проверьте права доступа к папкам.';
            $step = 3;
        }
    }
}

// Функция создания всех файлов
function createSystemFiles($bot_token, $chat_id, $admin_login, $admin_password, $admin_name) {
    // Создаем папки
    $folders = ['load', 'logins', 'logs', 'html_templates'];
    foreach ($folders as $folder) {
        if (!is_dir($folder)) {
            if (!mkdir($folder, 0755, true)) {
                return false;
            }
        }
    }
    
    // 1. Создаем файл логинов с ролями
    $logins_file = 'logins/logins.json';
    $logins_data = [
        [
            "login" => $admin_login,
            "password_hash" => password_hash($admin_password, PASSWORD_DEFAULT),
            "name" => $admin_name,
            "role" => "admin",
            "permissions" => ["all"],
            "created_at" => date('Y-m-d H:i:s'),
            "last_login" => date('Y-m-d H:i:s'),
            "ip_address" => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            "user_agent" => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            "is_active" => true,
            "login_history" => [
                [
                    "timestamp" => date('Y-m-d H:i:s'),
                    "ip_address" => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    "user_agent" => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                    "action" => "initial_creation"
                ]
            ]
        ]
    ];
    
    if (!file_put_contents($logins_file, json_encode($logins_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
        return false;
    }
    
    // 2. Создаем конфигурационный файл для Telegram
    $config_file = 'logins/config.json';
    $config_data = [
        'telegram_bot_token' => $bot_token,
        'telegram_chat_id' => $chat_id,
        'created_at' => date('Y-m-d H:i:s'),
        'created_by' => $admin_name
    ];
    
    if (!file_put_contents($config_file, json_encode($config_data, JSON_PRETTY_PRINT))) {
        return false;
    }
    
    // 3. Создаем файл заявок
    $applications_file = 'load/zayavki.json';
    if (!file_put_contents($applications_file, json_encode([]))) {
        return false;
    }
    
    // 4. Создаем файл логов
    $logs_file = 'logs/admin_logs.json';
    $initial_log = [
        [
            "id" => uniqid(),
            "action" => "system_installation",
            "user" => $admin_name,
            "details" => "Система установлена",
            "timestamp" => date('Y-m-d H:i:s'),
            "ip_address" => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]
    ];
    if (!file_put_contents($logs_file, json_encode($initial_log, JSON_PRETTY_PRINT))) {
        return false;
    }
    
    // 5. Создаем шаблон HTML
    $template_file = 'html_templates/default.html';
    $template_content = <<<HTML
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Юридическая консультация | Заказать звонок</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f5f7fa; color: #333; line-height: 1.6; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        header { background-color: #1e3a5f; color: white; padding: 20px 0; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); position: sticky; top: 0; z-index: 1000; }
        .header-content { display: flex; justify-content: space-between; align-items: center; }
        .logo { display: flex; align-items: center; gap: 15px; }
        .logo-icon { font-size: 32px; color: #d4af37; }
        .logo-text { font-size: 24px; font-weight: 700; }
        .logo-subtext { font-size: 14px; color: #a3c4ff; margin-top: 2px; }
        nav ul { display: flex; list-style: none; gap: 30px; }
        nav a { color: white; text-decoration: none; font-weight: 500; transition: color 0.3s; }
        nav a:hover { color: #d4af37; }
        .main-content { display: flex; flex-wrap: wrap; gap: 40px; padding: 80px 0; }
        .content-right { flex: 1; min-width: 300px; }
        .form-container { background-color: white; border-radius: 15px; padding: 40px 30px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08); border-top: 5px solid #d4af37; }
        .form-title { color: #1e3a5f; text-align: center; margin-bottom: 10px; font-size: 26px; }
        .form-subtitle { text-align: center; color: #666; margin-bottom: 30px; font-size: 16px; }
        .form-note { background-color: #f0f8ff; padding: 15px; border-radius: 8px; margin-top: 25px; border-left: 4px solid #4ecdc4; font-size: 14px; }
        footer { background-color: #1e3a5f; color: white; padding: 50px 0 20px; }
        .footer-content { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 40px; margin-bottom: 40px; }
        .footer-section { flex: 1; min-width: 250px; }
        .footer-section h3 { color: #d4af37; margin-bottom: 20px; font-size: 22px; }
        .footer-section p { margin-bottom: 15px; opacity: 0.9; }
        .copyright { text-align: center; padding-top: 20px; border-top: 1px solid rgba(255, 255, 255, 0.1); opacity: 0.8; font-size: 14px; }
        .form-input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; }
        .form-button { width: 100%; padding: 14px; background: #1e3a5f; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; font-weight: 600; margin-top: 10px; transition: background 0.3s; }
        .form-button:hover { background: #2a4a7a; }
        .form-button:disabled { background: #ccc; cursor: not-allowed; }
        .result-message { margin-top: 15px; padding: 10px; border-radius: 5px; text-align: center; display: none; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .warning { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
    </style>
</head>
<body>
    <header>
        <div class="container header-content">
            <div class="logo">
                <i class="fas fa-balance-scale logo-icon"></i>
                <div>
                    <div class="logo-text">Юридическая консультация</div>
                    <div class="logo-subtext">Профессиональная правовая помощь</div>
                </div>
            </div>
            <nav>
                <ul>
                    <li><a href="#"><i class="fas fa-home"></i> Главная</a></li>
                    <li><a href="#"><i class="fas fa-gavel"></i> Услуги</a></li>
                    <li><a href="#"><i class="fas fa-phone-alt"></i> Контакты</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container main-content">
        <div class="content-right">
            <div class="form-container">
                <h3 class="form-title"><i class="fas fa-phone-alt"></i> Заказать консультацию юриста</h3>
                <p class="form-subtitle">Оставьте заявку и наш специалист свяжется с вами в течение 15 минут</p>
                
                <div style="max-width: 400px; margin: 0 auto; padding: 20px 0;">
                    <form id="consultationForm" onsubmit="submitForm(event)">
                        <input type="text" id="userName" name="name" placeholder="Ваше имя" required class="form-input">
                        <input type="tel" id="userPhone" name="phone" placeholder="Телефон" required class="form-input">
                        <button type="submit" id="submitBtn" class="form-button">
                            <i class="fas fa-phone"></i> Получить консультацию
                        </button>
                    </form>
                    <div id="resultMessage" class="result-message"></div>
                </div>
                
                <div class="form-note">
                    <p><strong>Конфиденциальность гарантирована.</strong> Все данные защищены. Первая консультация - бесплатно!</p>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Юридическая консультация</h3>
                    <p>Профессиональная правовая помощь для физических и юридических лиц.</p>
                </div>
                <div class="footer-section">
                    <h3>Контакты</h3>
                    <p><i class="fas fa-phone"></i> +7 (999) 123-45-67</p>
                    <p><i class="fas fa-envelope"></i> info@legal-consult.ru</p>
                    <p><i class="fas fa-clock"></i> Пн-Пт: 9:00 - 18:00</p>
                </div>
            </div>
            <div class="copyright">© 2023 Юридическая консультация. Все права защищены.</div>
        </div>
    </footer>

    <script>
        async function submitForm(event) {
            event.preventDefault();
            
            const name = document.getElementById('userName').value.trim();
            const phone = document.getElementById('userPhone').value.trim();
            const submitBtn = document.getElementById('submitBtn');
            const resultMessage = document.getElementById('resultMessage');
            
            if (!name || !phone) {
                showMessage('Пожалуйста, заполните все поля', 'error');
                return;
            }
            
            const phoneRegex = /^[\d\s\-\+\(\)]{10,}$/;
            if (!phoneRegex.test(phone.replace(/\D/g, ''))) {
                showMessage('Введите корректный номер телефона', 'error');
                return;
            }
            
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Отправляем...';
            submitBtn.disabled = true;
            
            const formData = {
                name: name,
                phone: phone,
                timestamp: new Date().toISOString(),
                status: 'новая',
                id: Date.now() + '_' + Math.random().toString(36).substr(2, 9),
                telegram_sent: false,
                assigned_to: '',
                history: []
            };
            
            try {
                const saveResponse = await fetch('save_application.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(formData)
                });
                
                const saveResult = await saveResponse.json();
                
                if (saveResult.success) {
                    showMessage('✅ Заявка успешно отправлена! Наш юрист свяжется с вами в течение 15 минут.', 'success');
                    document.getElementById('consultationForm').reset();
                } else {
                    showMessage('❌ Ошибка при сохранении заявки. Попробуйте позже.', 'error');
                }
            } catch (error) {
                showMessage('❌ Ошибка соединения с сервером.', 'error');
            } finally {
                setTimeout(() => {
                    submitBtn.innerHTML = '<i class="fas fa-phone"></i> Получить консультацию';
                    submitBtn.disabled = false;
                }, 2000);
            }
        }
        
        function showMessage(text, type) {
            const resultMessage = document.getElementById('resultMessage');
            resultMessage.textContent = text;
            resultMessage.className = `result-message \${type}`;
            resultMessage.style.display = 'block';
            setTimeout(() => { resultMessage.style.display = 'none'; }, 5000);
        }
        
        document.getElementById('userPhone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\\D/g, '');
            if (value.length > 0) {
                value = '+7 (' + value.substring(1, 4) + ') ' + value.substring(4, 7) + '-' + value.substring(7, 9) + '-' + value.substring(9, 11);
            }
            e.target.value = value;
        });
    </script>
</body>
</html>
HTML;
    
    if (!file_put_contents($template_file, $template_content)) {
        return false;
    }
    
    // 6. Создаем главную форму из шаблона
    if (!copy($template_file, 'index.html')) {
        return false;
    }
    
    // 7. Создаем остальные файлы
    if (!createSaveApplicationFile($bot_token, $chat_id)) return false;
    if (!createUpdateTelegramFile()) return false;
    if (!createAdminLoginFile()) return false;
    if (!createAdminPanelFile($bot_token, $chat_id)) return false;
    if (!createAdminLogoutFile()) return false;
    if (!createSendTelegramFile($bot_token, $chat_id)) return false;
    if (!createRegFile()) return false;
    if (!createGetApplicationHistoryFile()) return false;
    if (!createModerPanelFile()) return false;
    if (!createTemplateEditorFile()) return false;
    if (!createAdminLogsFile()) return false;
    if (!createHtaccess()) return false;
    
    return true;
}

// Функции создания каждого файла
function createSaveApplicationFile($bot_token, $chat_id) {
    $content = <<<'PHP'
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
PHP;

    return file_put_contents('save_application.php', $content) !== false;
}

function createUpdateTelegramFile() {
    $content = <<<'PHP'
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
PHP;

    return file_put_contents('update_telegram_status.php', $content) !== false;
}

function createAdminLoginFile() {
    $content = <<<'PHP'
<?php
// admin_login.php
session_start();

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: admin_panel.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $login_file = 'logins/logins.json';
    
    if (file_exists($login_file)) {
        $logins = json_decode(file_get_contents($login_file), true);
        
        foreach ($logins as $user) {
            if ($user['login'] === $username && password_verify($password, $user['password_hash'])) {
                // Обновляем информацию о входе
                $user['last_login'] = date('Y-m-d H:i:s');
                $user['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                $user['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
                
                // Добавляем запись в историю входов
                $login_history = $user['login_history'] ?? [];
                $login_history[] = [
                    'timestamp' => date('Y-m-d H:i:s'),
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                    'action' => 'login'
                ];
                $user['login_history'] = $login_history;
                
                // Записываем обновленные данные
                foreach ($logins as &$u) {
                    if ($u['login'] === $username) {
                        $u = $user;
                        break;
                    }
                }
                file_put_contents($login_file, json_encode($logins, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                
                // Записываем лог входа
                $log_data = [
                    'id' => uniqid(),
                    'action' => 'user_login',
                    'user' => $user['name'],
                    'details' => 'Вход в систему',
                    'timestamp' => date('Y-m-d H:i:s'),
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
                ];
                
                $log_file = 'logs/admin_logs.json';
                $logs = [];
                if (file_exists($log_file)) {
                    $logs = json_decode(file_get_contents($log_file), true) ?? [];
                }
                $logs[] = $log_data;
                file_put_contents($log_file, json_encode($logs, JSON_PRETTY_PRINT));
                
                // Создаем сессию
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_name'] = $user['name'];
                $_SESSION['admin_login'] = $user['login'];
                $_SESSION['admin_role'] = $user['role'] ?? 'admin';
                $_SESSION['permissions'] = $user['permissions'] ?? [];
                $_SESSION['login_time'] = time();
                
                header('Location: admin_panel.php');
                exit;
            }
        }
    }
    
    $error = 'Неверный логин или пароль';
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в админ-панель</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: linear-gradient(135deg, #1e3a5f 0%, #2a4a7a 100%); min-height: 100vh; display: flex; justify-content: center; align-items: center; }
        .login-container { background: white; border-radius: 15px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); width: 100%; max-width: 400px; }
        .logo { text-align: center; margin-bottom: 30px; }
        .logo i { font-size: 48px; color: #1e3a5f; margin-bottom: 10px; }
        .logo h1 { color: #1e3a5f; font-size: 24px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; color: #333; font-weight: 500; }
        .form-group input { width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 16px; transition: border-color 0.3s; }
        .form-group input:focus { border-color: #1e3a5f; outline: none; }
        .submit-btn { width: 100%; padding: 14px; background: #1e3a5f; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: background 0.3s; }
        .submit-btn:hover { background: #2a4a7a; }
        .error-message { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 20px; text-align: center; display: <?php echo $error ? 'block' : 'none'; ?>; }
        .info { text-align: center; margin-top: 20px; color: #666; font-size: 14px; }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <i class="fas fa-lock"></i>
            <h1>Вход в админ-панель</h1>
        </div>
        
        <?php if ($error): ?>
        <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username"><i class="fas fa-user"></i> Логин</label>
                <input type="text" id="username" name="username" required placeholder="Введите логин">
            </div>
            <div class="form-group">
                <label for="password"><i class="fas fa-key"></i> Пароль</label>
                <input type="password" id="password" name="password" required placeholder="Введите пароль">
            </div>
            <button type="submit" class="submit-btn"><i class="fas fa-sign-in-alt"></i> Войти</button>
        </form>
        <div class="info"><p>Доступ только для авторизованных сотрудников</p></div>
    </div>
</body>
</html>
PHP;

    return file_put_contents('admin_login.php', $content) !== false;
}

function createAdminPanelFile($bot_token, $chat_id) {
    $content = <<<'PHP'
<?php
// admin_panel.php
session_start();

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $app_id = $_POST['app_id'] ?? '';
    $target_user = $_POST['target_user'] ?? '';
    
    $file_path = 'load/zayavki.json';
    $applications = [];
    
    if (file_exists($file_path)) {
        $content = file_get_contents($file_path);
        $applications = json_decode($content, true) ?? [];
    }
    
    switch ($action) {
        case 'accept':
            foreach ($applications as &$app) {
                if ($app['id'] === $app_id && $app['status'] === 'новая') {
                    $app['status'] = 'принята';
                    $app['assigned_to'] = $admin_name;
                    $app['assigned_time'] = date('Y-m-d H:i:s');
                    $app['accepted_time'] = date('Y-m-d H:i:s');
                    $app['history'][] = ['action' => 'принята', 'user' => $admin_name, 'timestamp' => date('Y-m-d H:i:s')];
                    $message = 'Заявка принята';
                    $message_type = 'success';
                    
                    // Записываем лог
                    logAction('application_accepted', "Принята заявка #" . substr($app_id, 0, 8), $app_id);
                    break;
                }
            }
            break;
            
        case 'reject':
            foreach ($applications as &$app) {
                if ($app['id'] === $app_id && $app['status'] === 'новая') {
                    $app['status'] = 'отклонена';
                    $app['assigned_to'] = $admin_name;
                    $app['history'][] = ['action' => 'отклонена', 'user' => $admin_name, 'timestamp' => date('Y-m-d H:i:s')];
                    $message = 'Заявка отклонена';
                    $message_type = 'warning';
                    
                    // Записываем лог
                    logAction('application_rejected', "Отклонена заявка #" . substr($app_id, 0, 8), $app_id);
                    break;
                }
            }
            break;
            
        case 'complete':
            foreach ($applications as &$app) {
                if ($app['id'] === $app_id && ($app['status'] === 'принята' || $app['assigned_to'] === $admin_name)) {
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
                    
                    // Отправляем уведомление в Telegram (редактируем существующее сообщение)
                    sendCompletionToTelegram($app, $admin_name);
                    
                    // Записываем лог
                    logAction('application_completed', "Выполнена заявка #" . substr($app_id, 0, 8), $app_id);
                    break;
                }
            }
            break;
            
        case 'return':
            foreach ($applications as &$app) {
                if ($app['id'] === $app_id && ($app['status'] === 'принята' || $app['status'] === 'передана')) {
                    $app['status'] = 'новая';
                    $app['assigned_to'] = '';
                    $app['assigned_time'] = '';
                    $app['accepted_time'] = '';
                    $app['processing_time'] = null;
                    $app['history'][] = ['action' => 'возвращена в новую', 'user' => $admin_name, 'timestamp' => date('Y-m-d H:i:s')];
                    $message = 'Заявка возвращена в исходное состояние';
                    $message_type = 'success';
                    
                    // Записываем лог
                    logAction('application_returned', "Возвращена заявка #" . substr($app_id, 0, 8), $app_id);
                    break;
                }
            }
            break;
            
        case 'delete':
            if (in_array('all', $permissions) || $admin_role == 'admin') {
                $applications = array_filter($applications, function($app) use ($app_id) {
                    return $app['id'] !== $app_id;
                });
                $applications = array_values($applications);
                $message = 'Заявка удалена';
                $message_type = 'success';
                
                // Записываем лог
                logAction('application_deleted', "Удалена заявка #" . substr($app_id, 0, 8), $app_id);
            }
            break;
    }
    
    if ($message && file_put_contents($file_path, json_encode($applications, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
        // Успех
    } else if (!$message) {
        $message = 'Действие не выполнено';
        $message_type = 'error';
    }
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
                                <form method="POST" style="display: inline;"><input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                    <button type="submit" name="action" value="accept" class="action-btn btn-accept"><i class="fas fa-check"></i> Принять</button>
                                </form>
                                <form method="POST" style="display: inline;"><input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                    <button type="submit" name="action" value="reject" class="action-btn btn-reject" onclick="return confirm('Отклонить заявку?')"><i class="fas fa-times"></i> Отклонить</button>
                                </form>
                                <?php endif; ?>
                                
                                <?php if (($app['status'] === 'принята' || $app['status'] === 'передана') && $app['assigned_to'] === $admin_name): ?>
                                <?php if (in_array('all', $permissions) || in_array('complete_applications', $permissions)): ?>
                                <form method="POST" style="display: inline;"><input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                    <button type="submit" name="action" value="complete" class="action-btn btn-complete" onclick="return confirm('Отметить заявку как выполненную и обновить сообщение в Telegram?')"><i class="fas fa-check-double"></i> Выполнено</button>
                                </form>
                                <?php endif; ?>
                                
                                <form method="POST" style="display: inline;"><input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                    <button type="submit" name="action" value="return" class="action-btn btn-return" onclick="return confirm('Вернуть заявку в исходное состояние?')"><i class="fas fa-undo"></i> Вернуть</button>
                                </form>
                                <?php endif; ?>
                                
                                <button type="button" class="history-btn" onclick="openHistoryModal('<?php echo $app['id']; ?>')"><i class="fas fa-history"></i></button>
                                
                                <?php if (in_array('all', $permissions) || $admin_role == 'admin'): ?>
                                <form method="POST" style="display: inline;"><input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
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
PHP;

    return file_put_contents('admin_panel.php', $content) !== false;
}

function createAdminLogoutFile() {
    $content = <<<'PHP'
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
PHP;

    return file_put_contents('admin_logout.php', $content) !== false;
}

function createSendTelegramFile($bot_token, $chat_id) {
    $content = <<<'PHP'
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
PHP;

    return file_put_contents('send_telegram_from_admin.php', $content) !== false;
}

function createRegFile() {
    $content = <<<'PHP'
<?php
// reg.php - управление пользователями
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// Проверяем доступ к reg.php
$permissions = $_SESSION['permissions'] ?? [];
if (!in_array('all', $permissions) && !in_array('manage_users', $permissions)) {
    header('Location: admin_panel.php');
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? 'Администратор';
$admin_login = $_SESSION['admin_login'] ?? '';
$login_time = $_SESSION['login_time'] ?? time();

$message = '';
$message_type = '';

// Список всех доступных прав
$all_permissions = [
    'view_all_applications' => 'Просмотр всех заявок',
    'view_assigned_applications' => 'Просмотр назначенных заявок',
    'accept_applications' => 'Принятие заявок',
    'complete_applications' => 'Выполнение заявок',
    'transfer_applications' => 'Передача заявок',
    'delete_applications' => 'Удаление заявок',
    'manage_users' => 'Управление пользователями',
    'edit_templates' => 'Редактирование шаблонов',
    'view_logs' => 'Просмотр логов',
    'all' => 'Все права (администратор)'
];

// Загружаем список пользователей
$login_file = 'logins/logins.json';
$users = [];
if (file_exists($login_file)) {
    $content = file_get_contents($login_file);
    $users = json_decode($content, true) ?? [];
}

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'] ?? '';
    $target_login = $_POST['target_login'] ?? '';
    
    switch ($action) {
        case 'add_user':
            $new_login = trim($_POST['login'] ?? '');
            $new_password = trim($_POST['password'] ?? '');
            $new_name = trim($_POST['name'] ?? '');
            $new_role = trim($_POST['role'] ?? 'custom');
            $selected_permissions = $_POST['permissions'] ?? [];
            
            // Проверяем, существует ли уже такой логин
            $login_exists = false;
            foreach ($users as $user) {
                if ($user['login'] === $new_login) {
                    $login_exists = true;
                    break;
                }
            }
            
            if (!$login_exists && !empty($new_login) && !empty($new_password)) {
                // Если выбрана стандартная роль, устанавливаем соответствующие права
                if ($new_role !== 'custom') {
                    $selected_permissions = getDefaultPermissionsForRole($new_role);
                }
                
                $new_user = [
                    'login' => $new_login,
                    'password_hash' => password_hash($new_password, PASSWORD_DEFAULT),
                    'name' => $new_name ?: $new_login,
                    'role' => $new_role,
                    'permissions' => $selected_permissions,
                    'created_at' => date('Y-m-d H:i:s'),
                    'created_by' => $admin_name,
                    'last_login' => null,
                    'ip_address' => '',
                    'user_agent' => '',
                    'is_active' => true,
                    'login_history' => []
                ];
                
                $users[] = $new_user;
                
                if (file_put_contents($login_file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
                    $message = 'Пользователь успешно добавлен';
                    $message_type = 'success';
                    
                    // Записываем лог
                    logAction('user_added', "Добавлен пользователь: $new_login ($new_name)");
                } else {
                    $message = 'Ошибка сохранения пользователя';
                    $message_type = 'error';
                }
            } else if ($login_exists) {
                $message = 'Пользователь с таким логином уже существует';
                $message_type = 'error';
            } else {
                $message = 'Заполните все обязательные поля';
                $message_type = 'error';
            }
            break;
            
        case 'edit_user':
            $edit_login = trim($_POST['edit_login'] ?? '');
            $edit_name = trim($_POST['edit_name'] ?? '');
            $edit_role = trim($_POST['edit_role'] ?? 'custom');
            $edit_permissions = $_POST['edit_permissions'] ?? [];
            $edit_is_active = isset($_POST['edit_is_active']) ? true : false;
            
            $updated = false;
            foreach ($users as &$user) {
                if ($user['login'] === $target_login) {
                    $user['name'] = $edit_name;
                    $user['role'] = $edit_role;
                    $user['permissions'] = $edit_permissions;
                    $user['is_active'] = $edit_is_active;
                    $updated = true;
                    
                    // Записываем лог
                    logAction('user_edited', "Изменен пользователь: $target_login");
                    break;
                }
            }
            
            if ($updated && file_put_contents($login_file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
                $message = 'Данные пользователя обновлены';
                $message_type = 'success';
            } else {
                $message = 'Ошибка обновления данных';
                $message_type = 'error';
            }
            break;
            
        case 'change_password':
            $new_password = trim($_POST['new_password'] ?? '');
            
            if (!empty($new_password)) {
                $updated = false;
                foreach ($users as &$user) {
                    if ($user['login'] === $target_login) {
                        $user['password_hash'] = password_hash($new_password, PASSWORD_DEFAULT);
                        $updated = true;
                        
                        // Записываем лог
                        logAction('password_changed', "Сменен пароль для: $target_login");
                        break;
                    }
                }
                
                if ($updated && file_put_contents($login_file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
                    $message = 'Пароль успешно изменен';
                    $message_type = 'success';
                } else {
                    $message = 'Ошибка изменения пароля';
                    $message_type = 'error';
                }
            } else {
                $message = 'Введите новый пароль';
                $message_type = 'error';
            }
            break;
            
        case 'delete_user':
            if ($target_login === $admin_login) {
                $message = 'Нельзя удалить свою учетную запись';
                $message_type = 'error';
            } else {
                $users = array_filter($users, function($user) use ($target_login) {
                    return $user['login'] !== $target_login;
                });
                $users = array_values($users);
                
                if (file_put_contents($login_file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
                    $message = 'Пользователь удален';
                    $message_type = 'success';
                    
                    // Записываем лог
                    logAction('user_deleted', "Удален пользователь: $target_login");
                } else {
                    $message = 'Ошибка удаления пользователя';
                    $message_type = 'error';
                }
            }
            break;
    }
    
    // Перезагружаем список пользователей
    if (file_exists($login_file)) {
        $content = file_get_contents($login_file);
        $users = json_decode($content, true) ?? [];
    }
}

// Функция для получения прав по умолчанию для роли
function getDefaultPermissionsForRole($role) {
    switch ($role) {
        case 'admin':
            return ['all'];
        case 'manager':
            return ['view_all_applications', 'accept_applications', 'complete_applications', 'transfer_applications', 'view_logs'];
        case 'moderator':
            return ['view_all_applications', 'edit_templates', 'view_logs'];
        case 'operator':
            return ['view_all_applications', 'accept_applications', 'transfer_applications'];
        case 'executor':
            return ['view_assigned_applications', 'complete_applications'];
        default:
            return [];
    }
}

// Функция записи логов
function logAction($action_type, $details) {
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

// Функция проверки онлайн статуса (последние 5 минут)
function isUserOnline($last_login) {
    if (!$last_login) return false;
    $last_login_time = strtotime($last_login);
    $current_time = time();
    return ($current_time - $last_login_time) < 300; // 5 минут
}

// Загружаем настройки Telegram
$config_file = 'logins/config.json';
$telegram_config = [];
if (file_exists($config_file)) {
    $telegram_config = json_decode(file_get_contents($config_file), true) ?? [];
}

// Стандартные роли для выбора
$standard_roles = [
    'admin' => 'Администратор (все права)',
    'manager' => 'Менеджер',
    'moderator' => 'Модератор',
    'operator' => 'Оператор',
    'executor' => 'Исполнитель',
    'custom' => 'Пользовательская роль'
];

// Определяем выбранного пользователя для редактирования
$selected_user = null;
if (isset($_GET['edit_user'])) {
    foreach ($users as $user) {
        if ($user['login'] === $_GET['edit_user']) {
            $selected_user = $user;
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление пользователями</title>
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
        .back-btn, .logout-btn { background: #d4af37; color: #1e3a5f; padding: 8px 15px; border-radius: 5px; text-decoration: none; font-weight: 600; transition: all 0.3s; }
        .back-btn:hover, .logout-btn:hover { background: #e6c158; transform: translateY(-2px); }
        .admin-container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .message { padding: 15px; border-radius: 5px; margin-bottom: 20px; display: <?php echo $message ? 'block' : 'none'; ?>; }
        .message-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .management-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        @media (max-width: 992px) { .management-grid { grid-template-columns: 1fr; } }
        .form-section, .users-section { background: white; border-radius: 10px; padding: 30px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .section-title { color: #1e3a5f; font-size: 22px; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #f0f8ff; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; color: #333; font-weight: 500; }
        .form-group input, .form-group select { width: 100%; padding: 10px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 16px; transition: border-color 0.3s; }
        .form-group input:focus, .form-group select:focus { border-color: #1e3a5f; outline: none; }
        .submit-btn { background: #1e3a5f; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: background 0.3s; width: 100%; }
        .submit-btn:hover { background: #2a4a7a; }
        .users-table { width: 100%; border-collapse: collapse; }
        .users-table th { background: #f8f9fa; color: #1e3a5f; text-align: left; padding: 12px; border-bottom: 2px solid #e9ecef; font-weight: 600; }
        .users-table td { padding: 12px; border-bottom: 1px solid #e9ecef; }
        .users-table tr:hover { background: #f8f9fa; }
        .role-badge { display: inline-block; padding: 3px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; }
        .role-admin { background: #d4af37; color: #1e3a5f; } .role-manager { background: #17a2b8; color: white; } .role-moderator { background: #6f42c1; color: white; } .role-operator { background: #6c757d; color: white; } .role-executor { background: #28a745; color: white; } .role-custom { background: #fd7e14; color: white; }
        .user-actions { display: flex; gap: 5px; flex-wrap: wrap; }
        .action-btn { padding: 5px 10px; border: none; border-radius: 4px; font-size: 12px; cursor: pointer; font-weight: 500; transition: all 0.2s; }
        .btn-delete { background: #dc3545; color: white; } .btn-reset { background: #ffc107; color: #212529; } .btn-permissions { background: #6f42c1; color: white; } .btn-edit { background: #17a2b8; color: white; } .btn-info { background: #20c997; color: white; } .btn-toggle { background: #fd7e14; color: white; } .btn-password { background: #28a745; color: white; }
        .action-btn:hover { opacity: 0.9; transform: translateY(-1px); }
        .permissions-list { font-size: 12px; color: #666; margin-top: 5px; }
        .permissions-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px; margin: 15px 0; }
        .permission-item { display: flex; align-items: center; gap: 8px; }
        .permission-item input[type="checkbox"] { width: auto; }
        .permissions-section { margin: 15px 0; padding: 15px; background: #f8f9fa; border-radius: 8px; }
        .permissions-section h4 { margin-bottom: 10px; color: #1e3a5f; }
        .user-status { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; }
        .status-active { background: #d4edda; color: #155724; } .status-inactive { background: #f8d7da; color: #721c24; }
        .online-status { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 5px; }
        .online { background: #28a745; } .offline { background: #6c757d; }
        .user-details { background: #f8f9fa; border-radius: 8px; padding: 20px; margin-top: 20px; }
        .user-details h4 { color: #1e3a5f; margin-bottom: 15px; }
        .detail-row { display: flex; margin-bottom: 10px; }
        .detail-label { font-weight: 600; width: 150px; color: #666; }
        .detail-value { flex: 1; }
        .login-history { max-height: 200px; overflow-y: auto; margin-top: 10px; }
        .login-history-item { padding: 8px; border-bottom: 1px solid #e9ecef; font-size: 12px; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center; }
        .modal-content { background: white; border-radius: 10px; padding: 30px; width: 90%; max-width: 500px; max-height: 80vh; overflow-y: auto; }
        .modal-header { margin-bottom: 20px; }
        .modal-title { color: #1e3a5f; font-size: 20px; }
        .modal-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        .telegram-config { background: #e7f3ff; border-radius: 8px; padding: 20px; margin-top: 30px; }
        .telegram-config h3 { color: #1e3a5f; margin-bottom: 15px; }
        .checkbox-group { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
        .checkbox-group input[type="checkbox"] { width: auto; }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header class="admin-header">
        <div class="header-content">
            <div class="header-left">
                <div class="admin-logo"><i class="fas fa-users-cog"></i></div>
                <div class="admin-title">
                    <h1>Управление пользователями</h1>
                    <p>Только для администраторов</p>
                </div>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <div><strong><?php echo htmlspecialchars($admin_name); ?></strong><div style="font-size: 12px;">Администратор</div></div>
                </div>
                <a href="admin_panel.php" class="back-btn"><i class="fas fa-arrow-left"></i> Назад</a>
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
        <div class="management-grid">
            <div class="form-section">
                <h2 class="section-title"><i class="fas fa-user-plus"></i> <?php echo $selected_user ? 'Редактировать пользователя' : 'Добавить пользователя'; ?></h2>
                
                <?php if ($selected_user): ?>
                <!-- Форма редактирования пользователя -->
                <form method="POST" action="">
                    <input type="hidden" name="action" value="edit_user">
                    <input type="hidden" name="target_login" value="<?php echo htmlspecialchars($selected_user['login']); ?>">
                    
                    <div class="form-group">
                        <label for="edit_login">Логин</label>
                        <input type="text" id="edit_login" value="<?php echo htmlspecialchars($selected_user['login']); ?>" disabled style="background: #f8f9fa;">
                        <small style="color: #666;">Логин нельзя изменить</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_name">Имя пользователя</label>
                        <input type="text" id="edit_name" name="edit_name" value="<?php echo htmlspecialchars($selected_user['name']); ?>" placeholder="Введите имя">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_role">Роль</label>
                        <select id="edit_role" name="edit_role" required onchange="updateEditPermissionsByRole(this.value)">
                            <?php foreach ($standard_roles as $value => $label): ?>
                            <option value="<?php echo $value; ?>" <?php echo $selected_user['role'] === $value ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" id="edit_is_active" name="edit_is_active" <?php echo ($selected_user['is_active'] ?? true) ? 'checked' : ''; ?>>
                        <label for="edit_is_active">Активен</label>
                    </div>
                    
                    <div class="permissions-section">
                        <h4>Права доступа:</h4>
                        <div class="permissions-grid" id="editPermissionsContainer">
                            <?php foreach ($all_permissions as $perm => $label): ?>
                            <div class="permission-item">
                                <input type="checkbox" id="edit_perm_<?php echo $perm; ?>" name="edit_permissions[]" value="<?php echo $perm; ?>" 
                                    <?php echo in_array($perm, $selected_user['permissions'] ?? []) ? 'checked' : ''; ?>>
                                <label for="edit_perm_<?php echo $perm; ?>"><?php echo $label; ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <button type="submit" class="submit-btn"><i class="fas fa-save"></i> Сохранить изменения</button>
                    <a href="reg.php" class="action-btn btn-return" style="display: inline-block; margin-top: 10px; text-align: center; width: 100%;"><i class="fas fa-times"></i> Отмена</a>
                </form>
                
                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                    <h4><i class="fas fa-key"></i> Смена пароля</h4>
                    <form method="POST" action="" style="margin-top: 10px;">
                        <input type="hidden" name="action" value="change_password">
                        <input type="hidden" name="target_login" value="<?php echo htmlspecialchars($selected_user['login']); ?>">
                        <div class="form-group">
                            <input type="password" name="new_password" placeholder="Новый пароль" required>
                        </div>
                        <button type="submit" class="action-btn btn-password"><i class="fas fa-key"></i> Сменить пароль</button>
                    </form>
                </div>
                
                <?php else: ?>
                <!-- Форма добавления нового пользователя -->
                <form method="POST" action="">
                    <input type="hidden" name="action" value="add_user">
                    <div class="form-group">
                        <label for="login">Логин *</label>
                        <input type="text" id="login" name="login" required placeholder="Введите логин">
                    </div>
                    <div class="form-group">
                        <label for="password">Пароль *</label>
                        <input type="password" id="password" name="password" required placeholder="Введите пароль">
                    </div>
                    <div class="form-group">
                        <label for="name">Имя пользователя</label>
                        <input type="text" id="name" name="name" placeholder="Введите имя">
                    </div>
                    <div class="form-group">
                        <label for="role">Роль *</label>
                        <select id="role" name="role" required onchange="updatePermissionsByRole(this.value)">
                            <?php foreach ($standard_roles as $value => $label): ?>
                            <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="permissions-section">
                        <h4>Права доступа:</h4>
                        <div class="permissions-grid" id="permissionsContainer">
                            <?php foreach ($all_permissions as $perm => $label): ?>
                            <div class="permission-item">
                                <input type="checkbox" id="perm_<?php echo $perm; ?>" name="permissions[]" value="<?php echo $perm; ?>">
                                <label for="perm_<?php echo $perm; ?>"><?php echo $label; ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <button type="submit" class="submit-btn"><i class="fas fa-plus-circle"></i> Добавить пользователя</button>
                </form>
                <?php endif; ?>
                
                <div class="telegram-config">
                    <h3><i class="fab fa-telegram"></i> Настройки Telegram</h3>
                    <p><strong>Токен бота:</strong> <?php echo htmlspecialchars($telegram_config['telegram_bot_token'] ?? 'Не указан'); ?></p>
                    <p><strong>ID чата:</strong> <?php echo htmlspecialchars($telegram_config['telegram_chat_id'] ?? 'Не указан'); ?></p>
                    <p><strong>Обновлено:</strong> <?php echo htmlspecialchars($telegram_config['updated_at'] ?? $telegram_config['created_at'] ?? 'Неизвестно'); ?></p>
                </div>
            </div>
            
            <div class="users-section">
                <h2 class="section-title"><i class="fas fa-users"></i> Список пользователей (<?php echo count($users); ?>)</h2>
                <?php if (empty($users)): ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-user-slash" style="font-size: 48px; margin-bottom: 20px; opacity: 0.5;"></i>
                    <h3>Нет пользователей</h3><p>Добавьте первого пользователя</p>
                </div>
                <?php else: ?>
                <table class="users-table">
                    <thead><tr><th>Логин</th><th>Имя</th><th>Роль</th><th>Статус</th><th>Онлайн</th><th>Последний вход</th><th>Действия</th></tr></thead>
                    <tbody>
                        <?php foreach ($users as $user): 
                            $is_current = $user['login'] === $admin_login;
                            $is_online = isUserOnline($user['last_login'] ?? '');
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($user['login']); ?></strong>
                                <?php if ($is_current): ?><span style="color: #d4af37; font-size: 10px;">(Вы)</span><?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                            <td>
                                <span class="role-badge role-<?php echo $user['role']; ?>"><?php echo $user['role']; ?></span>
                            </td>
                            <td>
                                <?php if ($user['is_active'] ?? true): ?>
                                <span class="user-status status-active">активен</span>
                                <?php else: ?>
                                <span class="user-status status-inactive">неактивен</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="online-status <?php echo $is_online ? 'online' : 'offline'; ?>"></span>
                                <?php echo $is_online ? 'Онлайн' : 'Офлайн'; ?>
                            </td>
                            <td>
                                <?php if ($user['last_login']): ?>
                                <?php echo date('d.m.Y H:i', strtotime($user['last_login'])); ?>
                                <?php else: ?>
                                <span style="color: #999;">Никогда</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="user-actions">
                                    <button type="button" class="action-btn btn-info" onclick="showUserDetails('<?php echo htmlspecialchars($user['login'], ENT_QUOTES); ?>')">
                                        <i class="fas fa-info-circle"></i>
                                    </button>
                                    <?php if (!$is_current): ?>
                                    <a href="?edit_user=<?php echo urlencode($user['login']); ?>" class="action-btn btn-edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Удалить пользователя <?php echo htmlspecialchars($user['login']); ?>?')">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="target_login" value="<?php echo htmlspecialchars($user['login']); ?>">
                                        <button type="submit" class="action-btn btn-delete"><i class="fas fa-trash"></i></button>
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
    </div>

    <!-- Модальное окно с детальной информацией о пользователе -->
    <div id="userDetailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title"><i class="fas fa-user-circle"></i> Информация о пользователе</h3>
            </div>
            <div class="modal-body" id="userDetailsContent">
                <!-- Контент будет загружен через AJAX -->
            </div>
            <div class="modal-footer">
                <button type="button" class="action-btn btn-delete" onclick="closeUserDetailsModal()">Закрыть</button>
            </div>
        </div>
    </div>

    <script>
        // Обновление прав при выборе стандартной роли (добавление)
        function updatePermissionsByRole(role) {
            const permissionsMap = {
                'admin': ['all'],
                'manager': ['view_all_applications', 'accept_applications', 'complete_applications', 'transfer_applications', 'view_logs'],
                'moderator': ['view_all_applications', 'edit_templates', 'view_logs'],
                'operator': ['view_all_applications', 'accept_applications', 'transfer_applications'],
                'executor': ['view_assigned_applications', 'complete_applications'],
                'custom': []
            };
            
            const permissions = permissionsMap[role] || [];
            
            // Сбрасываем все чекбоксы
            document.querySelectorAll('#permissionsContainer input[type="checkbox"]').forEach(cb => {
                cb.checked = false;
            });
            
            // Устанавливаем права для выбранной роли
            permissions.forEach(perm => {
                const cb = document.getElementById('perm_' + perm);
                if (cb) cb.checked = true;
            });
        }
        
        // Обновление прав при выборе стандартной роли (редактирование)
        function updateEditPermissionsByRole(role) {
            const permissionsMap = {
                'admin': ['all'],
                'manager': ['view_all_applications', 'accept_applications', 'complete_applications', 'transfer_applications', 'view_logs'],
                'moderator': ['view_all_applications', 'edit_templates', 'view_logs'],
                'operator': ['view_all_applications', 'accept_applications', 'transfer_applications'],
                'executor': ['view_assigned_applications', 'complete_applications'],
                'custom': []
            };
            
            const permissions = permissionsMap[role] || [];
            
            // Сбрасываем все чекбоксы
            document.querySelectorAll('#editPermissionsContainer input[type="checkbox"]').forEach(cb => {
                cb.checked = false;
            });
            
            // Устанавливаем права для выбранной роли
            permissions.forEach(perm => {
                const cb = document.getElementById('edit_perm_' + perm);
                if (cb) cb.checked = true;
            });
        }
        
        // Показать детальную информацию о пользователе
        async function showUserDetails(login) {
            try {
                const response = await fetch('get_user_details.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ login: login })
                });
                const result = await response.json();
                
                if (result.success && result.user) {
                    const user = result.user;
                    let detailsHtml = `
                        <div class="user-details">
                            <div class="detail-row">
                                <div class="detail-label">Логин:</div>
                                <div class="detail-value"><strong>${user.login}</strong></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Имя:</div>
                                <div class="detail-value">${user.name}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Роль:</div>
                                <div class="detail-value"><span class="role-badge role-${user.role}">${user.role}</span></div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Статус:</div>
                                <div class="detail-value">
                                    ${user.is_active ? 
                                        '<span class="user-status status-active">активен</span>' : 
                                        '<span class="user-status status-inactive">неактивен</span>'
                                    }
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Создан:</div>
                                <div class="detail-value">${user.created_at ? new Date(user.created_at).toLocaleString('ru-RU') : 'Неизвестно'}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Создал:</div>
                                <div class="detail-value">${user.created_by || 'Система'}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Последний вход:</div>
                                <div class="detail-value">${user.last_login ? new Date(user.last_login).toLocaleString('ru-RU') : 'Никогда'}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">IP адрес:</div>
                                <div class="detail-value">${user.ip_address || 'Неизвестно'}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Браузер:</div>
                                <div class="detail-value"><small>${user.user_agent || 'Неизвестно'}</small></div>
                            </div>`;
                    
                    if (user.login_history && user.login_history.length > 0) {
                        detailsHtml += `
                            <h4>История входов:</h4>
                            <div class="login-history">
                                ${user.login_history.map(login => `
                                    <div class="login-history-item">
                                        <strong>${new Date(login.timestamp).toLocaleString('ru-RU')}</strong><br>
                                        IP: ${login.ip_address || 'Неизвестно'}<br>
                                        Действие: ${login.action || 'вход'}
                                    </div>
                                `).join('')}
                            </div>`;
                    }
                    
                    detailsHtml += `</div>`;
                    document.getElementById('userDetailsContent').innerHTML = detailsHtml;
                    document.getElementById('userDetailsModal').style.display = 'flex';
                } else {
                    alert('Не удалось загрузить информацию о пользователе');
                }
            } catch (error) {
                alert('Ошибка загрузки информации о пользователе');
            }
        }
        
        function closeUserDetailsModal() {
            document.getElementById('userDetailsModal').style.display = 'none';
            document.getElementById('userDetailsContent').innerHTML = '';
        }
        
        document.getElementById('userDetailsModal').addEventListener('click', function(e) {
            if (e.target === this) closeUserDetailsModal();
        });
        
        // Очистка сообщений через 5 секунд
        setTimeout(function() {
            const messages = document.querySelectorAll('.message');
            messages.forEach(msg => {
                msg.style.opacity = '0';
                setTimeout(() => msg.remove(), 500);
            });
        }, 5000);
        
        // Инициализация прав для текущей роли при загрузке
        document.addEventListener('DOMContentLoaded', function() {
            const roleSelect = document.getElementById('role');
            if (roleSelect) {
                updatePermissionsByRole(roleSelect.value);
            }
            
            const editRoleSelect = document.getElementById('edit_role');
            if (editRoleSelect) {
                updateEditPermissionsByRole(editRoleSelect.value);
            }
        });
    </script>
</body>
</html>
PHP;

    // Создаем вспомогательный файл для получения деталей пользователя
    $helper_content = <<<'PHP'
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
PHP;

    file_put_contents('get_user_details.php', $helper_content);

    return file_put_contents('reg.php', $content) !== false;
}

function createGetApplicationHistoryFile() {
    $content = <<<'PHP'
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
PHP;

    return file_put_contents('get_application_history.php', $content) !== false;
}

function createModerPanelFile() {
    $content = <<<'PHP'
<?php
// moder_panel.php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// Проверяем доступ к moder_panel.php
$permissions = $_SESSION['permissions'] ?? [];
if (!in_array('all', $permissions) && !in_array('edit_templates', $permissions)) {
    header('Location: admin_panel.php');
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? 'Модератор';

$message = '';
$message_type = '';

// Обработка сохранения шаблона
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_template') {
        $template_content = $_POST['template_content'] ?? '';
        $template_name = $_POST['template_name'] ?? 'default.html';
        
        // Проверяем, что это HTML файл
        if (preg_match('/\.html$/', $template_name)) {
            $template_path = 'html_templates/' . $template_name;
            
            if (file_put_contents($template_path, $template_content)) {
                $message = 'Шаблон сохранен';
                $message_type = 'success';
            } else {
                $message = 'Ошибка сохранения шаблона';
                $message_type = 'error';
            }
        } else {
            $message = 'Недопустимое имя файла. Должен быть .html';
            $message_type = 'error';
        }
    } elseif ($action === 'apply_template') {
        $template_name = $_POST['template_name'] ?? 'default.html';
        $template_path = 'html_templates/' . $template_name;
        $index_path = 'index.html';
        
        if (file_exists($template_path)) {
            if (copy($template_path, $index_path)) {
                $message = 'Шаблон применен к главной странице';
                $message_type = 'success';
            } else {
                $message = 'Ошибка применения шаблона';
                $message_type = 'error';
            }
        } else {
            $message = 'Шаблон не найден';
            $message_type = 'error';
        }
    }
}

// Получаем список шаблонов
$templates = [];
$template_dir = 'html_templates';
if (is_dir($template_dir)) {
    $files = scandir($template_dir);
    foreach ($files as $file) {
        if (preg_match('/\.html$/', $file)) {
            $templates[] = $file;
        }
    }
}

// Загружаем текущий шаблон для редактирования
$current_template = 'default.html';
if (isset($_GET['template']) && in_array($_GET['template'], $templates)) {
    $current_template = $_GET['template'];
}

$template_content = '';
$template_path = $template_dir . '/' . $current_template;
if (file_exists($template_path)) {
    $template_content = htmlspecialchars(file_get_contents($template_path));
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактор шаблонов</title>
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
        .back-btn, .logout-btn { background: #d4af37; color: #1e3a5f; padding: 8px 15px; border-radius: 5px; text-decoration: none; font-weight: 600; transition: all 0.3s; }
        .back-btn:hover, .logout-btn:hover { background: #e6c158; transform: translateY(-2px); }
        .admin-container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .message { padding: 15px; border-radius: 5px; margin-bottom: 20px; display: <?php echo $message ? 'block' : 'none'; ?>; }
        .message-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; } .message-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .editor-grid { display: grid; grid-template-columns: 300px 1fr; gap: 30px; }
        @media (max-width: 992px) { .editor-grid { grid-template-columns: 1fr; } }
        .templates-section, .editor-section { background: white; border-radius: 10px; padding: 30px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .section-title { color: #1e3a5f; font-size: 22px; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #f0f8ff; }
        .templates-list { list-style: none; padding: 0; }
        .templates-list li { padding: 10px 15px; border-bottom: 1px solid #eee; cursor: pointer; transition: background 0.3s; }
        .templates-list li:hover { background: #f0f8ff; }
        .templates-list li.active { background: #e7f3ff; border-left: 3px solid #1e3a5f; }
        .template-actions { margin-top: 20px; }
        .action-btn { padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer; font-weight: 500; transition: all 0.2s; margin-right: 10px; margin-bottom: 10px; }
        .btn-apply { background: #28a745; color: white; } .btn-save { background: #17a2b8; color: white; } .btn-preview { background: #6f42c1; color: white; }
        .action-btn:hover { opacity: 0.9; transform: translateY(-1px); }
        .editor-area { width: 100%; height: 600px; font-family: 'Courier New', monospace; font-size: 14px; padding: 15px; border: 1px solid #ddd; border-radius: 5px; resize: vertical; }
        .preview-frame { width: 100%; height: 600px; border: 1px solid #ddd; border-radius: 5px; }
        .tab-buttons { display: flex; margin-bottom: 20px; }
        .tab-button { padding: 10px 20px; border: none; background: #f8f9fa; cursor: pointer; border-radius: 5px 5px 0 0; margin-right: 5px; }
        .tab-button.active { background: #1e3a5f; color: white; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header class="admin-header">
        <div class="header-content">
            <div class="header-left">
                <div class="admin-logo"><i class="fas fa-edit"></i></div>
                <div class="admin-title">
                    <h1>Редактор шаблонов</h1>
                    <p>Редактирование HTML шаблонов</p>
                </div>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <div><strong><?php echo htmlspecialchars($admin_name); ?></strong><div style="font-size: 12px;">Модератор</div></div>
                </div>
                <a href="admin_panel.php" class="back-btn"><i class="fas fa-arrow-left"></i> Назад</a>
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
        <div class="editor-grid">
            <div class="templates-section">
                <h2 class="section-title"><i class="fas fa-file-code"></i> Шаблоны</h2>
                <ul class="templates-list">
                    <?php foreach ($templates as $template): ?>
                    <li class="<?php echo $template === $current_template ? 'active' : ''; ?>" 
                        onclick="window.location.href='?template=<?php echo urlencode($template); ?>'">
                        <i class="fas fa-file-alt"></i> <?php echo htmlspecialchars($template); ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
                
                <div class="template-actions">
                    <form method="POST" action="" style="display: inline;">
                        <input type="hidden" name="action" value="apply_template">
                        <input type="hidden" name="template_name" value="<?php echo htmlspecialchars($current_template); ?>">
                        <button type="submit" class="action-btn btn-apply" onclick="return confirm('Применить этот шаблон к главной странице?')">
                            <i class="fas fa-check"></i> Применить
                        </button>
                    </form>
                    <button type="button" class="action-btn btn-preview" onclick="togglePreview()">
                        <i class="fas fa-eye"></i> Предпросмотр
                    </button>
                </div>
            </div>
            
            <div class="editor-section">
                <h2 class="section-title"><i class="fas fa-edit"></i> Редактор: <?php echo htmlspecialchars($current_template); ?></h2>
                
                <div class="tab-buttons">
                    <button class="tab-button active" onclick="switchTab('edit')">Редактирование</button>
                    <button class="tab-button" onclick="switchTab('preview')">Предпросмотр</button>
                </div>
                
                <div id="editTab" class="tab-content active">
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="save_template">
                        <input type="hidden" name="template_name" value="<?php echo htmlspecialchars($current_template); ?>">
                        <textarea class="editor-area" name="template_content" id="templateContent"><?php echo $template_content; ?></textarea>
                        <div style="margin-top: 15px;">
                            <button type="submit" class="action-btn btn-save"><i class="fas fa-save"></i> Сохранить</button>
                        </div>
                    </form>
                </div>
                
                <div id="previewTab" class="tab-content">
                    <iframe class="preview-frame" id="previewFrame" srcdoc=""></iframe>
                </div>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName + 'Tab').classList.add('active');
            event.target.classList.add('active');
            
            // Update preview if switching to preview tab
            if (tabName === 'preview') {
                updatePreview();
            }
        }
        
        function updatePreview() {
            const content = document.getElementById('templateContent').value;
            document.getElementById('previewFrame').srcdoc = content;
        }
        
        function togglePreview() {
            const previewTab = document.getElementById('previewTab');
            const isPreviewActive = previewTab.classList.contains('active');
            
            if (!isPreviewActive) {
                switchTab('preview');
            } else {
                switchTab('edit');
            }
        }
        
        // Auto-save reminder
        let isChanged = false;
        document.getElementById('templateContent').addEventListener('input', function() {
            isChanged = true;
        });
        
        window.addEventListener('beforeunload', function(e) {
            if (isChanged) {
                e.preventDefault();
                e.returnValue = 'У вас есть несохраненные изменения. Вы уверены, что хотите уйти?';
            }
        });
    </script>
</body>
</html>
PHP;

    return file_put_contents('moder_panel.php', $content) !== false;
}

function createTemplateEditorFile() {
    $content = <<<'PHP'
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
PHP;

    return file_put_contents('template_editor.php', $content) !== false;
}

function createAdminLogsFile() {
    $content = <<<'PHP'
<?php
// admin_logs.php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// Проверяем доступ к admin_logs.php
$permissions = $_SESSION['permissions'] ?? [];
if (!in_array('all', $permissions) && !in_array('view_logs', $permissions)) {
    header('Location: admin_panel.php');
    exit;
}

$admin_name = $_SESSION['admin_name'] ?? 'Администратор';

// Загружаем логи
$log_file = 'logs/admin_logs.json';
$logs = [];

if (file_exists($log_file)) {
    $content = file_get_contents($log_file);
    $logs = json_decode($content, true) ?? [];
    $logs = array_reverse($logs); // Новые логи сверху
}

// Фильтрация
$filter_action = $_GET['action'] ?? '';
$filter_user = $_GET['user'] ?? '';

if ($filter_action) {
    $logs = array_filter($logs, function($log) use ($filter_action) {
        return stripos($log['action'], $filter_action) !== false;
    });
}

if ($filter_user) {
    $logs = array_filter($logs, function($log) use ($filter_user) {
        return stripos($log['user'], $filter_user) !== false;
    });
}

// Получаем уникальные действия и пользователей для фильтров
$unique_actions = [];
$unique_users = [];

if (file_exists($log_file)) {
    $all_logs = json_decode(file_get_contents($log_file), true) ?? [];
    foreach ($all_logs as $log) {
        if (!in_array($log['action'], $unique_actions)) {
            $unique_actions[] = $log['action'];
        }
        if (!in_array($log['user'], $unique_users)) {
            $unique_users[] = $log['user'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Логи системы</title>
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
        .back-btn, .logout-btn, .clear-btn { background: #d4af37; color: #1e3a5f; padding: 8px 15px; border-radius: 5px; text-decoration: none; font-weight: 600; transition: all 0.3s; }
        .back-btn:hover, .logout-btn:hover, .clear-btn:hover { background: #e6c158; transform: translateY(-2px); }
        .admin-container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .logs-section { background: white; border-radius: 10px; padding: 30px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .section-title { color: #1e3a5f; font-size: 22px; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #f0f8ff; }
        .filters { display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-group { display: flex; align-items: center; gap: 10px; }
        .filter-select, .filter-input { padding: 8px 12px; border: 1px solid #ddd; border-radius: 5px; }
        .logs-table { width: 100%; border-collapse: collapse; }
        .logs-table th { background: #f8f9fa; color: #1e3a5f; text-align: left; padding: 12px; border-bottom: 2px solid #e9ecef; font-weight: 600; }
        .logs-table td { padding: 12px; border-bottom: 1px solid #e9ecef; vertical-align: top; }
        .logs-table tr:hover { background: #f8f9fa; }
        .action-badge { display: inline-block; padding: 3px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; }
        .action-login { background: #17a2b8; color: white; } .action-logout { background: #6c757d; color: white; } .action-application_accepted { background: #28a745; color: white; } .action-application_rejected { background: #dc3545; color: white; } .action-application_completed { background: #20c997; color: white; }
        .time-info { font-size: 12px; color: #666; }
        .details-cell { max-width: 300px; word-break: break-word; }
        @media (max-width: 768px) { .logs-table { display: block; overflow-x: auto; } }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header class="admin-header">
        <div class="header-content">
            <div class="header-left">
                <div class="admin-logo"><i class="fas fa-history"></i></div>
                <div class="admin-title">
                    <h1>Логи системы</h1>
                    <p>История действий пользователей</p>
                </div>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <div><strong><?php echo htmlspecialchars($admin_name); ?></strong></div>
                </div>
                <a href="admin_panel.php" class="back-btn"><i class="fas fa-arrow-left"></i> Назад</a>
                <a href="admin_logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Выйти</a>
            </div>
        </div>
    </header>

    <div class="admin-container">
        <div class="logs-section">
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 2px solid #f0f8ff;">
                <h2 class="section-title"><i class="fas fa-clipboard-list"></i> Записи логов (<?php echo count($logs); ?>)</h2>
                <form method="GET" action="" style="display: flex; gap: 10px; align-items: center;">
                    <select name="action" class="filter-select" onchange="this.form.submit()">
                        <option value="">Все действия</option>
                        <?php foreach ($unique_actions as $action): ?>
                        <option value="<?php echo htmlspecialchars($action); ?>" <?php echo $filter_action === $action ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($action); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="user" class="filter-input" placeholder="Пользователь" value="<?php echo htmlspecialchars($filter_user); ?>" onchange="this.form.submit()">
                    <button type="submit" class="action-btn btn-apply" style="background: #1e3a5f; color: white; padding: 8px 15px; border: none; border-radius: 5px; cursor: pointer;">
                        <i class="fas fa-filter"></i> Фильтр
                    </button>
                    <a href="admin_logs.php" class="clear-btn"><i class="fas fa-times"></i> Сбросить</a>
                </form>
            </div>
            
            <?php if (empty($logs)): ?>
            <div style="text-align: center; padding: 40px; color: #666;">
                <i class="fas fa-clipboard" style="font-size: 48px; margin-bottom: 20px; opacity: 0.5;"></i>
                <h3>Нет записей логов</h3><p>Действия еще не выполнялись или не соответствуют фильтру</p>
            </div>
            <?php else: ?>
            <table class="logs-table">
                <thead><tr><th>Время</th><th>Действие</th><th>Пользователь</th><th>Детали</th><th>IP адрес</th></tr></thead>
                <tbody>
                    <?php foreach ($logs as $log): 
                        $action_class = 'action-' . str_replace(' ', '_', $log['action']);
                    ?>
                    <tr>
                        <td class="time-info"><?php echo date('d.m.Y H:i:s', strtotime($log['timestamp'])); ?></td>
                        <td><span class="action-badge <?php echo $action_class; ?>"><?php echo htmlspecialchars($log['action']); ?></span></td>
                        <td><strong><?php echo htmlspecialchars($log['user']); ?></strong></td>
                        <td class="details-cell"><?php echo htmlspecialchars($log['details'] ?? ''); ?></td>
                        <td><small><?php echo htmlspecialchars($log['ip_address']); ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
PHP;

    return file_put_contents('admin_logs.php', $content) !== false;
}

function createHtaccess() {
    $content = <<<'HTACCESS'
# Запрещаем доступ к конфигурационным файлам и папкам
<Files "*.json">
    Order Allow,Deny
    Deny from all
</Files>

<Files "*.log">
    Order Allow,Deny
    Deny from all
</Files>

# Запрещаем листинг директорий
Options -Indexes

# Защищаем системные папки
<IfModule mod_rewrite.c>
    RewriteEngine On
    
    # Запрещаем прямой доступ к папкам с данными
    RewriteRule ^(load|logins|logs|html_templates)/ - [F,L]
    
    # Перенаправляем на главную страницу если файл не существует
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ index.html [L]
</IfModule>

# Безопасные заголовки
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "SAMEORIGIN"
    Header set X-XSS-Protection "1; mode=block"
</IfModule>

# Настройки PHP (если доступны)
<IfModule mod_php.c>
    php_value upload_max_filesize 10M
    php_value post_max_size 10M
    php_value max_execution_time 300
    php_value max_input_time 300
</IfModule>
HTACCESS;

    return file_put_contents('.htaccess', $content) !== false;
}

// HTML интерфейс установщика
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Установка системы заявок</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: linear-gradient(135deg, #1e3a5f 0%, #2a4a7a 100%); min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
        .install-container { background: white; border-radius: 15px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); width: 100%; max-width: 600px; }
        .logo { text-align: center; margin-bottom: 30px; }
        .logo i { font-size: 48px; color: #1e3a5f; margin-bottom: 10px; }
        .logo h1 { color: #1e3a5f; font-size: 28px; margin-bottom: 5px; }
        .logo p { color: #666; font-size: 16px; }
        .steps { display: flex; justify-content: space-between; margin-bottom: 30px; position: relative; }
        .steps::before { content: ''; position: absolute; top: 20px; left: 0; right: 0; height: 2px; background: #e0e0e0; z-index: 1; }
        .step { text-align: center; position: relative; z-index: 2; flex: 1; }
        .step-circle { width: 40px; height: 40px; border-radius: 50%; background: #e0e0e0; color: #666; display: flex; align-items: center; justify-content: center; font-weight: bold; margin: 0 auto 10px; transition: all 0.3s; }
        .step.active .step-circle { background: #1e3a5f; color: white; }
        .step.completed .step-circle { background: #28a745; color: white; }
        .step-title { font-size: 12px; color: #666; }
        .step.active .step-title { color: #1e3a5f; font-weight: 600; }
        .step-content { margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; color: #333; font-weight: 500; }
        .form-group input { width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 16px; transition: border-color 0.3s; }
        .form-group input:focus { border-color: #1e3a5f; outline: none; }
        .info-box { background: #f0f8ff; border-left: 4px solid #1e3a5f; padding: 15px; margin-bottom: 20px; border-radius: 5px; }
        .info-box h3 { color: #1e3a5f; margin-bottom: 10px; font-size: 16px; }
        .info-box p { font-size: 14px; color: #666; line-height: 1.5; }
        .error-message { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 20px; text-align: center; }
        .success-message { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px; text-align: center; }
        .buttons { display: flex; justify-content: space-between; }
        .btn { padding: 12px 24px; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-next { background: #1e3a5f; color: white; }
        .btn-next:hover { background: #2a4a7a; }
        .btn-prev { background: #6c757d; color: white; }
        .btn-prev:hover { background: #5a6268; }
        .btn-install { background: #28a745; color: white; }
        .btn-install:hover { background: #218838; }
        .btn-complete { background: #28a745; color: white; width: 100%; }
        .btn-complete:hover { background: #218838; }
        .telegram-guide { margin-top: 20px; padding: 15px; background: #e7f3ff; border-radius: 8px; border: 1px solid #a3c4ff; }
        .telegram-guide h3 { color: #1e3a5f; margin-bottom: 10px; }
        .telegram-guide ol { margin-left: 20px; }
        .telegram-guide li { margin-bottom: 5px; }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="install-container">
        <div class="logo">
            <i class="fas fa-cogs"></i>
            <h1>Установка системы заявок</h1>
            <p>Версия 3.1 с улучшениями</p>
        </div>
        
        <div class="steps">
            <div class="step <?php echo $step >= 1 ? 'completed' : ($step == 1 ? 'active' : ''); ?>">
                <div class="step-circle">1</div>
                <div class="step-title">Приветствие</div>
            </div>
            <div class="step <?php echo $step >= 2 ? 'completed' : ($step == 2 ? 'active' : ''); ?>">
                <div class="step-circle">2</div>
                <div class="step-title">Настройка</div>
            </div>
            <div class="step <?php echo $step >= 3 ? 'completed' : ($step == 3 ? 'active' : ''); ?>">
                <div class="step-circle">3</div>
                <div class="step-title">Установка</div>
            </div>
            <div class="step <?php echo $step >= 4 ? 'completed' : ($step == 4 ? 'active' : ''); ?>">
                <div class="step-circle">4</div>
                <div class="step-title">Готово</div>
            </div>
        </div>
        
        <div class="step-content">
            <?php if ($error): ?>
            <div class="error-message"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="success-message"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($step == 1): ?>
            <div class="info-box">
                <h3><i class="fas fa-info-circle"></i> Добро пожаловать!</h3>
                <p>Эта система позволяет управлять заявками с сайта, отправлять уведомления в Telegram и имеет гибкую систему ролей пользователей.</p>
            </div>
            
            <div class="info-box">
                <h3><i class="fas fa-shield-alt"></i> Требования к системе:</h3>
                <p>• PHP 7.4 или выше<br>
                • Доступ на запись в текущую директорию<br>
                • Подключение к интернету для работы с Telegram API</p>
            </div>
            
            <div class="buttons">
                <div></div>
                <a href="?step=2" class="btn btn-next">Далее <i class="fas fa-arrow-right"></i></a>
            </div>
            
            <?php elseif ($step == 2): ?>
            <div class="info-box">
                <h3><i class="fab fa-telegram"></i> Настройка Telegram бота</h3>
                <p>Для получения уведомлений о новых заявках необходимо создать Telegram бота и получить ID чата.</p>
            </div>
            
            <div class="telegram-guide">
                <h3>Как получить данные для Telegram:</h3>
                <ol>
                    <li>Создайте бота через <a href="https://t.me/BotFather" target="_blank">@BotFather</a></li>
                    <li>Скопируйте токен бота (пример: <code>1234567890:ABCdefGHIjklMNOpqrsTUVwxyz</code>)</li>
                    <li>Добавьте бота в нужный чат/группу</li>
                    <li>Получите ID чата через <a href="https://t.me/getidsbot" target="_blank">@getidsbot</a> или другого бота</li>
                </ol>
            </div>
            
            <form method="GET" action="">
                <input type="hidden" name="step" value="3">
                <div class="form-group">
                    <label for="telegram_bot_token"><i class="fab fa-telegram"></i> Токен Telegram бота *</label>
                    <input type="text" id="telegram_bot_token" name="telegram_bot_token" placeholder="Введите токен бота" required>
                </div>
                <div class="form-group">
                    <label for="telegram_chat_id"><i class="fas fa-comments"></i> ID чата в Telegram *</label>
                    <input type="text" id="telegram_chat_id" name="telegram_chat_id" placeholder="Введите ID чата" required>
                </div>
                
                <div class="info-box">
                    <h3><i class="fas fa-user-shield"></i> Данные администратора</h3>
                    <p>Создание учетной записи администратора системы</p>
                </div>
                
                <div class="form-group">
                    <label for="admin_login"><i class="fas fa-user"></i> Логин администратора</label>
                    <input type="text" id="admin_login" name="admin_login" value="admin" placeholder="Логин администратора">
                </div>
                <div class="form-group">
                    <label for="admin_password"><i class="fas fa-key"></i> Пароль администратора *</label>
                    <input type="password" id="admin_password" name="admin_password" placeholder="Придумайте надежный пароль" required>
                </div>
                <div class="form-group">
                    <label for="admin_name"><i class="fas fa-id-card"></i> Имя администратора</label>
                    <input type="text" id="admin_name" name="admin_name" value="Администратор" placeholder="Имя администратора">
                </div>
                
                <div class="buttons">
                    <a href="?step=1" class="btn btn-prev"><i class="fas fa-arrow-left"></i> Назад</a>
                    <button type="submit" class="btn btn-next">Далее <i class="fas fa-arrow-right"></i></button>
                </div>
            </form>
            
            <?php elseif ($step == 3): ?>
            <div class="info-box">
                <h3><i class="fas fa-database"></i> Проверка настроек</h3>
                <p>Проверьте введенные данные перед установкой. После нажатия кнопки "Установить" будут созданы все необходимые файлы и папки.</p>
            </div>
            
            <?php 
            $telegram_bot_token = $_GET['telegram_bot_token'] ?? '';
            $telegram_chat_id = $_GET['telegram_chat_id'] ?? '';
            $admin_login = $_GET['admin_login'] ?? 'admin';
            $admin_name = $_GET['admin_name'] ?? 'Администратор';
            ?>
            
            <div style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                <h4 style="color: #1e3a5f; margin-bottom: 10px;">Новые функции версии 3.1:</h4>
                <ul style="padding-left: 20px;">
                    <li>Редактирование Telegram сообщений вместо новых отправок</li>
                    <li>Расширенное управление пользователями</li>
                    <li>Просмотр истории входов пользователей</li>
                    <li>Отслеживание онлайн-статуса</li>
                    <li>Управление правами доступа в реальном времени</li>
                </ul>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="telegram_bot_token" value="<?php echo htmlspecialchars($telegram_bot_token); ?>">
                <input type="hidden" name="telegram_chat_id" value="<?php echo htmlspecialchars($telegram_chat_id); ?>">
                <input type="hidden" name="admin_login" value="<?php echo htmlspecialchars($admin_login); ?>">
                <input type="hidden" name="admin_password" value="<?php echo htmlspecialchars($_GET['admin_password'] ?? ''); ?>">
                <input type="hidden" name="admin_name" value="<?php echo htmlspecialchars($admin_name); ?>">
                
                <div class="buttons">
                    <a href="?step=2&telegram_bot_token=<?php echo urlencode($telegram_bot_token); ?>&telegram_chat_id=<?php echo urlencode($telegram_chat_id); ?>&admin_login=<?php echo urlencode($admin_login); ?>&admin_name=<?php echo urlencode($admin_name); ?>" class="btn btn-prev"><i class="fas fa-arrow-left"></i> Назад</a>
                    <button type="submit" class="btn btn-install"><i class="fas fa-download"></i> Установить</button>
                </div>
            </form>
            
            <?php elseif ($step == 4): ?>
            <div class="info-box">
                <h3><i class="fas fa-check-circle" style="color: #28a745;"></i> Установка завершена!</h3>
                <p>Система успешно установлена. Теперь вы можете использовать все функции.</p>
            </div>
            
            <div style="margin-bottom: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                <h4 style="color: #1e3a5f; margin-bottom: 15px;">Ссылки для доступа:</h4>
                <ul style="list-style: none; padding: 0;">
                    <li style="margin-bottom: 10px;">
                        <i class="fas fa-home" style="color: #1e3a5f;"></i> 
                        <strong>Главная страница:</strong> 
                        <a href="index.html" target="_blank" style="color: #1e3a5f; text-decoration: none; border-bottom: 1px dashed #1e3a5f;">index.html</a>
                    </li>
                    <li style="margin-bottom: 10px;">
                        <i class="fas fa-lock" style="color: #d4af37;"></i> 
                        <strong>Вход в админ-панель:</strong> 
                        <a href="admin_login.php" target="_blank" style="color: #1e3a5f; text-decoration: none; border-bottom: 1px dashed #1e3a5f;">admin_login.php</a>
                    </li>
                    <li style="margin-bottom: 10px;">
                        <i class="fas fa-users-cog" style="color: #17a2b8;"></i> 
                        <strong>Управление пользователями:</strong> 
                        <a href="reg.php" target="_blank" style="color: #1e3a5f; text-decoration: none; border-bottom: 1px dashed #1e3a5f;">reg.php</a> (только для админов)
                    </li>
                    <li style="margin-bottom: 10px;">
                        <i class="fas fa-edit" style="color: #6f42c1;"></i> 
                        <strong>Редактор шаблонов:</strong> 
                        <a href="moder_panel.php" target="_blank" style="color: #1e3a5f; text-decoration: none; border-bottom: 1px dashed #1e3a5f;">moder_panel.php</a>
                    </li>
                </ul>
            </div>
            
            <div class="info-box">
                <h3><i class="fas fa-exclamation-triangle" style="color: #ffc107;"></i> Важная информация:</h3>
                <p>• Удалите файл <code>install.php</code> после установки в целях безопасности<br>
                • Данные для входа: логин "<strong><?php echo htmlspecialchars($admin_login ?? 'admin'); ?></strong>" и указанный вами пароль<br>
                • Проверьте права доступа к папкам <code>load/</code>, <code>logins/</code>, <code>logs/</code></p>
            </div>
            
            <a href="admin_login.php" class="btn btn-complete"><i class="fas fa-sign-in-alt"></i> Перейти к входу в админ-панель</a>
            
            <?php endif; ?>
        </div>
    </div>
</body>
</html>