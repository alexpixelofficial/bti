<?php
// index.php - Главная панель управления
require_once 'db.php';

// Загружаем данные для статистики
$registry = get_data('registry.json');
$counterparties = get_data('counterparties.json');
$company = get_data('company.json');
$employees = get_data('employees.json'); // <-- Новое
$tasks = get_data('tasks.json');         // <-- Новое

// Считаем активные задачи (например, где статус не 'done')
$active_tasks = count(array_filter($tasks, fn($t) => ($t['status'] ?? '') !== 'done'));


// Считаем общую статистику
$total_objects = count($registry);
$total_sum = 0;
foreach ($registry as $obj) {
    $total_sum += floatval(str_replace(',', '.', str_replace(' ', '', $obj['final_cost'] ?? 0)));
}


?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель управления ТИС</title>
    <style>
        :root {
            --bg: #f4f7f6;
            --card-bg: #ffffff;
            --primary: #2c3e50;
            --accent: #3498db;
            --success: #2ecc71;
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
        .container {
            width: 100%;
            max-width: 1100px;
        }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
        }
        header h1 { margin: 0; color: var(--primary); font-size: 24px; }
        header .company-badge {
            background: var(--primary);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        
        /* Карточки статистики */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border-left: 5px solid var(--accent);
        }
        .stat-card h3 { margin: 0 0 10px 0; color: var(--text-light); font-size: 14px; text-transform: uppercase; }
        .stat-card .value { font-size: 28px; font-weight: bold; color: var(--primary); }
        .stat-card.success { border-left-color: var(--success); }

        /* Меню действий */
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        .action-card {
            background: var(--card-bg);
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            text-decoration: none;
            color: var(--text);
            transition: transform 0.2s, box-shadow 0.2s;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0,0,0,0.1);
        }
        .action-card .icon { font-size: 32px; margin-bottom: 15px; }
        .action-card h2 { margin: 0 0 10px 0; font-size: 20px; color: var(--primary); }
        .action-card p { margin: 0; color: var(--text-light); font-size: 14px; }
        
        .badge {
            display: inline-block;
            background: #e0e0e0;
            color: #555;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 12px;
            margin-top: 10px;
        }
    </style>
</head>
<body>

<div class="container">
    <header>
        <h1>📊 Панель учета и документооборота</h1>
        <div class="company-badge"><?= htmlspecialchars($company['name_short'] ?? 'Настройки не заданы') ?></div>
    </header>

    <!-- Блок статистики -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Всего объектов в реестре</h3>
            <div class="value"><?= $total_objects ?></div>
        </div>
        <div class="stat-card success">
            <h3>Общая сумма договоров</h3>
            <div class="value"><?= number_format($total_sum, 2, '.', ' ') ?> ₽</div>
        </div>
        <div class="stat-card">
            <h3>Справочник контрагентов</h3>
            <div class="value"><?= count($counterparties) ?></div>
        </div>
    </div>

    <!-- Блок навигации -->
    <h2 style="color: var(--primary); margin-bottom: 20px;">Основные разделы</h2>
    <div class="actions-grid">
        <a href="registry.php" class="action-card">
            <div class="icon">📋</div>
            <h2>Реестр объектов</h2>
            <p>Управление договорами, адресами, кадастровыми номерами и статусами (аналог таблицы 213).</p>
            <span class="badge"><?= $total_objects ?> записей</span>
        </a>

        <a href="counterparties.php" class="action-card">
            <div class="icon">🏢</div>
            <h2>Контрагенты</h2>
            <p>Справочник заказчиков (ПАО, ИП, ООО). Реквизиты для автоматической подстановки в акты.</p>
            <span class="badge"><?= count($counterparties) ?> организаций</span>
        </a>

        <a href="generate_act.php" class="action-card">
            <div class="icon">📝</div>
            <h2>Формирование актов</h2>
            <p>Генератор Актов, Счетов и Смет. Выбор объекта из реестра и выгрузка готовых документов.</p>
            <span class="badge">Автоматизация</span>
        </a>

        <a href="settings.php" class="action-card">
            <div class="icon">⚙️</div>
            <h2>Настройки компании</h2>
            <p>Реквизиты ООО «Техинвестсервис`, подписанты, банки. Меняется редко, но должно быть под рукой.</p>
            <span class="badge">ООО «Техинвестсервис»</span>
        </a>
        <a href="employees.php" class="action-card">
            <div class="icon">👥</div>
            <h2>Сотрудники</h2>
            <p>Список специалистов, должности, контакты и распределение ролей в компании.</p>
            <span class="badge"><?= count($employees) ?> чел.</span>
        </a>

        <a href="tasks.php" class="action-card">
            <div class="icon">📅</div>
            <h2>Планировщик задач</h2>
            <p>Постановка задач, контроль сроков выполнения и назначение ответственных по объектам.</p>
            <span class="badge"><?= $active_tasks ?> активных</span>
        </a>

    </div>
</div>

</body>
</html>