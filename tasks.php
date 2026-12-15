<?php
// tasks.php - Планировщик задач
require_once 'db.php';

$tasks = get_data('tasks.json') ?: [];
$employees = get_data('employees.json') ?: [];
$registry = get_data('registry.json') ?: [];

// Индексируем сотрудников для быстрого вывода имени по ID
$emp_map = [];
foreach ($employees as $e) {
    $emp_map[$e['id']] = $e['fio'];
}

// Добавление задачи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $new_task = [
        'id' => time(),
        'title' => trim($_POST['title'] ?? ''),
        'employee_id' => $_POST['employee_id'] ?? '',
        'object_info' => trim($_POST['object_info'] ?? ''),
        'deadline' => $_POST['deadline'] ?? '',
        'status' => 'new'
    ];
    
    if ($new_task['title'] !== '') {
        $tasks[] = $new_task;
        file_put_contents(__DIR__ . '/tasks.json', json_encode($tasks, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
    header('Location: tasks.php');
    exit;
}

// Смена статуса
if (isset($_GET['status']) && isset($_GET['id'])) {
    foreach ($tasks as &$t) {
        if ($t['id'] == $_GET['id']) {
            $t['status'] = $_GET['status'];
            break;
        }
    }
    file_put_contents(__DIR__ . '/tasks.json', json_encode($tasks, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    header('Location: tasks.php');
    exit;
}

// Удаление задачи
if (isset($_GET['delete'])) {
    $del_id = $_GET['delete'];
    $tasks = array_values(array_filter($tasks, fn($t) => $t['id'] != $del_id));
    file_put_contents(__DIR__ . '/tasks.json', json_encode($tasks, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    header('Location: tasks.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Планировщик задач — Панель управления ТИС</title>
    <style>
        :root {
            --bg: #f4f7f6;
            --card-bg: #ffffff;
            --primary: #2c3e50;
            --accent: #3498db;
            --success: #2ecc71;
            --warning: #f39c12;
            --danger: #e74c3c;
            --text: #333333;
            --text-light: #7f8c8d;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .container { width: 100%; max-width: 1100px; }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
        }
        header h1 { margin: 0; color: var(--primary); font-size: 24px; }
        .btn-back {
            text-decoration: none;
            background: var(--primary);
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 14px;
        }
        .card {
            background: var(--card-bg);
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr auto;
            gap: 15px;
            align-items: end;
        }
        @media (max-width: 800px) { .form-grid { grid-template-columns: 1fr; } }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { font-size: 13px; color: var(--text-light); margin-bottom: 5px; }
        .form-group input, .form-group select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            background: white;
        }
        .btn-submit {
            background: var(--accent);
            color: white;
            border: none;
            padding: 11px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
        }
        .task-list { display: flex; flex-direction: column; gap: 15px; }
        .task-item {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 5px solid var(--accent);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .task-item.done { border-left-color: var(--success); opacity: 0.75; }
        .task-item.in_progress { border-left-color: var(--warning); }
        .task-title { font-size: 17px; font-weight: bold; color: var(--primary); margin-bottom: 6px; }
        .task-item.done .task-title { text-decoration: line-through; }
        .task-meta { font-size: 13px; color: var(--text-light); display: flex; gap: 15px; flex-wrap: wrap; }
        .status-actions { display: flex; gap: 8px; align-items: center; }
        .badge-btn {
            text-decoration: none;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 12px;
            border: 1px solid #ddd;
            color: var(--text);
        }
        .badge-btn:hover { background: #f0f0f0; }
        .badge-btn.done { border-color: var(--success); color: var(--success); }
        .badge-btn.del { border-color: transparent; color: var(--danger); }
    </style>
</head>
<body>

<div class="container">
    <header>
        <h1>📅 Планировщик задач</h1>
        <a href="index.php" class="btn-back">← На главную</a>
    </header>

    <!-- Форма постановки задачи -->
    <div class="card">
        <h3 style="margin-top: 0; color: var(--primary);">Новая задача</h3>
        <form method="POST" class="form-grid">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>Суть задачи *</label>
                <input type="text" name="title" placeholder="Например: Подготовить акт КС-2" required>
            </div>
            <div class="form-group">
                <label>Ответственный</label>
                <select name="employee_id">
                    <option value="">— Не назначен —</option>
                    <?php foreach ($employees as $emp): ?>
                        <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['fio']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Объект (из реестра)</label>
                <input type="text" name="object_info" list="objects_list" placeholder="Адрес или № договора">
                <datalist id="objects_list">
                    <?php foreach ($registry as $obj): ?>
                        <option value="<?= htmlspecialchars($obj['address'] ?? $obj['contract_num'] ?? '') ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="form-group">
                <label>Срок (дедлайн)</label>
                <input type="date" name="deadline">
            </div>
            <button type="submit" class="btn-submit">Поставить</button>
        </form>
    </div>

    <!-- Список задач -->
    <div class="task-list">
        <?php if (empty($tasks)): ?>
            <div class="card" style="text-align: center; color: var(--text-light);">Задач пока нет</div>
        <?php else: ?>
            <?php foreach ($tasks as $task): ?>
                <?php 
                    $status = $task['status'] ?? 'new';
                    $emp_name = $emp_map[$task['employee_id']] ?? 'Не назначен';
                ?>
                <div class="task-item <?= htmlspecialchars($status) ?>">
                    <div>
                        <div class="task-title"><?= htmlspecialchars($task['title']) ?></div>
                        <div class="task-meta">
                            <span>👤 <strong><?= htmlspecialchars($emp_name) ?></strong></span>
                            <?php if (!empty($task['object_info'])): ?>
                                <span>📍 <?= htmlspecialchars($task['object_info']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($task['deadline'])): ?>
                                <span>⏰ До <?= date('d.m.Y', strtotime($task['deadline'])) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="status-actions">
                        <?php if ($status !== 'in_progress'): ?>
                            <a href="?id=<?= $task['id'] ?>&status=in_progress" class="badge-btn">В работу</a>
                        <?php endif; ?>
                        <?php if ($status !== 'done'): ?>
                            <a href="?id=<?= $task['id'] ?>&status=done" class="badge-btn done">✓ Выполнено</a>
                        <?php else: ?>
                            <a href="?id=<?= $task['id'] ?>&status=new" class="badge-btn">Вернуть</a>
                        <?php endif; ?>
                        <a href="?delete=<?= $task['id'] ?>" class="badge-btn del" onclick="return confirm('Удалить задачу?')">✕</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
