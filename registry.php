<?php
require_once 'db.php';
session_start();
$message = '';
$registry = get_data('registry.json');
$counterparties = get_data('counterparties.json');

// Обработка ТОЛЬКО сохранения объекта (удаление убрано)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_object') {
        $id = trim($_POST['id'] ?? '');
        $obj = [
            'id' => $id,
            'month' => $_POST['month'] ?? '',
            'status' => $_POST['status'] ?? '',
            'seq_number' => $_POST['seq_number'] ?? '',
            'object_name' => $_POST['object_name'] ?? '',
            'description' => $_POST['description'] ?? '',
            'branch' => $_POST['branch'] ?? '',
            'parameters' => $_POST['parameters'] ?? '',
            'contract_number' => $_POST['contract_number'] ?? '',
            'contract_date' => $_POST['contract_date'] ?? '',
            'address' => $_POST['address'] ?? '',
            'cadastral_number' => $_POST['cadastral_number'] ?? '',
            'coordinating_org' => $_POST['coordinating_org'] ?? '',
            'surveyor' => $_POST['surveyor'] ?? '',
            'execution_status' => $_POST['execution_status'] ?? '',
            'area' => $_POST['area'] ?? '',
            'estimate_cost' => $_POST['estimate_cost'] ?? '',
            'final_cost' => $_POST['final_cost'] ?? '',
            'act_number' => $_POST['act_number'] ?? '',
            'act_date' => $_POST['act_date'] ?? '',
            'estimate_name' => $_POST['estimate_name'] ?? '',
            'counterparty_name' => $_POST['counterparty_name'] ?? '',
            'contract_full' => $_POST['contract_full'] ?? '',
            'work_period_from' => $_POST['work_period_from'] ?? '',
            'work_period_to' => $_POST['work_period_to'] ?? '',
            'estimate_type' => $_POST['estimate_type'] ?? '',
            'area_ha' => $_POST['area_ha'] ?? '',
            'agreement_cost' => $_POST['agreement_cost'] ?? '21451',
            'pto_approver' => $_POST['pto_approver'] ?? '',
            'client_approver' => $_POST['client_approver'] ?? '',
        ];
        
        $found = false;
        foreach ($registry as $i => $r) {
            $rId = trim($r['id '] ?? $r['id'] ?? '');
            if ($rId === $id) {
                $registry[$i] = $obj;
                $found = true;
                break;
            }
        }
        if (!$found) $registry[] = $obj;
        
        save_data('registry.json', $registry);
        $message = '✅ Объект сохранен';
    }
}

// Фильтры
$filter_month = $_GET['month'] ?? '';
$filter_branch = $_GET['branch'] ?? '';
$filter_status = $_GET['status'] ?? '';

$filtered = array_filter($registry, function($r) use ($filter_month, $filter_branch, $filter_status) {
    $rMonth = trim($r['month '] ?? $r['month'] ?? '');
    $rBranch = trim($r['branch '] ?? $r['branch'] ?? '');
    $rStatus = trim($r['execution_status '] ?? $r['execution_status'] ?? '');
    
    if ($filter_month && $rMonth !== $filter_month) return false;
    if ($filter_branch && $rBranch !== $filter_branch) return false;
    if ($filter_status && $rStatus !== $filter_status) return false;
    return true;
});

$months = array_unique(array_map(fn($r) => trim($r['month '] ?? $r['month'] ?? ''), $registry));
$branches = array_unique(array_map(fn($r) => trim($r['branch '] ?? $r['branch'] ?? ''), $registry));
$months = array_filter($months);
$branches = array_filter($branches);
sort($months); 
sort($branches);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Реестр объектов — ТИС</title>
<style>
:root { --bg:#f4f7f6; --card:#fff; --primary:#2c3e50; --accent:#3498db; --success:#2ecc71; --danger:#e74c3c; --text:#333; --muted:#7f8c8d; }
* { box-sizing: border-box; }
body { font-family:'Segoe UI',sans-serif; background:var(--bg); color:var(--text); margin:0; padding:20px; }
.container { max-width:1400px; margin:0 auto; }
header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; padding-bottom:15px; border-bottom:2px solid #e0e0e0; }
header h1 { margin:0; color:var(--primary); font-size:24px; }
.back-link { color:var(--accent); text-decoration:none; font-size:14px; }

/* Панель массовых действий */
.bulk-actions { background:#e8f4f8; padding:12px 15px; border-radius:8px; margin-bottom:15px; display:flex; gap:15px; align-items:center; border:1px solid #bce0fd; }
.bulk-actions span { font-weight:500; color:var(--primary); font-size:14px; }
.bulk-actions .btn { padding:6px 12px; font-size:13px; }

.filters { background:var(--card); padding:15px; border-radius:10px; margin-bottom:20px; display:flex; gap:10px; flex-wrap:wrap; align-items:center; box-shadow:0 2px 4px rgba(0,0,0,0.05); }
.filters select, .filters input { padding:8px 12px; border:1px solid #ddd; border-radius:6px; font-size:14px; }
.btn { padding:8px 16px; border:none; border-radius:6px; cursor:pointer; font-size:14px; text-decoration:none; display:inline-block; transition:all 0.2s; }
.btn-primary { background:var(--accent); color:white; }
.btn-success { background:var(--success); color:white; }
.btn-danger { background:var(--danger); color:white; }
.btn-warning { background:#f39c12; color:white; }
.btn-sm { padding:4px 10px; font-size:12px; }
.message { background:#d4edda; color:#155724; padding:12px; border-radius:6px; margin-bottom:15px; }
table { width:100%; border-collapse:collapse; background:var(--card); border-radius:10px; overflow:hidden; box-shadow:0 2px 4px rgba(0,0,0,0.05); font-size:13px; }
th { background:var(--primary); color:white; padding:10px 8px; text-align:left; font-weight:500; font-size:12px; white-space:nowrap; }
td { padding:8px; border-bottom:1px solid #eee; vertical-align:top; }
tr:hover { background:#f8f9fa; }
.obj-id { font-weight:bold; color:var(--accent); }
.branch-badge { display:inline-block; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:bold; color:white; }
.branch-БПО { background:#3498db; } .branch-ЮПО { background:#9b59b6; } .branch-ЦПО { background:#e67e22; } .branch-УПО { background:#1abc9c; } .branch-ДПО { background:#e74c3c; }
.status-done { color:var(--success); font-weight:bold; } .status-cancel { color:var(--danger); font-weight:bold; }
.cost { text-align:right; font-family:monospace; white-space:nowrap; }
.checkbox-col { width:40px; text-align:center; }

/* Стили для поиска */
.search-container { background:var(--card); padding:15px; border-radius:10px; margin-bottom:15px; box-shadow:0 2px 4px rgba(0,0,0,0.05); display:flex; align-items:center; gap:10px; }
.search-input { flex:1; padding:10px 15px; border:1px solid #ddd; border-radius:6px; font-size:14px; outline:none; transition:border-color 0.2s; }
.search-input:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(52,152,219,0.1); }
.search-icon { color:var(--muted); font-size:16px; }

.modal-overlay { display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:100; align-items:flex-start; justify-content:center; padding:30px 20px; overflow-y:auto; }
.modal-overlay.active { display:flex; }
.modal { background:white; border-radius:10px; padding:25px; width:100%; max-width:900px; box-shadow:0 10px 30px rgba(0,0,0,0.2); }
.modal h2 { margin-top:0; color:var(--primary); }
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:15px; }
.form-group { display:flex; flex-direction:column; }
.form-group.full { grid-column:1/-1; }
.form-group label { font-size:12px; color:var(--muted); margin-bottom:4px; font-weight:500; }
.form-group input, .form-group select, .form-group textarea { padding:8px 10px; border:1px solid #ddd; border-radius:6px; font-size:14px; font-family:inherit; }
.form-group textarea { resize:vertical; min-height:60px; }
.modal-actions { display:flex; gap:10px; justify-content:flex-end; margin-top:20px; padding-top:15px; border-top:1px solid #eee; }
.calc-result { background:#e8f5e9; border:2px solid #4caf50; border-radius:8px; padding:15px; margin-top:15px; text-align:center; }
.calc-result .amount { font-size:24px; font-weight:bold; color:#2e7d32; font-family:monospace; }
.calc-result .label { font-size:12px; color:#558b2f; margin-bottom:5px; }
</style>
</head>
<body>
<div class="container">
<header>
<h1>📋 Реестр объектов</h1>
<a href="index.php" class="back-link">← На главную</a>
</header>

<?php if ($message): ?>
<div class="message"><?= $message ?></div>
<?php endif; ?>

<!-- Блок массовых действий (отдельная форма для чекбоксов) -->
<form id="bulkForm" method="get" action="generate_doc.php">
<div class="bulk-actions">
    <span>Массовые действия:</span>
    <input type="hidden" name="type" id="bulkType" value="act">
    <button type="submit" onclick="document.getElementById('bulkType').value='act'" class="btn btn-primary">📄 Сформировать общий АКТ</button>
    <button type="submit" onclick="document.getElementById('bulkType').value='invoice'" class="btn btn-warning">💰 Сформировать общий СЧЕТ</button>
    <span style="margin-left:auto; font-size:12px; color:var(--muted);">Выберите объекты в таблице ниже ☝️</span>
</div>

<div class="filters">
    <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center; flex:1;">
        <select name="month" form="filterForm"><option value="">Все месяцы</option><?php foreach ($months as $m): ?><option value="<?= htmlspecialchars($m) ?>" <?= $filter_month === $m ? 'selected' : '' ?>><?= htmlspecialchars($m) ?></option><?php endforeach; ?></select>
        <select name="branch" form="filterForm"><option value="">Все филиалы</option><?php foreach ($branches as $b): ?><option value="<?= htmlspecialchars($b) ?>" <?= $filter_branch === $b ? 'selected' : '' ?>><?= htmlspecialchars($b) ?></option><?php endforeach; ?></select>
        <select name="status" form="filterForm"><option value="">Все статусы</option><option value="вып" <?= $filter_status === 'вып' ? 'selected' : '' ?>>Выполнено</option><option value="отмена" <?= $filter_status === 'отмена' ? 'selected' : '' ?>>Отмена</option></select>
        <button type="submit" form="filterForm" class="btn btn-primary">Применить</button>
        <a href="registry.php" class="btn" style="background:#eee; color:#333;">Сбросить</a>
    </div>
    <button type="button" class="btn btn-success" onclick="openModal()">+ Добавить объект</button>
</div>

<!-- ПОИСКОВАЯ СТРОКА -->
<div class="search-container">
    <span class="search-icon">🔍</span>
    <input type="text" id="globalSearch" class="search-input" placeholder="Поиск по ID, названию объекта, заказчику или договору...">
</div>

<table id="registryTable">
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
    <th>Статус</th>
    <th>Действия</th>
</tr>
</thead>
<tbody>
<?php if (empty($filtered)): ?>
<tr><td colspan="10" style="text-align:center; padding:30px; color:var(--muted);">Нет объектов. Добавьте первый!</td></tr>
<?php else: ?>
    <?php foreach ($filtered as $obj):
        // Нормализация данных для отображения
        $objId = trim($obj['id '] ?? $obj['id'] ?? '');
        $objMonth = trim($obj['month '] ?? $obj['month'] ?? '');
        $objBranch = trim($obj['branch '] ?? $obj['branch'] ?? '');
        $objDesc = trim($obj['description '] ?? $obj['description'] ?? '');
        $objCounterparty = trim($obj['counterparty_name '] ?? $obj['counterparty_name'] ?? '');
        $objContract = trim($obj['contract_number '] ?? $obj['contract_number'] ?? '');
        $objContractDate = trim($obj['contract_date '] ?? $obj['contract_date'] ?? '');
        $objActNum = trim($obj['act_number '] ?? $obj['act_number'] ?? '');
        $objActDate = trim($obj['act_date '] ?? $obj['act_date'] ?? '');
        $objCost = trim($obj['final_cost '] ?? $obj['final_cost'] ?? '0');
        $objStatus = trim($obj['execution_status '] ?? $obj['execution_status'] ?? '');
        $objEstType = trim($obj['estimate_type '] ?? $obj['estimate_type'] ?? '');
        $objAreaHa = trim($obj['area_ha '] ?? $obj['area_ha'] ?? '');
    ?>
    <tr class="data-row">
        <td class="checkbox-col">
            <input type="checkbox" name="ids[]" value="<?= htmlspecialchars($objId) ?>" class="row-checkbox">
        </td>
        <td class="obj-id"><?= htmlspecialchars($objId) ?></td>
        <td><?= htmlspecialchars($objMonth) ?></td>
        <td><span class="branch-badge branch-<?= htmlspecialchars($objBranch) ?>"><?= htmlspecialchars($objBranch) ?></span></td>
        <td>
            <!-- ПОЛНОЕ НАЗВАНИЕ ОБЪЕКТА БЕЗ ОБРЕЗКИ -->
            <div style="font-weight:500; line-height:1.4;"><?= htmlspecialchars($objDesc) ?></div>
            <div style="font-size:11px; color:var(--muted); margin-top:4px;"><?= htmlspecialchars($objCounterparty) ?></div>
        </td>
        <td style="font-size:12px;">
            <?= htmlspecialchars($objContract) ?><br>
            <span style="color:var(--muted);"><?= htmlspecialchars($objContractDate) ?></span>
        </td>
        <td>
            <?php if($objActNum): ?>
                №<?= htmlspecialchars($objActNum) ?><br>
                <span style="font-size:11px; color:var(--muted);"><?= htmlspecialchars($objActDate) ?></span>
            <?php else: ?>
                <span style="color:#ccc;">—</span>
            <?php endif; ?>
        </td>
        <td class="cost"><?= number_format((float)$objCost, 2, '.', ' ') ?> ₽</td>
        <td>
            <?php if($objStatus==='вып'): ?>
                <span class="status-done">✓ вып</span>
            <?php elseif($objStatus==='отмена'): ?>
                <span class="status-cancel">✕ отмена</span>
            <?php else: ?>
                <span style="color:var(--muted);">—</span>
            <?php endif; ?>
        </td>
        <td style="white-space:nowrap;">
            <!-- Кнопка Акт теперь ведет на generate_doc.php с этим ID -->
            <a href="generate_doc.php?ids[]=<?= urlencode($objId) ?>&type=act" class="btn btn-sm btn-primary" target="_blank">Акт</a>
            
            <?php if(!empty($objEstType) && !empty($objAreaHa)): ?>
            <a href="export_estimate.php?id=<?= urlencode($objId) ?>" class="btn btn-sm" style="background:#8e44ad; color:white;" target="_blank">📊 Смета</a>
            <?php endif; ?>
            
            <button type="button" class="btn btn-sm" style="background:#eee;" onclick='openModal(<?= json_encode([
                "id" => $objId, "month" => $objMonth, "branch" => $objBranch, "description" => $objDesc,
                "counterparty_name" => $objCounterparty, "contract_number" => $objContract, "contract_date" => $objContractDate,
                "act_number" => $objActNum, "act_date" => $objActDate, "final_cost" => $objCost, "execution_status" => $objStatus,
                "estimate_type" => $objEstType, "area_ha" => $objAreaHa,
                "object_name" => trim($obj['object_name '] ?? $obj['object_name'] ?? ''),
                "parameters" => trim($obj['parameters '] ?? $obj['parameters'] ?? ''),
                "address" => trim($obj['address '] ?? $obj['address'] ?? ''),
                "cadastral_number" => trim($obj['cadastral_number '] ?? $obj['cadastral_number'] ?? ''),
                "surveyor" => trim($obj['surveyor '] ?? $obj['surveyor'] ?? ''),
                "area" => trim($obj['area '] ?? $obj['area'] ?? ''),
                "estimate_cost" => trim($obj['estimate_cost '] ?? $obj['estimate_cost'] ?? ''),
                "estimate_name" => trim($obj['estimate_name '] ?? $obj['estimate_name'] ?? ''),
                "contract_full" => trim($obj['contract_full '] ?? $obj['contract_full'] ?? ''),
                "work_period_from" => trim($obj['work_period_from '] ?? $obj['work_period_from'] ?? ''),
                "work_period_to" => trim($obj['work_period_to '] ?? $obj['work_period_to'] ?? ''),
                "agreement_cost" => trim($obj['agreement_cost '] ?? $obj['agreement_cost'] ?? '21451'),
                "pto_approver" => trim($obj['pto_approver '] ?? $obj['pto_approver'] ?? ''),
                "client_approver" => trim($obj['client_approver '] ?? $obj['client_approver'] ?? ''),
                "status" => trim($obj['status '] ?? $obj['status'] ?? ''),
                "seq_number" => trim($obj['seq_number '] ?? $obj['seq_number'] ?? ''),
                "coordinating_org" => trim($obj['coordinating_org '] ?? $obj['coordinating_org'] ?? '')
            ], JSON_UNESCAPED_UNICODE) ?>)'>✎</button>
            
            <!-- УДАЛЕНИЕ УБРАНО ПО ТВОЕЙ ПРОСЬБЕ -->
        </td>
    </tr>
    <?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</form>

<!-- Скрытая форма для фильтров -->
<form id="filterForm" method="get" style="display:none;"></form>

</div>

<!-- Модальное окно -->
<div class="modal-overlay" id="modal">
<div class="modal">
<h2 id="modalTitle">Новый объект</h2>
<form method="post">
<input type="hidden" name="action" value="save_object">
<div class="form-grid">
    <div class="form-group"><label>№ ТИС</label><input type="text" name="id" id="f_id" required placeholder="ТИС-001"></div>
    <div class="form-group"><label>Месяц</label><select name="month" id="f_month"><option>Август</option><option>Сентябрь</option><option>Октябрь</option><option>Ноябрь</option><option>Декабрь</option></select></div>
    <div class="form-group"><label>Филиал</label><select name="branch" id="f_branch"><option>БПО</option><option>ЮПО</option><option>ЦПО</option><option>УПО</option><option>ДПО</option></select></div>
    <div class="form-group"><label>Статус</label><select name="execution_status" id="f_status"><option value="">—</option><option value="вып">вып</option><option value="отправлено">отправлено</option><option value="отмена">отмена</option></select></div>
    <div class="form-group full"><label>Название объекта</label><input type="text" name="object_name" id="f_object_name"></div>
    <div class="form-group full"><label>Описание работ</label><textarea name="description" id="f_description" rows="2"></textarea></div>
    <div class="form-group"><label>Заказчик</label><input type="text" name="counterparty_name" id="f_counterparty" list="cp_list"><datalist id="cp_list"><?php foreach($counterparties as $c): ?><option value="<?= htmlspecialchars(trim($c['name_short'] ?? '')) ?>"><?php endforeach; ?></datalist></div>
    <div class="form-group"><label>Параметры</label><input type="text" name="parameters" id="f_parameters"></div>
    <div class="form-group"><label>№ договора</label><input type="text" name="contract_number" id="f_contract_number"></div>
    <div class="form-group"><label>Дата договора</label><input type="text" name="contract_date" id="f_contract_date"></div>
    <div class="form-group full"><label>Формулировка договора</label><input type="text" name="contract_full" id="f_contract_full"></div>
    <div class="form-group full"><label>Адрес</label><input type="text" name="address" id="f_address"></div>
    <div class="form-group"><label>Кадастровый номер</label><input type="text" name="cadastral_number" id="f_cadastral"></div>
    <div class="form-group"><label>Обмерщик</label><input type="text" name="surveyor" id="f_surveyor"></div>
    <div class="form-group"><label>Площадь (текст)</label><input type="text" name="area" id="f_area"></div>
    <div class="form-group"><label>Сметная стоимость</label><input type="text" name="estimate_cost" id="f_estimate_cost"></div>
    <div class="form-group"><label>Итоговая стоимость</label><input type="text" name="final_cost" id="f_final_cost" readonly style="background:#f5f5f5;"></div>
    <div class="form-group"><label>Название сметы</label><input type="text" name="estimate_name" id="f_estimate_name"></div>
    <div class="form-group"><label>№ акта</label><input type="text" name="act_number" id="f_act_number"></div>
    <div class="form-group"><label>Дата акта</label><input type="text" name="act_date" id="f_act_date"></div>
    <div class="form-group"><label>Период (с)</label><input type="text" name="work_period_from" id="f_period_from"></div>
    <div class="form-group"><label>Период (по)</label><input type="text" name="work_period_to" id="f_period_to"></div>
    
    <div class="form-group full" style="border-top:1px dashed #ccc; padding-top:15px; margin-top:10px;"><label style="color:var(--accent); font-weight:bold;">⚙️ Параметры для авто-сметы</label></div>
    <div class="form-group">
        <label>Тип сметы (шаблон)</label>
        <select name="estimate_type" id="f_est_type">
            <option value="">— Не выбрано —</option>
            <option value="geo_1_unbuilt">I кат., незастр.</option>
            <option value="geo_1_built">I кат., застр.</option>
            <option value="geo_2_unbuilt">II кат., незастр.</option>
            <option value="geo_2_built">II кат., застр.</option>
            <option value="geo_3_unbuilt">III кат., незастр.</option>
            <option value="geo_3_built">III кат., застр.</option>
        </select>
    </div>
    <div class="form-group">
        <label>Площадь участка (га)</label>
        <input type="number" step="0.01" name="area_ha" id="f_area_ha" placeholder="0.10">
    </div>
    <div class="form-group">
        <label>Согласование (руб.)</label>
        <input type="number" step="0.01" name="agreement_cost" id="f_agree_cost" value="21451">
    </div>
    <div class="form-group">
        <label>Согласовал (ПТО)</label>
        <input type="text" name="pto_approver" id="f_pto" placeholder="Г.М. Плиско">
    </div>
    <div class="form-group">
        <label>Утвердил (Заказчик)</label>
        <input type="text" name="client_approver" id="f_client_app" placeholder="С.Я. Анисимович">
    </div>
</div>

<div class="calc-result" id="calcResult" style="display:none;">
    <div class="label">💰 Рассчитанная стоимость:</div>
    <div class="amount" id="calcAmount">0.00 ₽</div>
</div>

<div class="modal-actions">
    <button type="button" class="btn" style="background:#eee;" onclick="closeModal()">Отмена</button>
    <button type="submit" class="btn btn-success">💾 Сохранить</button>
</div>
</form>
</div>
</div>

<script>
let calcTimeout = null;

// Логика чекбоксов
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.row-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
});

function openModal(obj = null) {
    document.getElementById('modal').classList.add('active');
    if (obj) {
        document.getElementById('modalTitle').textContent = 'Редактирование: ' + obj.id;
        document.getElementById('f_id').value = obj.id || ''; 
        document.getElementById('f_id').readOnly = true;
        document.getElementById('f_month').value = obj.month || 'Август';
        document.getElementById('f_branch').value = obj.branch || 'БПО';
        document.getElementById('f_status').value = obj.execution_status || '';
        document.getElementById('f_object_name').value = obj.object_name || '';
        document.getElementById('f_description').value = obj.description || '';
        document.getElementById('f_counterparty').value = obj.counterparty_name || '';
        document.getElementById('f_parameters').value = obj.parameters || '';
        document.getElementById('f_contract_number').value = obj.contract_number || '';
        document.getElementById('f_contract_date').value = obj.contract_date || '';
        document.getElementById('f_contract_full').value = obj.contract_full || '';
        document.getElementById('f_address').value = obj.address || '';
        document.getElementById('f_cadastral').value = obj.cadastral_number || '';
        document.getElementById('f_surveyor').value = obj.surveyor || '';
        document.getElementById('f_area').value = obj.area || '';
        document.getElementById('f_estimate_cost').value = obj.estimate_cost || '';
        document.getElementById('f_final_cost').value = obj.final_cost || '';
        document.getElementById('f_estimate_name').value = obj.estimate_name || '';
        document.getElementById('f_act_number').value = obj.act_number || '';
        document.getElementById('f_act_date').value = obj.act_date || '';
        document.getElementById('f_period_from').value = obj.work_period_from || '';
        document.getElementById('f_period_to').value = obj.work_period_to || '';
        document.getElementById('f_est_type').value = obj.estimate_type || '';
        document.getElementById('f_area_ha').value = obj.area_ha || '';
        document.getElementById('f_agree_cost').value = obj.agreement_cost || '21451';
        document.getElementById('f_pto').value = obj.pto_approver || '';
        document.getElementById('f_client_app').value = obj.client_approver || '';
        
        if (obj.estimate_type && obj.area_ha) calculateEstimate();
    } else {
        document.getElementById('modalTitle').textContent = 'Новый объект';
        document.getElementById('f_id').readOnly = false;
        document.querySelectorAll('.modal input, .modal textarea, .modal select').forEach(el => {
            if (el.name !== 'action' && el.id !== 'f_id') el.value = '';
        });
        document.getElementById('f_agree_cost').value = '21451';
        document.getElementById('calcResult').style.display = 'none';
    }
}

function closeModal() {
    document.getElementById('modal').classList.remove('active');
    if (calcTimeout) clearTimeout(calcTimeout);
}

document.getElementById('modal').addEventListener('click', (e) => {
    if(e.target.id === 'modal') closeModal();
});

['f_est_type', 'f_area_ha', 'f_agree_cost'].forEach(id => {
    document.getElementById(id).addEventListener('input', function() {
        if (calcTimeout) clearTimeout(calcTimeout);
        calcTimeout = setTimeout(calculateEstimate, 500);
    });
});

function calculateEstimate() {
    const estType = document.getElementById('f_est_type').value;
    const areaHa = document.getElementById('f_area_ha').value;
    const agreeCost = document.getElementById('f_agree_cost').value;
    
    if (!estType || !areaHa || parseFloat(areaHa) <= 0) {
        document.getElementById('calcResult').style.display = 'none';
        document.getElementById('f_final_cost').value = '';
        return;
    }
    
    const formData = new FormData();
    formData.append('estimate_type', estType);
    formData.append('area_ha', areaHa);
    formData.append('agreement_cost', agreeCost || '21451');
    
    fetch('calculate_estimate.php', { method: 'POST', body: formData })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.final_cost) {
            document.getElementById('calcAmount').textContent = formatMoney(data.final_cost) + ' ₽';
            document.getElementById('f_final_cost').value = data.final_cost;
            document.getElementById('calcResult').style.display = 'block';
        } else {
            document.getElementById('calcResult').style.display = 'none';
            document.getElementById('f_final_cost').value = '';
        }
    })
    .catch(error => {
        console.error('Ошибка расчёта:', error);
        document.getElementById('calcResult').style.display = 'none';
    });
}

function formatMoney(amount) {
    return parseFloat(amount).toLocaleString('ru-RU', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// ========== МГНОВЕННЫЙ ПОИСК ПО ТАБЛИЦЕ ==========
document.getElementById('globalSearch').addEventListener('input', function(e) {
    const query = e.target.value.toLowerCase().trim();
    const rows = document.querySelectorAll('#registryTable tbody tr.data-row');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (query === '' || text.includes(query)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});
</script>
</body>
</html>