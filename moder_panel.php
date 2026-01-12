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