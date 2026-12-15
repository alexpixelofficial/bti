<?php
// employees.php - Справочник сотрудников
require_once 'db.php';

$employees = get_data('employees.json') ?: [];

// Обработка добавления сотрудника
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $new_emp = [
        'id' => time(), // Простой уникальный ID
        'fio' => trim($_POST['fio'] ?? ''),
        'position' => trim($_POST['position'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'email' => trim($_POST['email'] ?? '')
    ];
    
    if ($new_emp['fio'] !== '') {
        $employees[] = $new_emp;
        // Если в db.php есть функция save_data('employees.json', $employees), используйте её
        file_put_contents(__DIR__ . '/employees.json', json_encode($employees, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
    header('Location: employees.php');
    exit;
}

// Обработка удаления
if (isset($_GET['delete'])) {
    $del_id = $_GET['delete'];
    $employees = array_values(array_filter($employees, fn($e) => $e['id'] != $del_id));
    file_put_contents(__DIR__ . '/employees.json', json_encode($employees, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    header('Location: employees.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сотрудники — Панель управления ТИС</title>
    <style>
        :root {
            --bg: #f4f7f6;
            --card-bg: #ffffff;
            --primary: #2c3e50;
            --accent: #3498db;
            --success: #2ecc71;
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { font-size: 13px; color: var(--text-light); margin-bottom: 5px; }
        .form-group input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        .btn-submit {
            background: var(--success);
            color: white;
            border: none;
            padding: 11px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
        }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background-color: #f8f9fa; color: var(--primary); font-size: 13px; text-transform: uppercase; }
        .btn-delete { color: var(--danger); text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>

<div class="container">
    <header>
        <h1>👥 Сотрудники компании</h1>
        <a href="index.php" class="btn-back">← На главную</a>
    </header>

    <!-- Форма добавления -->
    <div class="card">
        <h3 style="margin-top: 0; color: var(--primary);">Добавить сотрудника</h3>
        <form method="POST" class="form-grid">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>ФИО *</label>
                <input type="text" name="fio" placeholder="Иванов Иван Иванович" required>
            </div>
            <div class="form-group">
                <label>Должность</label>
                <input type="text" name="position" placeholder="Главный инженер">
            </div>
            <div class="form-group">
                <label>Телефон</label>
                <input type="text" name="phone" placeholder="+7 (999) 000-00-00">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="ivanov@tis.ru">
            </div>
            <button type="submit" class="btn-submit">+ Добавить</button>
        </form>
    </div>

    <!-- Список сотрудников -->
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>ФИО</th>
                    <th>Должность</th>
                    <th>Телефон</th>
                    <th>Email</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($employees)): ?>
                    <tr><td colspan="5" style="text-align: center; color: var(--text-light);">Сотрудников пока нет</td></tr>
                <?php else: ?>
                    <?php foreach ($employees as $emp): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($emp['fio']) ?></strong></td>
                            <td><?= htmlspecialchars($emp['position']) ?></td>
                            <td><?= htmlspecialchars($emp['phone']) ?></td>
                            <td><?= htmlspecialchars($emp['email']) ?></td>
                            <td>
                                <a href="?delete=<?= $emp['id'] ?>" class="btn-delete" onclick="return confirm('Удалить сотрудника?')">Удалить</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
