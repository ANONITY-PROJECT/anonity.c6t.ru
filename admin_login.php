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