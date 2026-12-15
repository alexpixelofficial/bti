<?php
// === ЖЁСТКАЯ ЗАЩИТА ПОТОКА: ошибки только в лог, никогда в xlsx ===
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);
ini_set('error_log', __DIR__ . '/logs/export_estimate_error.log');
if (!is_dir(__DIR__ . '/logs')) @mkdir(__DIR__ . '/logs', 0777, true);

// Убиваем всё, что могло попасть в буфер до нас (пробелы, BOM, warnings из require)
while (ob_get_level()) ob_end_clean();

if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    http_response_code(500);
    die('❌ Нет vendor/autoload.php — выполни composer install');
}
require_once 'vendor/autoload.php';
require_once 'db.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

$id = trim($_GET['id'] ?? '');
if ($id === '') die('❌ Не указан id');

$registry = get_data('registry.json');
$obj = null;
foreach ($registry as $r) {
    if (trim($r['id '] ?? $r['id'] ?? '') === $id) {
        $obj = [];
        foreach ($r as $k => $v) $obj[trim($k)] = is_string($v) ? trim($v) : $v;
        break;
    }
}
if (!$obj || empty($obj['estimate_type']) || !isset($obj['area_ha']) || $obj['area_ha'] === '') {
    die('❌ Объект не найден или не заданы тип сметы / площадь');
}

$templateId = $obj['estimate_type'];
$qty = (float)$obj['area_ha'];
$desc = $obj['description'] ?? '';
$cp   = $obj['counterparty_name'] ?? '';

// ===== ТАРИФЫ: берём из движка, если он живой; иначе встроенный fallback =====
$TARIFFS = [
    'global' => [
        'comm_a' => 220, 'comm_b' => 341,
        'report_pct' => 19000,
        'srzu_a' => 1363, 'srzu_b' => 355,
        'minstroy_k' => 1.25,
        'srzu_index_2026' => 22.23267669,
        'discount_k' => 0.609,
        'agreement' => 21451,
    ],
    'templates' => [
        'geo_1_unbuilt' => ['num'=>1,'field_base'=>10909,'field_k'=>0.55,'cam_a'=>755, 'cam_b'=>1323],
        'geo_1_built'   => ['num'=>2,'field_base'=>22388,'field_k'=>0.67,'cam_a'=>1218,'cam_b'=>834],
        'geo_2_unbuilt' => ['num'=>3,'field_base'=>16890,'field_k'=>0.55,'cam_a'=>1392,'cam_b'=>3400],
        'geo_2_built'   => ['num'=>4,'field_base'=>32379,'field_k'=>0.67,'cam_a'=>2556,'cam_b'=>3505],
        'geo_3_unbuilt' => ['num'=>5,'field_base'=>38060,'field_k'=>0.55,'cam_a'=>2900,'cam_b'=>3161],
        'geo_3_built'   => ['num'=>6,'field_base'=>54785,'field_k'=>0.67,'cam_a'=>3544,'cam_b'=>6023],
    ],
];
if (file_exists(__DIR__ . '/estimate_engine.php') && filesize(__DIR__ . '/estimate_engine.php') > 100) {
    $loaded = @require __DIR__ . '/estimate_engine.php';
    if (is_array($loaded) && isset($loaded['templates'][$templateId])) {
        $TARIFFS = $loaded; // движок живой — используем его
    }
}
if (!isset($TARIFFS['templates'][$templateId])) die('❌ Шаблон не найден: ' . $templateId);
$t = $TARIFFS['templates'][$templateId];
$g = $TARIFFS['global'];

// ===== РАСЧЁТ ПО ФОРМУЛЕ smeti.xls (проверено на всех 6 листах) =====
$F       = round($t['field_base'] * $t['field_k'], 2);   // полевая расценка за 1 га
$field   = round($F * $qty, 2);
$cam     = round($t['cam_a'] + $t['cam_b'] * $qty, 2);
$comm    = round($g['comm_a'] + $g['comm_b'] * $qty, 2);
$camTot  = round($cam + $comm, 2);
$dopBad  = round($field * 0.29, 2);
$dopTrn  = round($field * 0.132, 2);
$dopOrg  = round($field * 0.307, 2);
$dopTot  = round($dopBad + $dopTrn + $dopOrg, 2);
$S       = round($field + $camTot + $dopTot, 2);
$tech    = round($S / 100000 * $g['report_pct'], 2);
$agree   = round($g['agreement'], 2);
$other   = round($agree + $tech, 2);
$igdi    = round($S + $other, 2);
$minstr  = round($igdi * $g['minstroy_k'], 2);
$srzu11  = round($g['srzu_a'] * 0.1, 2);   // 136.30
$srzu12  = round($g['srzu_b'] * 0.1, 2);   // 35.50
$srzu26  = round(($srzu11 + $srzu12) * $g['srzu_index_2026'], 2);
$it26    = round($minstr + $srzu26, 2);
$vsogo   = round($it26 * $g['discount_k'], 2);

$catMap = [1=>'I незастр.',2=>'I застр.',3=>'II незастр.',4=>'II застр.',5=>'III незастр.',6=>'III застр.'];
$cat = $catMap[$t['num']] ?? '';

// ===== EXCEL =====
try {
    $ss = new Spreadsheet();
    $sh = $ss->getActiveSheet();
    // Имя листа: только допустимые символы, ≤31
    $cleanName = preg_replace('/[\\\\\/\?\*\[\]:]/u', '-', $cp ?: 'Смета');
    $sh->setTitle(mb_substr($cleanName, 0, 31));

    $sh->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
    $sh->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
    $sh->getPageSetup()->setFitToWidth(1);
    $sh->getPageSetup()->setFitToHeight(0);
    $sh->getPageSetup()->setHorizontalCentered(true);
    $sh->getPageMargins()->setTop(0.5)->setBottom(0.5)->setLeft(0.5)->setRight(0.5);

    foreach (['A'=>5,'B'=>65,'C'=>7,'D'=>30,'E'=>22,'F'=>14] as $c=>$w) {
        $sh->getColumnDimension($c)->setWidth($w);
    }
    $sh->getStyle('A1:F200')->getFont()->setName('Times New Roman')->setSize(10);
    $sh->getDefaultRowDimension()->setRowHeight(14);
    $NF = '#,##0.00';
    $B  = ['allBorders' => ['borderStyle' => Border::BORDER_THIN]];

    $r = 1;
    // Шапка
    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r", "СМЕТА № {$t['num']}");
    $sh->getStyle("A$r:F$r")->getFont()->setBold(true)->setSize(12);
    $sh->getStyle("A$r")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); $r++;
    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r", "на инженерно-геодезические изыскания ($cat территория).");
    $sh->getStyle("A$r")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER); $r+=2;

    $sh->mergeCells("A$r:F$r");
    $sh->setCellValue("A$r", "Наименование предприятия, здания, сооружения, стадии проектирования, этапа, вида проектных или изыскательских работ:");
    $sh->getStyle("A$r")->getAlignment()->setWrapText(true); $sh->getRowDimension($r)->setRowHeight(28); $r++;
    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r", $desc);
    $sh->getStyle("A$r")->getFont()->setItalic(true); $sh->getStyle("A$r")->getAlignment()->setWrapText(true);
    $sh->getRowDimension($r)->setRowHeight(28); $r+=2;
    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r", 'Сметный расчет составлен по сборнику "Нормативные затраты по инженерно-геодезическим изысканиям" (2024г.)');
    $sh->getStyle("A$r")->getFont()->setItalic(true); $r+=2;
    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r", "Составлен(а) в текущих ценах 2 квартала 2026г");
    $sh->getStyle("A$r")->getFont()->setItalic(true); $r+=2;

    // Заголовки таблицы
    $hdr = ['A'=>'№п.п.','B'=>"Характеристика предприятия, здания, сооружения\nили виды работ",'C'=>'Кол-во',
            'D'=>'Номер частей, глав, таблиц, параграфов и пунктов указаний к разделу справочника базовых цен на проектные и изыскательские работы для строителей',
            'E'=>"Расчет стоимости:\n(а + bx) х Ki,\nили (стоимость СМР)*\nпроц./100\nили кол-во * цена, руб.",'F'=>"Стоимость\n(руб.)"];
    foreach ($hdr as $c=>$tx) $sh->setCellValue("$c$r", $tx);
    $sh->getStyle("A$r:F$r")->getFont()->setBold(true)->setSize(9);
    $sh->getStyle("A$r:F$r")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
    $sh->getStyle("A$r:F$r")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E8E8E8');
    $sh->getStyle("A$r:F$r")->getBorders()->applyFromArray($B);
    $sh->getRowDimension($r)->setRowHeight(60); $r++;
    foreach (['A'=>1,'B'=>2,'C'=>'','D'=>3,'E'=>4,'F'=>5] as $c=>$v) {
        $sh->setCellValue("$c$r",$v); $sh->getStyle("$c$r")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }
    $sh->getStyle("A$r:F$r")->getBorders()->applyFromArray($B); $r++;

    $sh->mergeCells("A$r:F$r");
    $sh->setCellValue("A$r", "Раздел 1. Инженерно-геодезические изыскания\nПриказ N 812/пр от 2 декабря 2024 г. \"Нормативные затраты на работы по инженерно-геодезическим изысканиям\"");
    $sh->getStyle("A$r:F$r")->getFont()->setBold(true);
    $sh->getStyle("A$r")->getAlignment()->setWrapText(true); $sh->getRowDimension($r)->setRowHeight(30); $r++;

    // closure для строки
    $line = function($num,$name,$q,$ref,$formula,$sum) use ($sh,&$r,$NF,$B) {
        $sh->setCellValue("A$r",$num); $sh->setCellValue("B$r",$name); $sh->setCellValue("C$r",$q);
        $sh->setCellValue("D$r",$ref); $sh->setCellValue("E$r",$formula);
        $sh->setCellValueExplicit("F$r",(float)$sum,\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
        $sh->getStyle("A$r:F$r")->getBorders()->applyFromArray($B);
        $sh->getStyle("B$r")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP)->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sh->getStyle("D$r")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $sh->getStyle("E$r")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $sh->getStyle("A$r")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sh->getStyle("C$r")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sh->getStyle("F$r")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sh->getStyle("F$r")->getNumberFormat()->setFormatCode($NF);
        $r++;
    };
    $total = function($label,$sum) use ($sh,&$r,$NF,$B) {
        $sh->mergeCells("A$r:E$r"); $sh->setCellValue("A$r",$label);
        $sh->setCellValueExplicit("F$r",(float)$sum,\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
        $sh->getStyle("A$r:F$r")->getFont()->setBold(true);
        $sh->getStyle("A$r:F$r")->getBorders()->applyFromArray($B);
        $sh->getStyle("F$r")->getNumberFormat()->setFormatCode($NF);
        $sh->getStyle("F$r")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $r++;
    };

    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r","ПОЛЕВЫЕ РАБОТЫ:"); $sh->getStyle("A$r")->getFont()->setBold(true); $r++;
    $line(1,"Топографическая съемка тахеометрическим методом и сочетанием тахеометрического метода с методом спутниковых геодезических определений с высотой сечения рельефа через 0.5 метров в масштабе 1:500 в условиях выполнения полевых работ на {$cat} (Ед. изм. - 1 гектар)",$qty,"К={$t['field_k']} примечание к таб.18 п.\nК={$t['field_k']}","{$t['field_base']}х{$t['field_k']}х{$qty}",$field);
    $total("ИТОГО ПОЛЕВЫХ РАБОТ",$field);

    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r","КАМЕРАЛЬНЫЕ РАБОТЫ:"); $sh->getStyle("A$r")->getFont()->setBold(true); $r++;
    $line(3,"Создание инженерно-топографических планов в масштабе 1:500 для условий выполнения полевых работ на {$cat} при площади участка до 10 га включительно (Ед. изм. - 1 гектар)",$qty,"Таблица 47, п.1","{$t['cam_a']}+{$t['cam_b']}х{$qty}",$cam);
    $line(4,"Нанесение подземных инженерных коммуникаций с их техническими характеристиками на инженерно-топографический план в масштабе 1:500: при количестве подземных инженерных коммуникаций по назначению на участке, подлежащем топографической съемке до 3 (трех) включительно до 10 га включительно (Ед. изм. - 1 гектар)",$qty,"Таблица 51, п.1","{$g['comm_a']}+{$g['comm_b']}х{$qty}",$comm);
    $total("ИТОГО КАМЕРАЛЬНЫХ РАБОТ",$camTot);

    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r","ДОПОЛНИТЕЛЬНЫЕ ЗАТРАТЫ НА ПРОИЗВОДСТВО ПОЛЕВЫХ РАБОТ:"); $sh->getStyle("A$r")->getFont()->setBold(true); $r++;
    $line(5,"Дополнительные затраты на производство полевых работ в неблагоприятный период года","","Таблица 2, п.4\nУльяновская область (п.81 Прил.1)","({$field})*29%",$dopBad);
    $line(6,"Дополнительные затраты на внешний транспорт\nРасстояние от места постоянной работы работников до участка проведения полевых работ до 200 км при стоимости полевых работ до 250 тыс.руб.","","Таблица 3, п.1-3","({$field})*13,2%",$dopTrn);
    $line(7,"Дополнительные затраты на организацию полевых работ\nРасстояние от места постоянной работы работников до участка проведения полевых работ до 200 километров включительно при стоимости полевых работ до 250 тыс.руб. включительно","","Таблица 4, п.1-3","({$field})*30,7%",$dopOrg);
    $total("ИТОГО ДОПОЛНИТЕЛЬНЫЕ ЗАТРАТЫ НА ПРОИЗВОДСТВО ПОЛЕВЫХ РАБОТ",$dopTot);

    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r","ПРОЧИЕ ЗАТРАТЫ:"); $sh->getStyle("A$r")->getFont()->setBold(true); $r++;
    $line(8,"Согласование нанесения на инженерно-топографический план подземных инженерных коммуникаций и их технических характеристик с собственниками (эксплуатирующими организациями): известными (Включает согласование со всеми собственниками (эксплуатирующими организациями))","","Таблица 82, п.1",(string)$agree,$agree);
    $line(9,"Составление технического отчета по результатам выполнения работ по ИГДИ при общей стоимости полевых и камеральных работ, определенной по показателям затрат, приведенным в НЗ до 100 тыс.руб. включительно (Ед. изм. - 1 отчет)","","Таблица 81, п.1","({$field}+{$camTot}+{$dopTot})/100000*{$g['report_pct']}",$tech);
    $total("ИТОГО ПРОЧИХ РАБОТ",$other);
    $total("ИТОГО ПО ИНЖЕНЕРНО-ГЕОДЕЗИЧЕСКИМ ИЗЫСКАНИЯМ",$igdi);
    $line(10,"С учетом Письма Минстрой и ЖКХ РФ от 08.04.2026 года № 20212-ИФ/09","","","{$igdi}*{$g['minstroy_k']}",$minstr);

    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r","Схема расположения земельных участков необходимых для размещения ЛЭП на кадастровом плане территории");
    $sh->getStyle("A$r")->getFont()->setItalic(true); $sh->getStyle("A$r")->getAlignment()->setWrapText(true); $r++;
    $line(11,"Подготовка землеустроительного дела по отводу земель (СРЗУ).","","ОНЗТ-96, табл. 73, А - объект, В - 1 тыс.га отводимой территории.\nп.2 Прим. К2=1-0,9*(1-S)=0,1","А={$g['srzu_a']}, В={$g['srzu_b']}\n{$g['srzu_a']}*К+{$g['srzu_b']}*К*S",$srzu11);
    $line(12,"Составление и вычерчивание плана границ землепользования (СРЗУ).","","ОНЗТ-96, табл. 75, А - объект, В - 1 тыс.га территории.\nп.2 Прим. К2=0,1; п.3 Прим. К4=3,94; п.6 Прим. К6=1,6","А=355, В=22\n355*К+22*К*S",$srzu12);
    $line(13,"Стоимость работ в ценах 2026 г. Приказ Минэкономразвития России от 06.11.2025","","","(п.11+п.12)*{$g['srzu_index_2026']}",$srzu26);
    $total("Итого в ценах на 2026г.",$it26);

    $sh->mergeCells("A$r:E$r"); $sh->setCellValue("A$r","Единый коэффициент уступки");
    $sh->setCellValueExplicit("F$r",(float)$g['discount_k'],\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
    $sh->getStyle("A$r:F$r")->getFont()->setBold(true);
    $sh->getStyle("A$r:F$r")->getBorders()->applyFromArray($B);
    $sh->getStyle("A$r:F$r")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFFCC');
    $sh->getStyle("F$r")->getNumberFormat()->setFormatCode('0.000'); $r++;
    $total("ВСЕГО по смете:",$vsogo);

    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r","НДС не облагается");
    $sh->getStyle("A$r")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $sh->getStyle("A$r")->getFont()->setItalic(true); $r+=2;

    // Подписи
    $sig = [
        ["СОГЛАСОВАНО:",null,null],
        ["Директор ООО \"Техинвестсервис\"",null,null],
        ["______________ / Т.А. Чумарова /",null,null],
        ["","",null],
        ["Утверждаю:",null,null],
        ["Директор филиала ПАО «Россети Волга» - «Ульяновские РС»",null,null],
        ["______________ / С.Я. Анисимович /",null,null],
        ["","",null],
        ["Директор ООО \"Техинвестсервис\"","___________________________","Т.А. Чумарова"],
        ["Проверил: Начальник ОКП","___________________________","Г.М. Плиско"],
    ];
    foreach ($sig as $ln) {
        $sh->setCellValue("A$r",$ln[0]);
        if ($ln[1]) $sh->setCellValue("E$r",$ln[1]);
        if ($ln[2]) $sh->setCellValue("F$r",$ln[2]);
        $r++;
    }
    $sh->getPageSetup()->setPrintArea("A1:F".($r-1));

    // ===== ГЕНЕРИРУЕМ В ПАМЯТЬ, ПРОВЕРЯЕМ СИГНАТУРУ, ТОЛЬКО ПОТОМ ОТДАЁМ =====
    $writer = new Xlsx($ss);
    $tmp = tempnam(sys_get_temp_dir(), 'smeta_');
    $writer->save($tmp);
    $ss->disconnectWorksheets();

    $data = file_get_contents($tmp);
    @unlink($tmp);

    // xlsx = zip, должен начинаться с PK\x03\x04. Если нет — в поток попал мусор.
    if (substr($data, 0, 4) !== "PK\x03\x04") {
        error_log('export_estimate: битый поток, первые байты: ' . bin2hex(substr($data,0,16)));
        http_response_code(500);
        die('❌ Файл повреждён. Подробности в logs/export_estimate_error.log');
    }

    while (ob_get_level()) ob_end_clean();
    $fn = 'Smeta_' . $t['num'] . '_' . $id . '_' . date('Y-m-d') . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . rawurlencode($fn) . '"');
    header('Content-Length: ' . strlen($data));
    header('Cache-Control: max-age=0, no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    echo $data;
    exit;

} catch (Throwable $e) {
    error_log('export_estimate EXCEPTION: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    while (ob_get_level()) ob_end_clean();
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo '❌ Ошибка генерации: ' . $e->getMessage() . "\n(подробности в logs/export_estimate_error.log)";
    exit;
}