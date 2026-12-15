<?php
ini_set('display_errors', 0);
error_reporting(0);
if (!file_exists(__DIR__ . '/vendor/autoload.php')) die('❌ Нет vendor/autoload.php');
require_once 'vendor/autoload.php';
require_once 'db.php';
require_once 'estimate_engine.php'; // Подключаем движок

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
        $obj = []; foreach ($r as $k => $v) $obj[trim($k)] = is_string($v) ? trim($v) : $v; break;
    }
}
if (!$obj || empty($obj['estimate_type']) || !isset($obj['area_ha']) || $obj['area_ha'] === '') {
    die('❌ Объект не найден или не заданы тип сметы / площадь');
}

$templateId = $obj['estimate_type'];
$qty = (float)$obj['area_ha'];
$agreement = (float)($obj['agreement_cost'] ?? 21451);
$desc = $obj['description'] ?? '';
$cp = $obj['counterparty_name'] ?? '';

// ===== РАСЧЕТ ЧЕРЕЗ ДВИЖОК =====
$calc = calculate_estimate_data($templateId, $qty, $agreement);
if (!$calc['success']) die('❌ Ошибка расчета: ' . ($calc['error'] ?? 'неизвестная'));

$tpl = $calc['template'];
$d = $calc['details'];
$vsogo = (float)$calc['final_cost'];

// НУМЕРАЦИЯ ПО ПОРЯДКУ МАССИВА (1-6)
$metaMap = [
    'geo_1_unbuilt' => ['num' => 1, 'cat' => 'I категория сложности, незастроенная территория'],
    'geo_1_built'   => ['num' => 2, 'cat' => 'I категория сложности, застроенная территория'],
    'geo_2_unbuilt' => ['num' => 3, 'cat' => 'II категория сложности, незастроенная территория'],
    'geo_2_built'   => ['num' => 4, 'cat' => 'II категория сложности, застроенная территория'],
    'geo_3_unbuilt' => ['num' => 5, 'cat' => 'III категория сложности, незастроенная территория'],
    'geo_3_built'   => ['num' => 6, 'cat' => 'III категория сложности, застроенная территория'],
];
$meta = $metaMap[$templateId] ?? ['num' => '?', 'cat' => ''];

try {
    $ss = new Spreadsheet();
    $sh = $ss->getActiveSheet();
    $cleanName = preg_replace('/[\\\\\/\?\*\[\]:]/u', '-', mb_substr($cp ?: 'Смета', 0, 31));
    $sh->setTitle($cleanName);

    $sh->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
    $sh->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
    $sh->getPageSetup()->setFitToWidth(1);
    $sh->getPageSetup()->setFitToHeight(0);
    $sh->getPageSetup()->setHorizontalCentered(true);
    $sh->getPageMargins()->setTop(0.5)->setBottom(0.5)->setLeft(0.5)->setRight(0.5);

    foreach (['A'=>5,'B'=>65,'C'=>7,'D'=>30,'E'=>22,'F'=>14] as $c=>$w) $sh->getColumnDimension($c)->setWidth($w);
    $sh->getStyle('A1:F200')->getFont()->setName('Times New Roman')->setSize(10);
    $sh->getDefaultRowDimension()->setRowHeight(14);
    $NF = '#,##0.00';
    $B = ['allBorders' => ['borderStyle' => Border::BORDER_THIN]];

    $r = 1;

    // 1. ШАПКА СОГЛАСОВАНИЯ (ВВЕРХУ)
    $sh->setCellValue("A{$r}", "СОГЛАСОВАНО:");
    $sh->mergeCells("E{$r}:F{$r}"); $sh->setCellValue("E{$r}", "Утверждаю:");
    $sh->getStyle("A{$r}")->getFont()->setBold(true);
    $sh->getStyle("E{$r}")->getFont()->setBold(true);
    $r++;

    $sh->mergeCells("A{$r}:C{$r}"); $sh->setCellValue("A{$r}", "Директор ООО \"Техинвестсервис\"");
    $sh->mergeCells("E{$r}:F{$r}"); $sh->setCellValue("E{$r}", "Директор филиала ПАО «Россети Волга» - «Ульяновские РС»");
    $sh->getStyle("E{$r}")->getAlignment()->setWrapText(true);
    $r++;

    $sh->mergeCells("A{$r}:C{$r}"); $sh->setCellValue("A{$r}", "______________ / Т.А. Чумарова /");
    $sh->mergeCells("E{$r}:F{$r}"); $sh->setCellValue("E{$r}", "______________ / С.Я. Анисимович /");
    $r += 2;

    // 2. ЗАГОЛОВОК СМЕТЫ И КАТЕГОРИЯ
    $sh->mergeCells("A{$r}:F{$r}");
    $sh->setCellValue("A{$r}", "СМЕТА № {$meta['num']}");
    $sh->getStyle("A{$r}:F{$r}")->getFont()->setBold(true)->setSize(12);
    $sh->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $r++;

    $sh->mergeCells("A{$r}:F{$r}");
    $sh->setCellValue("A{$r}", "на инженерно-геодезические изыскания ({$meta['cat']}).");
    $sh->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $r += 2;

    // Наименование объекта
    $sh->mergeCells("A{$r}:F{$r}");
    $sh->setCellValue("A{$r}", "Наименование предприятия, здания, сооружения, стадии проектирования, этапа, вида проектных или изыскательских работ:");
    $sh->getStyle("A{$r}")->getAlignment()->setWrapText(true); $sh->getRowDimension($r)->setRowHeight(28); $r++;
    
    $sh->mergeCells("A{$r}:F{$r}");
    $sh->setCellValue("A{$r}", $desc);
    $sh->getStyle("A{$r}")->getFont()->setItalic(true); $sh->getStyle("A{$r}")->getAlignment()->setWrapText(true);
    $sh->getRowDimension($r)->setRowHeight(28); $r += 2;

    $sh->mergeCells("A{$r}:F{$r}");
    $sh->setCellValue("A{$r}", 'Сметный расчет составлен по сборнику "Нормативные затраты по инженерно-геодезическим изысканиям" (2024г.)');
    $sh->getStyle("A{$r}")->getFont()->setItalic(true); $r += 2;

    $sh->mergeCells("A{$r}:F{$r}");
    $sh->setCellValue("A{$r}", "Составлен(а) в текущих ценах 2 квартала 2026г");
    $sh->getStyle("A{$r}")->getFont()->setItalic(true); $r += 2;

    // 3. ТАБЛИЦА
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

    // Closure для строк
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

    // Раздел 1
    $sh->mergeCells("A$r:F$r");
    $sh->setCellValue("A$r", "Раздел 1. Инженерно-геодезические изыскания\nПриказ N 812/пр от 2 декабря 2024 г. \"Нормативные затраты на работы по инженерно-геодезическим изысканиям\"");
    $sh->getStyle("A$r:F$r")->getFont()->setBold(true);
    $sh->getStyle("A$r")->getAlignment()->setWrapText(true); $sh->getRowDimension($r)->setRowHeight(30); $r++;

    // Полевые
    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r","ПОЛЕВЫЕ РАБОТЫ:"); $sh->getStyle("A$r")->getFont()->setBold(true); $r++;
    $line(1,"Топографическая съемка тахеометрическим методом и сочетанием тахеометрического метода с методом спутниковых геодезических определений с высотой сечения рельефа через 0.5 метров в масштабе 1:500 в условиях выполнения полевых работ на {$meta['cat']} (Ед. изм. - 1 гектар)",$qty,"К={$tpl['field_k']} примечание к таб.18 п.\nК={$tpl['field_k']}","{$tpl['field_base']}х{$tpl['field_k']}х{$qty}",$d['field_cost']);
    $total("ИТОГО ПОЛЕВЫХ РАБОТ",$d['field_cost']);

    // Камеральные
    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r","КАМЕРАЛЬНЫЕ РАБОТЫ:"); $sh->getStyle("A$r")->getFont()->setBold(true); $r++;
    $line(3,"Создание инженерно-топографических планов в масштабе 1:500 для условий выполнения полевых работ на {$meta['cat']} при площади участка до 10 га включительно (Ед. изм. - 1 гектар)",$qty,"Таблица 47, п.1","{$tpl['cameral_a']}+{$tpl['cameral_b']}х{$qty}",round($tpl['cameral_a'] + $tpl['cameral_b'] * $qty, 2));
    $line(4,"Нанесение подземных инженерных коммуникаций с их техническими характеристиками на инженерно-топографический план в масштабе 1:500: при количестве подземных инженерных коммуникаций по назначению на участке, подлежащем топографической съемке до 3 (трех) включительно до 10 га включительно (Ед. изм. - 1 гектар)",$qty,"Таблица 51, п.1","{$tpl['comm_a']}+{$tpl['comm_b']}х{$qty}",round($tpl['comm_a'] + $tpl['comm_b'] * $qty, 2));
    $total("ИТОГО КАМЕРАЛЬНЫХ РАБОТ",$d['cam_total']);

    // Дополнительные
    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r","ДОПОЛНИТЕЛЬНЫЕ ЗАТРАТЫ НА ПРОИЗВОДСТВО ПОЛЕВЫХ РАБОТ:"); $sh->getStyle("A$r")->getFont()->setBold(true); $r++;
    $line(5,"Дополнительные затраты на производство полевых работ в неблагоприятный период года","","Таблица 2, п.4\nУльяновская область (п.81 Прил.1)","({$d['field_cost']})*29%",$d['field_cost']*0.29);
    $line(6,"Дополнительные затраты на внешний транспорт\nРасстояние от места постоянной работы работников до участка проведения полевых работ до 200 км при стоимости полевых работ до 250 тыс.руб.","","Таблица 3, п.1-3","({$d['field_cost']})*13,2%",$d['field_cost']*0.132);
    $line(7,"Дополнительные затраты на организацию полевых работ\nРасстояние от места постоянной работы работников до участка проведения полевых работ до 200 километров включительно при стоимости полевых работ до 250 тыс.руб. включительно","","Таблица 4, п.1-3","({$d['field_cost']})*30,7%",$d['field_cost']*0.307);
    $total("ИТОГО ДОПОЛНИТЕЛЬНЫЕ ЗАТРАТЫ НА ПРОИЗВОДСТВО ПОЛЕВЫХ РАБОТ",$d['dop_total']);

    // Прочие
    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r","ПРОЧИЕ ЗАТРАТЫ:"); $sh->getStyle("A$r")->getFont()->setBold(true); $r++;
    $line(8,"Согласование нанесения на инженерно-топографический план подземных инженерных коммуникаций и их технических характеристик с собственниками (эксплуатирующими организациями): известными (Включает согласование со всеми собственниками (эксплуатирующими организациями))","","Таблица 82, п.1",(string)$agreement,$agreement);
    $line(9,"Составление технического отчета по результатам выполнения работ по ИГДИ при общей стоимости полевых и камеральных работ, определенной по показателям затрат, приведенным в НЗ до 100 тыс.руб. включительно (Ед. изм. - 1 отчет)","","Таблица 81, п.1","({$d['field_cost']}+{$d['cam_total']}+{$d['dop_total']})/100000*{$tpl['report_pct']}",$d['other_total']-$agreement);
    $total("ИТОГО ПРОЧИХ РАБОТ",$d['other_total']);
    $total("ИТОГО ПО ИНЖЕНЕРНО-ГЕОДЕЗИЧЕСКИМ ИЗЫСКАНИЯМ",$d['total_igdi']);
    $line(10,"С учетом Письма Минстрой и ЖКХ РФ от 08.04.2026 года № 20212-ИФ/09","","","{$d['total_igdi']}*{$tpl['minstroy_k']}",$d['minstroy_cost']);

    // СРЗУ
    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r","Схема расположения земельных участков необходимых для размещения ЛЭП на кадастровом плане территории");
    $sh->getStyle("A$r")->getFont()->setItalic(true); $sh->getStyle("A$r")->getAlignment()->setWrapText(true); $r++;
    $line(11,"Подготовка землеустроительного дела по отводу земель (СРЗУ).","","ОНЗТ-96, табл. 73, А - объект, В - 1 тыс.га отводимой территории.\nп.2 Прим. К2=1-0,9*(1-S)=0,1","А={$tpl['srzu_a']}, В={$tpl['srzu_b']}\n{$tpl['srzu_a']}*К+{$tpl['srzu_b']}*К*S",$d['srzu_2026']/2);
    $line(12,"Составление и вычерчивание плана границ землепользования (СРЗУ).","","ОНЗТ-96, табл. 75, А - объект, В - 1 тыс.га территории.\nп.2 Прим. К2=0,1; п.3 Прим. К4=3,94; п.6 Прим. К6=1,6","А=355, В=22\n355*К+22*К*S",$d['srzu_2026']/2);
    $line(13,"Стоимость работ в ценах 2026 г. Приказ Минэкономразвития России от 06.11.2025","","","(п.11+п.12)*{$tpl['srzu_index_2026']}",$d['srzu_2026']);
    $total("Итого в ценах на 2026г.",$d['total_2026']);

    $sh->mergeCells("A$r:E$r"); $sh->setCellValue("A$r","Единый коэффициент уступки");
    $sh->setCellValueExplicit("F$r",(float)$tpl['discount_k'],\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
    $sh->getStyle("A$r:F$r")->getFont()->setBold(true);
    $sh->getStyle("A$r:F$r")->getBorders()->applyFromArray($B);
    $sh->getStyle("A$r:F$r")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFFCC');
    $sh->getStyle("F$r")->getNumberFormat()->setFormatCode('0.000'); $r++;
    $total("ВСЕГО по смете:",$vsogo);

    $sh->mergeCells("A$r:F$r"); $sh->setCellValue("A$r","НДС не облагается");
    $sh->getStyle("A$r")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $sh->getStyle("A$r")->getFont()->setItalic(true); $r += 2;

    // 4. НИЖНИЕ ПОДПИСИ (СТРОГО КАК В ОРИГИНАЛЕ)
    // Строка с текстом подписанта
    $r++;

    // --- БЛОК 1: СОСТАВИЛ (строки 49-50 на фото) ---
    // Объединяем колонки B и C для должности и организации
    $sh->mergeCells("B{$r}:C{$r}");
    $sh->setCellValue("B{$r}", "Составил: Бухгалтер ООО «Техинвестсервис\"");
    $sh->getStyle("B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

    // В колонке D делаем линию для подписи через нижнюю границу ячейки (это надежнее пробелов)
    $sh->getStyle("D{$r}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);

    // В колонке E (или E:F) ставим расшифровку подписи
    $sh->mergeCells("E{$r}:F{$r}");
    $sh->setCellValue("E{$r}", "М.Н. Михайлова");
    $sh->getStyle("E{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

    // Переходим на следующую строку (строка 50 на фото) для пояснения
    $r++;
    $sh->setCellValue("D{$r}", "(должность, подпись, расшифровка)");
    $sh->getStyle("D{$r}")->getFont()->setItalic(true)->setSize(9); // Курсив и размер поменьше
    $sh->getStyle("D{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Пустая строка-разделитель между подписями (строка 51 на фото)
    $r++;
    $r++;

    // --- БЛОК 2: ПРОВЕРИЛ (строки 52-53 на фото) ---
    $sh->mergeCells("B{$r}:C{$r}");
    $sh->setCellValue("B{$r}", "Проверил: Начальник ОКП");
    $sh->getStyle("B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

    // Линия для подписи
    $sh->getStyle("D{$r}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);

    // Расшифровка подписи
    $sh->mergeCells("E{$r}:F{$r}");
    $sh->setCellValue("E{$r}", "Г.М.Плиско");
    $sh->getStyle("E{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

    // Переходим на следующую строку (строка 53 на фото) для пояснения
    $r++;
    $sh->setCellValue("D{$r}", "(должность, подпись, расшифровка)");
    $sh->getStyle("D{$r}")->getFont()->setItalic(true)->setSize(9);
    $sh->getStyle("D{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $r++;
    
    // Пустая строка для печати/подписи
    $sh->mergeCells("A{$r}:F{$r}"); $sh->setCellValue("A{$r}", "");
    $sh->getRowDimension($r)->setRowHeight(20);

    $sh->getPageSetup()->setPrintArea("A1:F".($r));

    // Генерация и отдача
    while (ob_get_level()) ob_end_clean();
    $fn = 'Smeta_' . $meta['num'] . '_' . $id . '_' . date('Y-m-d') . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . rawurlencode($fn) . '"');
    header('Cache-Control: max-age=0, no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    (new Xlsx($ss))->save('php://output');
    exit;

} catch (Throwable $e) {
    error_log('export_estimate ERROR: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    while (ob_get_level()) ob_end_clean();
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo '❌ Ошибка генерации. Подробности в логах.';
    exit;
}