<?php
require_once 'db.php';

$registry = get_data('registry.json');

// Нормализация ключей/значений
$rows = [];
foreach ($registry as $obj) {
    $c = [];
    foreach ($obj as $k => $v) $c[trim($k)] = is_string($v) ? trim($v) : $v;
    $rows[] = $c;
}

// Фильтры страницы
$f_branch = trim($_GET['branch'] ?? '');
$f_act    = trim($_GET['act'] ?? '');
$f_month  = trim($_GET['month'] ?? '');

$filtered = array_filter($rows, function($r) use ($f_branch, $f_act, $f_month) {
    if ($f_branch && $r['branch'] !== $f_branch) return false;
    if ($f_act && $r['act_number'] !== $f_act) return false;
    if ($f_month && $r['month'] !== $f_month) return false;
    return true;
});

// Сортировка: по номеру акта, затем по ID
usort($filtered, function($a, $b) {
    return [$a['act_number'], $a['id']] <=> [$b['act_number'], $b['id']];
});

$branches = array_values(array_unique(array_filter(array_column($rows, 'branch'))));
$acts     = array_values(array_unique(array_filter(array_column($rows, 'act_number'))));
$months   = array_values(array_unique(array_filter(array_column($rows, 'month'))));
sort($branches); sort($acts); sort($months);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Формирование актов и счетов — ТИС</title>
<style>
:root { --bg:#f4f7f6; --card:#fff; --primary:#2c3e50; --accent:#3498db; --success:#2ecc71; --warning:#f39c12; --text:#333; --muted:#7f8c8d; }
* { box-sizing:border-box; }
body { font-family:'Segoe UI',sans-serif; background:var(--bg); color:var(--text); margin:0; padding:20px; }
.container { max-width:1400px; margin:0 auto; }
header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; padding-bottom:15px; border-bottom:2px solid #e0e0e0; }
header h1 { margin:0; color:var(--primary); font-size:24px; }
.back-link { color:var(--accent); text-decoration:none; font-size:14px; }
.filters { background:var(--card); padding:15px; border-radius:10px; margin-bottom:15px; display:flex; gap:10px; flex-wrap:wrap; align-items:center; box-shadow:0 2px 4px rgba(0,0,0,0.05); }
.filters select { padding:8px 12px; border:1px solid #ddd; border-radius:6px; font-size:14px; }
.btn { padding:8px 16px; border:none; border-radius:6px; cursor:pointer; font-size:14px; text-decoration:none; display:inline-block; }
.btn-primary { background:var(--accent); color:white; }
.btn-warning { background:var(--warning); color:white; }
.btn-grey { background:#eee; color:#333; }
table { width:100%; border-collapse:collapse; background:var(--card); border-radius:10px; overflow:hidden; box-shadow:0 2px 4px rgba(0,0,0,0.05); font-size:13px; }
th { background:var(--primary); color:white; padding:10px 8px; text-align:left; font-size:12px; white-space:nowrap; }
td { padding:8px; border-bottom:1px solid #eee; vertical-align:top; }
tr:hover { background:#f8f9fa; }
.obj-id { font-weight:bold; color:var(--accent); white-space:nowrap; }
.branch-badge { display:inline-block; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:bold; color:white; }
.branch-БПО { background:#3498db; } .branch-ЮПО { background:#9b59b6; } .branch-ЦПО { background:#e67e22; } .branch-УПО { background:#1abc9c; } .branch-ДПО { background:#e74c3c; }
.cost { text-align:right; font-family:monospace; white-space:nowrap; }
.checkbox-col { width:40px; text-align:center; }
.footer-bar { position:sticky; bottom:0; background:var(--card); border-top:2px solid #e0e0e0; padding:12px 15px; border-radius:10px; margin-top:15px; display:flex; gap:15px; align-items:center; box-shadow:0 -2px 8px rgba(0,0,0,0.08); }
.footer-bar .summary { font-size:14px; color:var(--primary); }
.footer-bar .summary b { color:var(--success); }
.hint { font-size:12px; color:var(--muted); margin-left:auto; }
</style>
</head>
<body>
<div class="container">
<header>
<h1>📝 Формирование актов и счетов</h1>
<a href="registry.php" class="back-link">← В реестр</a>
</header>

<!-- Фильтры (обновляют эту страницу) -->
<form method="get" class="filters">
    <select name="branch">
        <option value="">Все филиалы</option>
        <?php foreach ($branches as $b): ?><option value="<?= htmlspecialchars($b) ?>" <?= $f_branch === $b ? 'selected' : '' ?>><?= htmlspecialchars($b) ?></option><?php endforeach; ?>
    </select>
    <select name="act">
        <option value="">Все акты</option>
        <?php foreach ($acts as $a): ?><option value="<?= htmlspecialchars($a) ?>" <?= $f_act === $a ? 'selected' : '' ?>>Акт №<?= htmlspecialchars($a) ?></option><?php endforeach; ?>
    </select>
    <select name="month">
        <option value="">Все месяцы</option>
        <?php foreach ($months as $m): ?><option value="<?= htmlspecialchars($m) ?>" <?= $f_month === $m ? 'selected' : '' ?>><?= htmlspecialchars($m) ?></option><?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Применить</button>
    <a href="generate_act.php" class="btn btn-grey">Сбросить</a>
</form>

<!-- Выбор объектов и отправка в generate_doc.php -->
<form method="get" action="generate_doc.php" id="docForm">
<table>
<thead>
<tr>
    <th class="checkbox-col"><input type="checkbox" id="selectAll" title="Выбрать все"></th>
    <th>№ ТИС</th>
    <th>Месяц</th>
    <th>Филиал</th>
    <th>Объект / Заказчик</th>
    <th>Договор</th>
    <th>Акт</th>
    <th>Сумма</th>
</tr>
</thead>
<tbody>
<?php if (empty($filtered)): ?>
<tr><td colspan="8" style="text-align:center; padding:30px; color:var(--muted);">Нет объектов под выбранные фильтры.</td></tr>
<?php else: ?>
    <?php foreach ($filtered as $r): ?>
    <tr>
        <td class="checkbox-col">
            <input type="checkbox" name="ids[]" value="<?= htmlspecialchars($r['id']) ?>" class="row-checkbox" data-cost="<?= htmlspecialchars($r['final_cost'] ?? '0') ?>">
        </td>
        <td class="obj-id"><?= htmlspecialchars($r['id']) ?></td>
        <td><?= htmlspecialchars($r['month']) ?></td>
        <td><span class="branch-badge branch-<?= htmlspecialchars($r['branch']) ?>"><?= htmlspecialchars($r['branch']) ?></span></td>
        <td>
            <div style="font-weight:500;"><?= htmlspecialchars(mb_substr($r['description'], 0, 120)) ?>...</div>
            <div style="font-size:11px; color:var(--muted);"><?= htmlspecialchars($r['counterparty_name']) ?></div>
        </td>
        <td style="font-size:12px;"><?= htmlspecialchars($r['contract_number']) ?></td>
        <td>
            <?php if ($r['act_number']): ?>
                №<?= htmlspecialchars($r['act_number']) ?><br><span style="font-size:11px; color:var(--muted);"><?= htmlspecialchars($r['act_date']) ?></span>
            <?php else: ?><span style="color:#ccc;">—</span><?php endif; ?>
        </td>
        <td class="cost"><?= number_format((float)($r['final_cost'] ?? 0), 2, '.', ' ') ?> ₽</td>
    </tr>
    <?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>

<!-- Нижняя панель: итог выбора и кнопки генерации -->
<div class="footer-bar">
    <span class="summary">Выбрано: <b id="selCount">0</b> | Сумма: <b id="selSum">0.00 ₽</b></span>
    <!-- Кнопки сами передают type в generate_doc.php -->
    <button type="submit" name="type" value="act" class="btn btn-primary">📄 Сформировать АКТ в Excel (A4)</button>
    <button type="submit" name="type" value="invoice" class="btn btn-warning">💰 Сформировать СЧЕТ в Excel</button>
    <span class="hint">Файл скачается в формате Excel — можно править перед печатью. Период, номер акта и подписанты подставятся автоматически.</span>
</div>
</form>
</div>

<script>
const selCount = document.getElementById('selCount');
const selSum = document.getElementById('selSum');

function updateSummary() {
    const boxes = Array.from(document.querySelectorAll('.row-checkbox:checked'));
    const sum = boxes.reduce((s, b) => s + parseFloat(b.dataset.cost || 0), 0);
    selCount.textContent = boxes.length;
    selSum.textContent = sum.toLocaleString('ru-RU', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ₽';
}

document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = this.checked);
    updateSummary();
});

document.querySelectorAll('.row-checkbox').forEach(cb => cb.addEventListener('change', updateSummary));

// Защита от пустой отправки
document.getElementById('docForm').addEventListener('submit', function(e) {
    if (document.querySelectorAll('.row-checkbox:checked').length === 0) {
        e.preventDefault();
        alert('⚠️ Отметьте хотя бы один объект для формирования документа.');
    }
});
</script>
</body>
</html>