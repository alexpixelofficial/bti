<?php
require_once 'db.php';

$id = $_GET['id'] ?? '';
$download = $_GET['download'] ?? '';

$registry = get_data('registry.json');
$counterparties = get_data('counterparties.json');
$company = get_data('company.json');

$obj = null;
foreach ($registry as $r) { if ($r['id'] === $id) { $obj = $r; break; } }

if (!$obj) { die('Объект не найден'); }

// Ищем контрагента
$cp = null;
foreach ($counterparties as $c) {
    if ($obj['counterparty_name'] && (mb_stripos($c['name_short'], $obj['counterparty_name']) !== false || mb_stripos($obj['counterparty_name'], $c['name_short']) !== false)) {
        $cp = $c; break;
    }
}

// Сумма прописью (упрощенная функция)
function numberToWords($num) {
    $num = round($num, 2);
    $rub = floor($num);
    $kop = round(($num - $rub) * 100);
    return number_format($rub, 0, ',', ' ') . ' (' . $rub . ') рублей ' . str_pad($kop, 2, '0', STR_PAD_LEFT) . ' копеек';
}

$finalCost = floatval(str_replace(',', '.', $obj['final_cost'] ?? 0));
$estimateCost = floatval(str_replace(',', '.', $obj['estimate_cost'] ?? 0));
$sumWords = numberToWords($finalCost);

// Если скачиваем как Word
if ($download === 'word') {
    header('Content-Type: application/msword');
    header('Content-Disposition: attachment; filename="Act_' . $obj['id'] . '.doc"');
    header('Cache-Control: private');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Акт <?= htmlspecialchars($obj['act_number']) ?> — <?= htmlspecialchars($obj['id']) ?></title>
<style>
    @page { size: A4; margin: 1.5cm 1.5cm 2cm 2.5cm; }
    @media print {
        .no-print { display: none !important; }
        body { padding: 0; }
        .page-break { page-break-before: always; }
    }
    body { font-family: 'Times New Roman', serif; font-size: 12pt; line-height: 1.4; color: #000; max-width: 210mm; margin: 0 auto; padding: 20px; background: white; }
    .no-print { background: #2c3e50; color: white; padding: 10px 20px; position: sticky; top: 0; z-index: 100; display: flex; gap: 10px; align-items: center; }
    .no-print button { background: white; color: #2c3e50; border: none; padding: 6px 14px; border-radius: 4px; cursor: pointer; font-weight: bold; }
    .no-print button:hover { background: #ecf0f1; }
    
    h1 { text-align: center; font-size: 14pt; margin: 10px 0; }
    h2 { text-align: center; font-size: 12pt; margin: 5px 0; }
    .act-header { text-align: center; margin-bottom: 20px; }
    .parties { text-align: justify; margin: 15px 0; text-indent: 1.25cm; }
    
    table.main { width: 100%; border-collapse: collapse; margin: 15px 0; font-size: 10pt; }
    table.main th, table.main td { border: 1px solid #000; padding: 4px 6px; vertical-align: top; }
    table.main th { background: #f0f0f0; text-align: center; font-weight: bold; }
    table.main td.num { text-align: center; width: 30px; }
    table.main td.right { text-align: right; }
    
    .totals { margin: 10px 0; }
    .totals div { margin: 3px 0; }
    
    .period { margin: 15px 0; }
    .sum-words { margin: 15px 0; font-style: italic; }
    
    .signatures { margin-top: 30px; display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
    .sig-block { }
    .sig-block .role { font-size: 10pt; margin-bottom: 30px; }
    .sig-block .company { font-weight: bold; }
    .sig-line { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 10px; border-bottom: 1px solid #000; padding-bottom: 2px; }
    .sig-hint { font-size: 8pt; color: #555; text-align: center; }
    
    .pto-check { margin-top: 30px; padding-top: 15px; border-top: 1px solid #ccc; }
    .accountant { margin-top: 20px; }
    
    /* Счет */
    .invoice-header { display: grid; grid-template-columns: auto 1fr; gap: 5px 15px; margin: 15px 0; font-size: 11pt; }
    .invoice-header strong { text-align: right; }
    
    /* Смета */
    .estimate-title { text-align: center; margin: 20px 0; }
    .estimate-subtitle { text-align: center; font-style: italic; margin-bottom: 15px; }
</style>
</head>
<body>

<div class="no-print">
    <span style="flex:1;">📄 Акт №<?= htmlspecialchars($obj['act_number']) ?> | <?= htmlspecialchars($obj['id']) ?></span>
    <button onclick="window.print()">🖨️ Печать</button>
    <button onclick="location.href='act_view.php?id=<?= urlencode($obj['id']) ?>&download=word'">📥 Скачать Word</button>
    <button onclick="window.close()">✕ Закрыть</button>
</div>

<!-- ============ АКТ ============ -->
<div class="act-header">
    <h1>АКТ</h1>
    <h2>сдачи - приемки выполненных работ</h2>
    <div>№ <?= htmlspecialchars($obj['act_number']) ?> от <?= htmlspecialchars($obj['act_date']) ?></div>
</div>

<div class="parties">
    Заказчик <?= $cp ? htmlspecialchars($cp['name_full'] ?: $cp['name_short']) : 'Публичное акционерное общество «Россети Волга»' ?>
    <?= $cp && !empty($cp['contact_person']) ? 'в лице ' . htmlspecialchars($cp['position']) . ' ' . htmlspecialchars($cp['contact_person']) . ', ' . htmlspecialchars($cp['document_basis'] ?: 'действующего на основании Устава') : 'в лице директора филиала ПАО «Россети Волга» -«Ульяновские РС» Анисимовича Сергея Яковлевича, действующего на основании доверенности Д/26-326 от 12.05.2026г' ?>,
    с одной стороны, и исполнитель <?= htmlspecialchars($company['name_full']) ?> (<?= htmlspecialchars($company['name_short']) ?>), в лице директора <?= htmlspecialchars($company['director']) ?>, действующего на основании Устава и выписки из единого реестра сведений о членах саморегулируемых организаций в области инженерных изысканий и в области архитектурно-строительного проектирования и их обязательствах Ассоциации Саморегулируемой организации "Межрегионизыскания" (СРО-И-035-26102012) №<?= htmlspecialchars($company['inn']) ?>-20260402-1523 от 02.04.2026 г, с другой стороны, составили настоящий акт о следующем:
</div>

<p style="text-indent:1.25cm;">«Исполнителем» выполнены работы по договору <?= htmlspecialchars($obj['contract_full'] ?: ($obj['contract_number'] . ' от ' . $obj['contract_date'])) ?></p>

<table class="main">
    <thead>
        <tr>
            <th>№ п.п.</th>
            <th>Содержание работ (услуг)</th>
            <th>Ед. изм.</th>
            <th>Кол-во</th>
            <th>Цена, руб.</th>
            <th>Сумма, руб.</th>
            <th>НДС</th>
            <th>Всего с НДС, руб.</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="num">1</td>
            <td>Выполнение инженерных изысканий по объекту: <?= htmlspecialchars($obj['description'] ?: $obj['object_name']) ?></td>
            <td class="num">—</td>
            <td class="num"><?= htmlspecialchars($obj['area'] ?: '1') ?></td>
            <td class="right"><?= number_format($finalCost, 2, '.', ' ') ?></td>
            <td class="right"><?= number_format($finalCost, 2, '.', ' ') ?></td>
            <td>НДС не облагается</td>
            <td class="right"><?= number_format($finalCost, 2, '.', ' ') ?></td>
        </tr>
        <tr style="font-weight:bold; background:#f9f9f9;">
            <td colspan="5" class="right">ИТОГО:</td>
            <td class="right"><?= number_format($finalCost, 2, '.', ' ') ?></td>
            <td>— 0</td>
            <td class="right"><?= number_format($finalCost, 2, '.', ' ') ?></td>
        </tr>
    </tbody>
</table>

<div class="period">
    В период с <?= htmlspecialchars($obj['work_period_from']) ?> по <?= htmlspecialchars($obj['work_period_to']) ?>
</div>

<div class="sum-words">
    С надлежащим качеством и в полном объеме на общую сумму <b><?= $sumWords ?></b>
</div>

<p>НДС не облагается</p>

<div class="signatures">
    <div class="sig-block">
        <div class="role">Работу сдал<br>Директор</div>
        <div class="company"><?= htmlspecialchars($company['name_short']) ?></div>
        <div class="sig-line">
            <span>(должность)</span>
            <span>(подпись)</span>
            <span><?= htmlspecialchars($company['director_short']) ?></span>
        </div>
        <div class="sig-hint">(расшифровка подписи)</div>
        <div style="margin-top:15px;">м.п.</div>
    </div>
    <div class="sig-block">
        <div class="role">Работу принял<br><?= $cp ? htmlspecialchars($cp['position'] ?: 'Директор') : 'Директор филиала ПАО «Россети Волга» -«Ульяновские РС»' ?></div>
        <div class="sig-line">
            <span>(должность)</span>
            <span>(подпись)</span>
            <span><?= $cp ? htmlspecialchars($cp['contact_person']) : 'С.Я.Анисимович' ?></span>
        </div>
        <div class="sig-hint">(расшифровка подписи)</div>
        <div style="margin-top:15px;">м.п.</div>
    </div>
</div>

<div class="pto-check">
    <table style="width:100%; border:none;">
        <tr style="border:none;">
            <td style="border:none; width:50%; vertical-align:top;">
                <div style="font-size:10pt;">Полноту и правильность<br>оформления акта проверил</div>
                <div style="font-size:10pt; margin-top:5px;"><?= $cp && !empty($cp['pto_position']) ? htmlspecialchars($cp['pto_position']) : 'Заместитель главного инженера-начальник ПТО БПО ПАО «Россети Волга»' ?></div>
                <div class="sig-line" style="margin-top:20px;">
                    <span style="font-size:9pt;">(должность)</span>
                    <span style="font-size:9pt;">(подпись)</span>
                    <span><?= $cp && !empty($cp['pto_chief']) ? htmlspecialchars($cp['pto_chief']) : 'А.А. Вечканов' ?></span>
                </div>
            </td>
            <td style="border:none; width:50%; vertical-align:top;">
                <div class="accountant">
                    <div style="font-size:10pt;">Акт составил<br>Бухгалтер <?= htmlspecialchars($company['name_short']) ?></div>
                    <div class="sig-line" style="margin-top:20px;">
                        <span style="font-size:9pt;">(должность)</span>
                        <span style="font-size:9pt;">(подпись)</span>
                        <span><?= htmlspecialchars($company['accountant'] ?? 'М.Н. Михайлова') ?></span>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

<!-- ============ PAGE BREAK: СЧЕТ ============ -->
<div class="page-break" style="page-break-before: always; margin-top: 40px;">
    <h1 style="text-align:center;">СЧЕТ № <?= htmlspecialchars($obj['act_number']) ?> от <?= htmlspecialchars($obj['act_date']) ?></h1>
    
    <div class="invoice-header">
        <strong>Продавец:</strong><span><?= htmlspecialchars($company['name_short']) ?></span>
        <strong>Адрес:</strong><span><?= htmlspecialchars($company['address']) ?></span>
        <strong>ИНН/КПП:</strong><span><?= htmlspecialchars($company['inn']) ?>/<?= htmlspecialchars($company['kpp']) ?></span>
        <strong>Расчетный счет:</strong><span><?= htmlspecialchars($company['bank_account']) ?> в <?= htmlspecialchars($company['bank_name']) ?></span>
        <strong>БИК / Кор.счет:</strong><span><?= htmlspecialchars($company['bik']) ?> / <?= htmlspecialchars($company['corr_account']) ?></span>
        <strong style="margin-top:10px;">Покупатель:</strong><span><?= $cp ? htmlspecialchars($cp['name_full'] ?: $cp['name_short']) : 'ПАО «Россети Волга»' ?></span>
        <strong>Адрес:</strong><span><?= $cp ? htmlspecialchars($cp['address']) : '410031, Саратовская обл, Саратов г, Первомайская ул., дом № 42/44' ?></span>
        <strong>ИНН/КПП:</strong><span><?= $cp ? htmlspecialchars($cp['inn'] . '/' . $cp['kpp']) : '6450925977/730631001' ?></span>
    </div>
    
    <table class="main">
        <thead>
            <tr>
                <th style="width:30px;">№</th>
                <th>Наименование (описание работ)</th>
                <th style="width:60px;">Ед.изм.</th>
                <th style="width:50px;">Кол-во</th>
                <th style="width:90px;">Цена, руб.</th>
                <th style="width:100px;">Сумма без НДС</th>
                <th style="width:80px;">Ставка НДС</th>
                <th style="width:90px;">Сумма НДС</th>
                <th style="width:110px;">Всего с НДС</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="num">1</td>
                <td>За выполнение работ по инженерным изысканиям по объекту: <?= htmlspecialchars($obj['object_name'] ?: $obj['description']) ?> по договору № <?= htmlspecialchars($obj['contract_number']) ?> от <?= htmlspecialchars($obj['contract_date']) ?>. Акт сдачи-приемки выполненных работ №<?= htmlspecialchars($obj['act_number']) ?> от <?= htmlspecialchars($obj['act_date']) ?></td>
                <td class="num">—</td>
                <td class="num">1</td>
                <td class="right"><?= number_format($finalCost, 2, '.', ' ') ?></td>
                <td class="right"><?= number_format($finalCost, 2, '.', ' ') ?></td>
                <td>Без НДС</td>
                <td class="right">—</td>
                <td class="right"><?= number_format($finalCost, 2, '.', ' ') ?></td>
            </tr>
            <tr style="font-weight:bold; background:#f9f9f9;">
                <td colspan="5" class="right">Итого:</td>
                <td class="right"><?= number_format($finalCost, 2, '.', ' ') ?></td>
                <td colspan="2">НДС не облагается</td>
                <td class="right"><?= number_format($finalCost, 2, '.', ' ') ?></td>
            </tr>
            <tr style="background:#f9f9f9;">
                <td colspan="9"><b>Всего к оплате:</b> <?= number_format($finalCost, 2, '.', ' ') ?> руб. (<?= $sumWords ?>)</td>
            </tr>
        </tbody>
    </table>
    
    <div style="margin-top:30px;">
        <table style="width:100%;">
            <tr>
                <td style="width:50%; vertical-align:top; border:none;">
                    <div>Руководитель организации</div>
                    <div style="font-size:10pt;">Директор <?= htmlspecialchars($company['name_short']) ?></div>
                    <div class="sig-line" style="margin-top:25px;">
                        <span style="font-size:9pt;">(должность)</span>
                        <span style="font-size:9pt;">(подпись)</span>
                        <span><?= htmlspecialchars($company['director_short']) ?></span>
                    </div>
                </td>
                <td style="width:50%; vertical-align:top; border:none;">
                    <div>Главный бухгалтер</div>
                    <div style="font-size:10pt;">Бухгалтер <?= htmlspecialchars($company['name_short']) ?></div>
                    <div class="sig-line" style="margin-top:25px;">
                        <span style="font-size:9pt;">(должность)</span>
                        <span style="font-size:9pt;">(подпись)</span>
                        <span><?= htmlspecialchars($company['accountant'] ?? 'М.Н. Михайлова') ?></span>
                    </div>
                </td>
            </tr>
        </table>
    </div>
</div>

<!-- ============ PAGE BREAK: ЛИСТ СОГЛАСОВАНИЯ ============ -->
<div class="page-break" style="page-break-before: always; margin-top: 40px;">
    <h2 style="text-align:center;"><?= htmlspecialchars($obj['object_name']) ?></h2>
    
    <table style="width:100%; border-collapse:collapse; margin-top:30px;">
        <tr>
            <td style="border:1px solid #000; padding:20px; width:50%; vertical-align:top;">
                <div style="text-align:center; font-weight:bold; margin-bottom:20px;">СОГЛАСОВАНО:</div>
                <div>Директор<br><?= htmlspecialchars($company['name_short']) ?></div>
                <div style="margin-top:40px; border-bottom:1px solid #000; padding-bottom:3px;">________________ <?= htmlspecialchars($company['director_short']) ?></div>
                <div style="margin-top:15px;">"<?= date('d') ?>" <?= mb_strtolower(date('F')) ?> <?= date('Y') ?>г.</div>
            </td>
            <td style="border:1px solid #000; padding:20px; width:50%; vertical-align:top;">
                <div style="text-align:center; font-weight:bold; margin-bottom:20px;">Утверждаю:</div>
                <div><?= $cp ? htmlspecialchars($cp['position'] ?: 'Директор') : 'Директор филиала' ?><br><?= $cp ? htmlspecialchars($cp['name_short']) : 'ПАО «Россети Волга» -«Ульяновские РС»' ?></div>
                <div style="margin-top:40px; border-bottom:1px solid #000; padding-bottom:3px;">____________________ <?= $cp ? htmlspecialchars($cp['contact_person']) : 'С.Я. Анисимович' ?></div>
                <div style="margin-top:15px;">"<?= date('d') ?>" <?= mb_strtolower(date('F')) ?> <?= date('Y') ?>г.</div>
            </td>
        </tr>
    </table>
    
    <?php if (!empty($obj['estimate_name'])): ?>
    <div style="margin-top:40px; text-align:center; font-weight:bold; font-size:14pt;">
        <?= htmlspecialchars($obj['estimate_name']) ?>
    </div>
    <?php endif; ?>
</div>

</body>
</html>