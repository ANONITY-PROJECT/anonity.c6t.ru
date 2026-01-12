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