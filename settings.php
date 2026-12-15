<?php
require_once 'db.php';

$message = '';
$company = get_data('company.json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company = [
        'name_short' => $_POST['name_short'] ?? '',
        'name_full' => $_POST['name_full'] ?? '',
        'inn' => $_POST['inn'] ?? '',
        'kpp' => $_POST['kpp'] ?? '',
        'address' => $_POST['address'] ?? '',
        'bank_account' => $_POST['bank_account'] ?? '',
        'bank_name' => $_POST['bank_name'] ?? '',
        'bik' => $_POST['bik'] ?? '',
        'corr_account' => $_POST['corr_account'] ?? '',
        'director' => $_POST['director'] ?? '',
        'director_short' => $_POST['director_short'] ?? '',
        'accountant' => $_POST['accountant'] ?? '',
    ];
    save_data('company.json', $company);
    $message = '✅ Реквизиты сохранены';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Настройки компании — ТИС</title>
<style>
    :root { --bg:#f4f7f6; --card:#fff; --primary:#2c3e50; --accent:#3498db; --success:#2ecc71; --text:#333; --muted:#7f8c8d; }
    * { box-sizing: border-box; }
    body { font-family:'Segoe UI',sans-serif; background:var(--bg); color:var(--text); margin:0; padding:20px; }
    .container { max-width:900px; margin:0 auto; }
    header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; padding-bottom:15px; border-bottom:2px solid #e0e0e0; }
    header h1 { margin:0; color:var(--primary); font-size:24px; }
    .back-link { color:var(--accent); text-decoration:none; }
    .card { background:var(--card); padding:25px; border-radius:10px; box-shadow:0 2px 4px rgba(0,0,0,0.05); margin-bottom:20px; }
    .card h2 { margin-top:0; color:var(--primary); font-size:18px; border-bottom:1px solid #eee; padding-bottom:10px; }
    .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:15px; }
    .form-group { display:flex; flex-direction:column; }
    .form-group.full { grid-column:1/-1; }
    .form-group label { font-size:12px; color:var(--muted); margin-bottom:4px; font-weight:500; }
    .form-group input, .form-group textarea { padding:8px 10px; border:1px solid #ddd; border-radius:6px; font-size:14px; font-family:inherit; }
    .btn { padding:10px 20px; border:none; border-radius:6px; cursor:pointer; font-size:14px; }
    .btn-success { background:var(--success); color:white; }
    .message { background:#d4edda; color:#155724; padding:12px; border-radius:6px; margin-bottom:15px; }
</style>
</head>
<body>
<div class="container">
    <header>
        <h1>⚙️ Настройки компании</h1>
        <a href="index.php" class="back-link">← На главную</a>
    </header>
    
    <?php if ($message): ?><div class="message"><?= $message ?></div><?php endif; ?>
    
    <form method="post">
        <div class="card">
            <h2>Основные реквизиты</h2>
            <div class="form-grid">
                <div class="form-group">
                    <label>Краткое название</label>
                    <input type="text" name="name_short" value="<?= htmlspecialchars($company['name_short'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Полное название</label>
                    <input type="text" name="name_full" value="<?= htmlspecialchars($company['name_full'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>ИНН</label>
                    <input type="text" name="inn" value="<?= htmlspecialchars($company['inn'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>КПП</label>
                    <input type="text" name="kpp" value="<?= htmlspecialchars($company['kpp'] ?? '') ?>">
                </div>
                <div class="form-group full">
                    <label>Юридический адрес</label>
                    <textarea name="address" rows="2"><?= htmlspecialchars($company['address'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>Банковские реквизиты</h2>
            <div class="form-grid">
                <div class="form-group full">
                    <label>Расчетный счет</label>
                    <input type="text" name="bank_account" value="<?= htmlspecialchars($company['bank_account'] ?? '') ?>">
                </div>
                <div class="form-group full">
                    <label>Наименование банка</label>
                    <input type="text" name="bank_name" value="<?= htmlspecialchars($company['bank_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>БИК</label>
                    <input type="text" name="bik" value="<?= htmlspecialchars($company['bik'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Корр. счет</label>
                    <input type="text" name="corr_account" value="<?= htmlspecialchars($company['corr_account'] ?? '') ?>">
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>Подписанты</h2>
            <div class="form-grid">
                <div class="form-group full">
                    <label>ФИО директора (полностью)</label>
                    <input type="text" name="director" value="<?= htmlspecialchars($company['director'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>ФИО директора (сокращенно, для актов)</label>
                    <input type="text" name="director_short" value="<?= htmlspecialchars($company['director_short'] ?? '') ?>" placeholder="Т.А. Чумарова">
                </div>
                <div class="form-group">
                    <label>Бухгалтер (ФИО сокращенно)</label>
                    <input type="text" name="accountant" value="<?= htmlspecialchars($company['accountant'] ?? '') ?>" placeholder="М.Н. Михайлова">
                </div>
            </div>
        </div>
        
        <div style="text-align:right;">
            <button type="submit" class="btn btn-success">💾 Сохранить реквизиты</button>
        </div>
    </form>
</div>
</body>
</html>