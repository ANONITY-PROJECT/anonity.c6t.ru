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