<?php
require_once 'db.php';

$message = '';
$counterparties = get_data('counterparties.json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save') {
        $id = trim($_POST['id'] ?? '');
        $cp = [
            'id' => $id ?: 'cp_' . time(),
            'type' => $_POST['type'] ?? 'legal',
            'name_short' => $_POST['name_short'] ?? '',
            'name_full' => $_POST['name_full'] ?? '',
            'inn' => $_POST['inn'] ?? '',
            'kpp' => $_POST['kpp'] ?? '',
            'address' => $_POST['address'] ?? '',
            'contact_person' => $_POST['contact_person'] ?? '',
            'position' => $_POST['position'] ?? '',
            'document_basis' => $_POST['document_basis'] ?? '',
            'pto_chief' => $_POST['pto_chief'] ?? '',
            'pto_position' => $_POST['pto_position'] ?? '',
        ];
        
        $found = false;
        foreach ($counterparties as $i => $c) {
            if ($c['id'] === ($id ?: $cp['id'])) {
                $counterparties[$i] = $cp;
                $found = true;
                break;
            }
        }
        if (!$found) $counterparties[] = $cp;
        
        save_data('counterparties.json', $counterparties);
        $message = '✅ Контрагент сохранен';
    }
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        $counterparties = array_values(array_filter($counterparties, fn($c) => $c['id'] !== $id));
        save_data('counterparties.json', $counterparties);
        $message = '🗑️ Контрагент удален';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Контрагенты — ТИС</title>
<style>
    :root { --bg:#f4f7f6; --card:#fff; --primary:#2c3e50; --accent:#3498db; --success:#2ecc71; --danger:#e74c3c; --text:#333; --muted:#7f8c8d; }
    * { box-sizing: border-box; }
    body { font-family:'Segoe UI',sans-serif; background:var(--bg); color:var(--text); margin:0; padding:20px; }
    .container { max-width:1200px; margin:0 auto; }
    header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; padding-bottom:15px; border-bottom:2px solid #e0e0e0; }
    header h1 { margin:0; color:var(--primary); font-size:24px; }
    .back-link { color:var(--accent); text-decoration:none; }
    .btn { padding:8px 16px; border:none; border-radius:6px; cursor:pointer; font-size:14px; text-decoration:none; display:inline-block; }
    .btn-primary { background:var(--accent); color:white; }
    .btn-success { background:var(--success); color:white; }
    .btn-danger { background:var(--danger); color:white; }
    .btn-sm { padding:4px 10px; font-size:12px; }
    .message { background:#d4edda; color:#155724; padding:12px; border-radius:6px; margin-bottom:15px; }
    
    .cards-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(350px, 1fr)); gap:15px; }
    .cp-card { background:var(--card); border-radius:10px; padding:18px; box-shadow:0 2px 4px rgba(0,0,0,0.05); border-left:4px solid var(--accent); }
    .cp-card.legal { border-left-color:#3498db; }
    .cp-card.ip { border-left-color:#e67e22; }
    .cp-card.physical { border-left-color:#9b59b6; }
    .cp-card h3 { margin:0 0 10px 0; color:var(--primary); font-size:16px; }
    .cp-type { display:inline-block; padding:2px 8px; border-radius:10px; font-size:11px; color:white; margin-bottom:8px; }
    .type-legal { background:#3498db; }
    .type-ip { background:#e67e22; }
    .type-physical { background:#9b59b6; }
    .cp-info { font-size:13px; color:#555; line-height:1.6; }
    .cp-info strong { color:var(--text); }
    .cp-actions { margin-top:12px; padding-top:12px; border-top:1px solid #eee; display:flex; gap:8px; }
    
    .modal-overlay { display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:100; align-items:flex-start; justify-content:center; padding:30px 20px; overflow-y:auto; }
    .modal-overlay.active { display:flex; }
    .modal { background:white; border-radius:10px; padding:25px; width:100%; max-width:700px; }
    .modal h2 { margin-top:0; color:var(--primary); }
    .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:15px; }
    .form-group { display:flex; flex-direction:column; }
    .form-group.full { grid-column:1/-1; }
    .form-group label { font-size:12px; color:var(--muted); margin-bottom:4px; font-weight:500; }
    .form-group input, .form-group select, .form-group textarea { padding:8px 10px; border:1px solid #ddd; border-radius:6px; font-size:14px; font-family:inherit; }
    .modal-actions { display:flex; gap:10px; justify-content:flex-end; margin-top:20px; }
    .empty { text-align:center; padding:50px; color:var(--muted); background:var(--card); border-radius:10px; }
</style>
</head>
<body>
<div class="container">
    <header>
        <h1>🏢 Справочник контрагентов</h1>
        <div>
            <a href="index.php" class="back-link">← На главную</a>
            <button class="btn btn-success" style="margin-left:15px;" onclick="openModal()">+ Добавить контрагента</button>
        </div>
    </header>
    
    <?php if ($message): ?><div class="message"><?= $message ?></div><?php endif; ?>
    
    <?php if (empty($counterparties)): ?>
        <div class="empty">
            <h3>Справочник пуст</h3>
            <p>Добавьте первого контрагента, чтобы использовать его в актах.</p>
        </div>
    <?php else: ?>
        <div class="cards-grid">
            <?php foreach ($counterparties as $cp): ?>
                <?php 
                $typeLabel = ['legal' => 'Юр. лицо', 'ip' => 'ИП', 'physical' => 'Физ. лицо'][$cp['type']] ?? '—';
                $typeClass = $cp['type'] ?? 'legal';
                ?>
                <div class="cp-card <?= $typeClass ?>">
                    <span class="cp-type type-<?= $typeClass ?>"><?= $typeLabel ?></span>
                    <h3><?= htmlspecialchars($cp['name_short']) ?></h3>
                    <div class="cp-info">
                        <?php if (!empty($cp['inn'])): ?><div><strong>ИНН/КПП:</strong> <?= htmlspecialchars($cp['inn']) ?> / <?= htmlspecialchars($cp['kpp']) ?></div><?php endif; ?>
                        <?php if (!empty($cp['address'])): ?><div><strong>Адрес:</strong> <?= htmlspecialchars(mb_substr($cp['address'], 0, 80)) ?><?= mb_strlen($cp['address']) > 80 ? '...' : '' ?></div><?php endif; ?>
                        <?php if (!empty($cp['contact_person'])): ?><div><strong>Контакт:</strong> <?= htmlspecialchars($cp['contact_person']) ?></div><?php endif; ?>
                        <?php if (!empty($cp['position'])): ?><div style="font-size:12px; color:var(--muted);"><?= htmlspecialchars($cp['position']) ?></div><?php endif; ?>
                    </div>
                    <div class="cp-actions">
                        <button class="btn btn-sm btn-primary" onclick='openModal(<?= json_encode($cp, JSON_UNESCAPED_UNICODE) ?>)'>✎ Редактировать</button>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Удалить контрагента?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($cp['id']) ?>">
                            <button type="submit" class="btn btn-sm btn-danger">✕</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="modal">
    <div class="modal">
        <h2 id="modalTitle">Новый контрагент</h2>
        <form method="post">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="f_id">
            <div class="form-grid">
                <div class="form-group">
                    <label>Тип</label>
                    <select name="type" id="f_type">
                        <option value="legal">Юридическое лицо (ООО, ПАО)</option>
                        <option value="ip">Индивидуальный предприниматель</option>
                        <option value="physical">Физическое лицо</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Краткое название</label>
                    <input type="text" name="name_short" id="f_name_short" required placeholder='ООО "Ромашка"'>
                </div>
                <div class="form-group full">
                    <label>Полное название</label>
                    <input type="text" name="name_full" id="f_name_full" placeholder='Общество с ограниченной ответственностью "Ромашка"'>
                </div>
                <div class="form-group">
                    <label>ИНН</label>
                    <input type="text" name="inn" id="f_inn">
                </div>
                <div class="form-group">
                    <label>КПП</label>
                    <input type="text" name="kpp" id="f_kpp">
                </div>
                <div class="form-group full">
                    <label>Юридический адрес</label>
                    <textarea name="address" id="f_address" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label>ФИО подписанта</label>
                    <input type="text" name="contact_person" id="f_contact" placeholder="Иванов Иван Иванович">
                </div>
                <div class="form-group">
                    <label>Должность</label>
                    <input type="text" name="position" id="f_position" placeholder="Директор">
                </div>
                <div class="form-group full">
                    <label>Документ-основание (устав, доверенность №...)</label>
                    <input type="text" name="document_basis" id="f_doc_basis" placeholder="на основании Устава">
                </div>
                <div class="form-group">
                    <label>Начальник ПТО (для проверки акта)</label>
                    <input type="text" name="pto_chief" id="f_pto_chief" placeholder="А.А. Вечканов">
                </div>
                <div class="form-group">
                    <label>Должность начальника ПТО</label>
                    <input type="text" name="pto_position" id="f_pto_position" placeholder="Зам. гл. инженера - нач. ПТО БПО">
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn" style="background:#eee;" onclick="closeModal()">Отмена</button>
                <button type="submit" class="btn btn-success">💾 Сохранить</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(cp = null) {
    document.getElementById('modal').classList.add('active');
    if (cp) {
        document.getElementById('modalTitle').textContent = 'Редактирование: ' + cp.name_short;
        document.getElementById('f_id').value = cp.id || '';
        document.getElementById('f_type').value = cp.type || 'legal';
        document.getElementById('f_name_short').value = cp.name_short || '';
        document.getElementById('f_name_full').value = cp.name_full || '';
        document.getElementById('f_inn').value = cp.inn || '';
        document.getElementById('f_kpp').value = cp.kpp || '';
        document.getElementById('f_address').value = cp.address || '';
        document.getElementById('f_contact').value = cp.contact_person || '';
        document.getElementById('f_position').value = cp.position || '';
        document.getElementById('f_doc_basis').value = cp.document_basis || '';
        document.getElementById('f_pto_chief').value = cp.pto_chief || '';
        document.getElementById('f_pto_position').value = cp.pto_position || '';
    } else {
        document.getElementById('modalTitle').textContent = 'Новый контрагент';
        document.getElementById('f_id').value = '';
        document.querySelectorAll('.modal input, .modal textarea, .modal select').forEach(el => {
            if (el.name !== 'action' && el.name !== 'type') el.value = '';
        });
    }
}
function closeModal() { document.getElementById('modal').classList.remove('active'); }
document.getElementById('modal').addEventListener('click', (e) => { if (e.target.id === 'modal') closeModal(); });
</script>
</body>
</html>