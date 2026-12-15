<?php
// Безопасность: ошибки текстом вместо 500-й лисички
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    die('❌ Нет vendor/autoload.php — выполни composer install в папке проекта');
}
require_once 'vendor/autoload.php';
require_once 'db.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\RichText\RichText;

// ========== НАСТРОЙКИ ==========
$INVOICE_ITEM_NAME = 'Выполнение инженерных изысканий (согласование ПИР)';
$executor     = 'ООО «Техинвестсервис»';
$execInnKpp   = '2123006662/212301001';
$execAddress  = '429330, Чувашская Республика-Чувашия, г Канаш, ул Пушкина, д. 14 оф.3';
$execBank     = 'Р/с 40702810875000009662 в ПАО СБЕРБАНК г. Киров';
$execBik      = 'БИК 043304609 Кор.счет 30101810500000000609';
$execDirector = 'Чумарова Т.А.';
$customerFull = 'Публичное акционерное общество "Россети Волга"';
$customerAddr = '410031, Саратовская обл, Саратов г, Первомайская ул., дом № 42/44';
$customerInn  = '6450925977';
$kppByBranch  = ['БПО' => '730631001', 'ЦПО' => '730045001', 'УПО' => '730045001', 'ДПО' => '730231001', 'ЮПО' => '731331001'];
$accountant   = 'М.Н. Михайлова';
$WORK_PREFIX  = 'Выполнение инженерных изысканий по объекту: ';

// ========== ВХОДНЫЕ ДАННЫЕ ==========
$ids  = $_GET['ids'] ?? [];
$type = $_GET['type'] ?? 'act';
if (empty($ids)) die('❌ Не указаны объекты. <a href="registry.php">Вернуться в реестр</a>');

$registry = get_data('registry.json');
$objects = []; $totalSum = 0.0;
foreach ($registry as $obj) {
    $id = trim($obj['id '] ?? $obj['id'] ?? '');
    if (in_array($id, $ids)) {
        $c = [];
        foreach ($obj as $k => $v) $c[trim($k)] = is_string($v) ? trim($v) : $v;
        $objects[] = $c;
        $totalSum += (float)($c['final_cost'] ?? 0);
    }
}
if (empty($objects)) die('❌ Объекты не найдены. <a href="registry.php">Вернуться в реестр</a>');

// ========== ОБЩИЕ ПАРАМЕТРЫ ==========
$branchList = array_unique(array_filter(array_column($objects, 'branch')));
$branch = $branchList ? reset($branchList) : 'УПО';
$kpp = $kppByBranch[$branch] ?? '730045001';

$uniq = function($field) use ($objects) {
    $vals = array_unique(array_filter(array_column($objects, $field)));
    return count($vals) === 1 ? reset($vals) : '';
};
$docNumber  = $uniq('act_number');
$docDateRaw = $uniq('act_date') ?: date('d.m.Y');
$periodFrom = $uniq('work_period_from');
$periodTo   = $uniq('work_period_to');

$checkers = [
    'БПО' => ['Заместитель главного инженера-начальник ПТО БПО ПАО «Россети Волга»', 'А.А Вечканов'],
    'ЦПО' => ["Начальник ОКС\nЦПО ПАО «Россети Волга» -«Ульяновские РС»", 'Д.В. Трофимов'],
    'УПО' => ['Начальник ОКП филиала ПАО «Россети Волга» -«Ульяновские РС»', 'Г.М. Плиско'],
    'ДПО' => ["Ведущий специалист\nДПО филиала ПАО «Россети Волга» -«Ульяновские РС»", 'Т.Н. Вершинина'],
    'ЮПО' => ['Заместитель директора ЮПО ПАО «Россети Волга» -«Ульяновские РС»', 'А.В. Бакулин'],
];
[$checkerPos, $checkerName] = $checkers[$branch] ?? $checkers['УПО'];

// ========== СЛУЖЕБНЫЕ ФУНКЦИИ ==========
function dateRuWords(string $dmy): string {
    $months = ['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
    if (!preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', trim($dmy), $m)) return $dmy;
    return (int)$m[1] . ' ' . $months[(int)$m[2] - 1] . ' ' . $m[3] . 'г.';
}
function triadToWords(int $t, bool $fem): string {
    $units = [['','один','два','три','четыре','пять','шесть','семь','восемь','девять'],
              ['','одна','две','три','четыре','пять','шесть','семь','восемь','девять']];
    $teens = ['десять','одиннадцать','двенадцать','тринадцать','четырнадцать','пятнадцать','шестнадцать','семнадцать','восемнадцать','девятнадцать'];
    $tens  = ['','десять','двадцать','тридцать','сорок','пятьдесят','шестьдесят','семьдесят','восемьдесят','девяносто'];
    $hund  = ['','сто','двести','триста','четыреста','пятьсот','шестьсот','семьсот','восемьсот','девятьсот'];
    $out = [];
    $h = intdiv($t, 100); $rest = $t % 100;
    if ($h) $out[] = $hund[$h];
    if ($rest >= 10 && $rest < 20) $out[] = $teens[$rest - 10];
    else {
        $d = intdiv($rest, 10); $e = $rest % 10;
        if ($d) $out[] = $tens[$d];
        if ($e) $out[] = $units[$fem ? 1 : 0][$e];
    }
    return trim(implode(' ', $out));
}
function plural(int $n, array $f): string {
    $n = abs($n) % 100; $d = $n % 10;
    if ($n > 10 && $n < 20) return $f[2];
    if ($d > 1 && $d < 5) return $f[1];
    if ($d == 1) return $f[0];
    return $f[2];
}
function sumToWordsLine(float $sum): string {
    $rub = (int)floor($sum + 0.001);
    $kop = (int)round(($sum - floor($sum)) * 100);
    $groups = [
        [1000000000, ['миллиард','миллиарда','миллиардов'], false],
        [1000000,    ['миллион','миллиона','миллионов'],   false],
        [1000,       ['тысяча','тысячи','тысяч'],          true],
    ];
    $rest = $rub; $words = [];
    foreach ($groups as $g) {
        $cnt = intdiv($rest, $g[0]); $rest %= $g[0];
        if ($cnt) {
            $w = triadToWords($cnt, $g[2]);
            if ($w !== '') $words[] = $w;
            $words[] = plural($cnt, $g[1]);
        }
    }
    $w = triadToWords($rest, false);
    if ($w !== '') $words[] = $w;
    if (empty($words)) $words[] = 'ноль';
    return number_format($rub, 0, ' ', ' ') . ' (' . implode(' ', $words) . ') '
         . plural($rub, ['рубль','рубля','рублей']) . ' ' . $kop . ' '
         . plural($kop, ['копейка','копейки','копеек']);
}

try {
    // ========== КНИГА, СТИЛИ, ПЕЧАТЬ A4 ==========
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle($type === 'act' ? 'Акт' : 'Счет');
    $spreadsheet->getDefaultStyle()->getFont()->setName('Times New Roman')->setSize(12);

    $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
    $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
    $sheet->getPageSetup()->setFitToWidth(1);
    $sheet->getPageSetup()->setFitToHeight(0);
    $sheet->getPageMargins()->setTop(0.8)->setBottom(0.8)->setLeft(1.2)->setRight(0.8);

    $borderAll = ['allBorders' => ['borderStyle' => Border::BORDER_THIN]];
    $center    = ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true];
    $wrapTop   = ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true];
    $moneyFmt  = '#,##0.00';

    $row = 1;

    if ($type === 'act') {
        // ================= АКТ =================
        $sheet->mergeCells("A{$row}:H{$row}");
        $sheet->setCellValue("A{$row}", 'АКТ');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;
        $sheet->mergeCells("A{$row}:H{$row}");
        $sheet->setCellValue("A{$row}", 'сдачи - приемки выполненных работ');
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;
        $sheet->mergeCells("A{$row}:H{$row}");
        $sheet->setCellValue("A{$row}", '№' . ($docNumber ?: '____') . ' От ' . dateRuWords($docDateRaw));
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $row++;

        $sheet->mergeCells("A{$row}:H{$row}");
        $sheet->setCellValue("A{$row}",
            'Заказчик Публичное акционерное общество «Россети Волга» (ПАО «Россети Волга»), в лице директора филиала ПАО «Россети Волга» -«Ульяновские РС» Анисимовича Сергея Яковлевича, действующего на основании доверенности Д/26-326 от 12.05.2026, с одной стороны, и исполнитель Общество с ограниченной ответственностью «Техинвестсервис» (ООО «Техинвестсервис»), в лице директора Чумаровой Татьяны Александровны, действующего на основании Устава и выписки из единого реестра сведений о членах саморегулируемых организаций в области инженерных изысканий и в области архитектурно-строительного проектирования и их обязательствах Ассоциации Саморегулируемой организации "Межрегионизыскания" (СРО-И-035-26102012) №2123006662-202604021523 от 02.04.2026 г, с другой стороны, составили настоящий акт о следующем:');
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_JUSTIFY)->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
        $sheet->getRowDimension($row)->setRowHeight(110);
        $row++;

        // ВАЖНО: createTextRun (не createText!) — только у Run есть getFont()
        $rt = new RichText();
        $rt->createText('«Исполнителем» выполнены работы по договору  (оказаны услуги)  ');
        $run = $rt->createTextRun('от 11 августа 2026г.  № 2670-003648');
        $run->getFont()->setUnderline(Font::UNDERLINE_SINGLE);
        $sheet->mergeCells("A{$row}:H{$row}");
        $sheet->setCellValue("A{$row}", $rt);
        $sheet->getStyle("A{$row}")->getAlignment()->setWrapText(true);
        $row++;

        if ($periodFrom || $periodTo) {
            $sheet->mergeCells("A{$row}:H{$row}");
            $sheet->setCellValue("A{$row}", "В период с {$periodFrom} по {$periodTo}");
            $row++;
        }

        $headers = ['№ п.п.', 'Содержание работ (услуг)', 'Ед. измерени я', 'Коли чество', 'Цена (тариф), руб.', 'Сумма, руб.', 'НДС руб', 'Всего с НДС, руб.'];
        foreach ($headers as $i => $h) {
            $cell = chr(65 + $i) . $row;
            $sheet->setCellValue($cell, $h);
            $sheet->getStyle($cell)->getAlignment()->applyFromArray($center);
            $sheet->getStyle($cell)->getBorders()->applyFromArray($borderAll);
        }
        $sheet->getRowDimension($row)->setRowHeight(30);
        $row++;

        $n = 1;
        foreach ($objects as $o) {
            $cost = (float)($o['final_cost'] ?? 0);
            $vals = [$n, $WORK_PREFIX . ($o['description'] ?? ''), '', '', '', $cost, 'НДС не облагается', $cost];
            foreach ($vals as $i => $v) {
                $cell = chr(65 + $i) . $row;
                $sheet->setCellValue($cell, $v);
                $sheet->getStyle($cell)->getBorders()->applyFromArray($borderAll);
                if ($i === 1) $sheet->getStyle($cell)->getAlignment()->applyFromArray($wrapTop);
                elseif ($i === 6) $sheet->getStyle($cell)->getAlignment()->applyFromArray($center);
                else $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            }
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode($moneyFmt);
            $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode($moneyFmt);
            $row++; $n++;
        }

        $sheet->mergeCells("B{$row}:E{$row}");
        $sheet->setCellValue("B{$row}", 'ИТОГО:');
        $sheet->setCellValue("F{$row}", $totalSum);
        $sheet->setCellValue("G{$row}", '-');
        $sheet->setCellValue("H{$row}", $totalSum);
        for ($i = 0; $i < 8; $i++) $sheet->getStyle(chr(65 + $i) . $row)->getBorders()->applyFromArray($borderAll);
        $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode($moneyFmt);
        $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode($moneyFmt);
        $row += 2;

        $sheet->mergeCells("A{$row}:H{$row}");
        $sheet->setCellValue("A{$row}", 'С надлежащим качеством и в полном объеме на общую сумму ' . sumToWordsLine($totalSum));
        $sheet->getStyle("A{$row}")->getAlignment()->setWrapText(true);
        $sheet->getRowDimension($row)->setRowHeight(30);
        $row += 2;

        // Подписи: каждый реквизит на своей строке
        $sheet->setCellValue("B{$row}", 'Работу сдал:');
        $sheet->mergeCells("C{$row}:E{$row}"); $sheet->setCellValue("C{$row}", "Директор {$executor}");
        $sheet->mergeCells("F{$row}:G{$row}"); $sheet->setCellValue("F{$row}", '______________');
        $sheet->setCellValue("H{$row}", "/ {$execDirector} /");
        $row++;
        $sheet->setCellValue("B{$row}", 'Работу принял:');
        $sheet->mergeCells("C{$row}:E{$row}"); $sheet->setCellValue("C{$row}", 'Директор филиала ПАО «Россети Волга» -«Ульяновские РС»');
        $sheet->mergeCells("F{$row}:G{$row}"); $sheet->setCellValue("F{$row}", '______________');
        $sheet->setCellValue("H{$row}", '/ Анисимович С.Я. /');
        $row++;
        $sheet->setCellValue("B{$row}", 'м.п.');
        $sheet->mergeCells("F{$row}:G{$row}"); $sheet->setCellValue("F{$row}", 'м.п.');
        $row += 2;

        $sheet->setCellValue("B{$row}", "Полноту и правильность\nоформления акта проверил");
        $sheet->getStyle("B{$row}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->mergeCells("C{$row}:E{$row}"); $sheet->setCellValue("C{$row}", $checkerPos);
        $sheet->getStyle("C{$row}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->mergeCells("F{$row}:G{$row}"); $sheet->setCellValue("F{$row}", '');
        $sheet->setCellValue("H{$row}", $checkerName);
        $row++;
        $sheet->mergeCells("C{$row}:E{$row}"); $sheet->setCellValue("C{$row}", '(должность)');
        $sheet->mergeCells("F{$row}:G{$row}"); $sheet->setCellValue("F{$row}", '(подпись)');
        $sheet->setCellValue("H{$row}", '(расшифровка подписи)');
        $row += 2;

        $sheet->setCellValue("B{$row}", 'Акт составил');
        $sheet->mergeCells("C{$row}:E{$row}"); $sheet->setCellValue("C{$row}", "Бухгалтер {$executor}");
        $sheet->mergeCells("F{$row}:G{$row}"); $sheet->setCellValue("F{$row}", '');
        $sheet->setCellValue("H{$row}", $accountant);
        $row++;
        $sheet->mergeCells("C{$row}:E{$row}"); $sheet->setCellValue("C{$row}", '(должность)');
        $sheet->mergeCells("F{$row}:G{$row}"); $sheet->setCellValue("F{$row}", '(подпись)');
        $sheet->setCellValue("H{$row}", '(расшифровка подписи)');

        $widths = ['A' => 5, 'B' => 42, 'C' => 9, 'D' => 9, 'E' => 11, 'F' => 12, 'G' => 13, 'H' => 14];
        $filename = 'Akt_' . $branch . '_' . ($docNumber ?: date('Ymd')) . '.xlsx';

    } else {
        // ================= СЧЕТ =================
        $sheet->setCellValue("A{$row}", 'СЧЕТ №' . ($docNumber ?: '____') . ' от ' . dateRuWords($docDateRaw));
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $row++;
        $sheet->setCellValue("A{$row}", "Поставщик: {$executor}"); $row++;
        $sheet->setCellValue("A{$row}", "Адрес {$execAddress}"); $row++;
        $sheet->setCellValue("A{$row}", "ИНН/КПП {$execInnKpp}"); $row++;
        $sheet->setCellValue("A{$row}", $execBank); $row++;
        $sheet->setCellValue("A{$row}", $execBik); $row++;
        $row++;
        $sheet->setCellValue("A{$row}", "Покупатель {$customerFull}"); $row++;
        $sheet->setCellValue("A{$row}", "Адрес {$customerAddr}"); $row++;
        $sheet->setCellValue("A{$row}", "ИНН/КПП {$customerInn}/{$kpp}"); $row++;
        $row++;

        $headers = [
            'Наименование товара (описание выполненных работ, оказанных услуг)',
            'Единица измерения', 'Количество', 'Цена (тариф) за единицу',
            'Стоимость товаров (работ, услуг) всего без НДС, руб. коп',
            'Ставка НДС, %', 'Сумма НДС, руб.коп.',
            'Стоимость товаров (работ, услуг) всего с учетом НДС, руб. коп.',
        ];
        foreach ($headers as $i => $h) {
            $cell = chr(65 + $i) . $row;
            $sheet->setCellValue($cell, $h);
            $sheet->getStyle($cell)->getAlignment()->applyFromArray($center);
            $sheet->getStyle($cell)->getBorders()->applyFromArray($borderAll);
        }
        $sheet->getRowDimension($row)->setRowHeight(45);
        $row++;

        for ($i = 0; $i < 8; $i++) {
            $cell = chr(65 + $i) . $row;
            $sheet->setCellValue($cell, $i + 1);
            $sheet->getStyle($cell)->getAlignment()->applyFromArray($center);
            $sheet->getStyle($cell)->getBorders()->applyFromArray($borderAll);
        }
        $row++;

        $vals = [$INVOICE_ITEM_NAME, 'усл. ед.', 1, $totalSum, $totalSum, 'Без НДС', '—', $totalSum];
        foreach ($vals as $i => $v) {
            $cell = chr(65 + $i) . $row;
            $sheet->setCellValue($cell, $v);
            $sheet->getStyle($cell)->getBorders()->applyFromArray($borderAll);
            $sheet->getStyle($cell)->getAlignment()->applyFromArray($i === 0 ? $wrapTop : $center);
        }
        $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode($moneyFmt);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($moneyFmt);
        $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode($moneyFmt);
        $row++;

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'Итого:');
        $sheet->setCellValue("E{$row}", $totalSum);
        $sheet->setCellValue("H{$row}", $totalSum);
        for ($i = 0; $i < 8; $i++) $sheet->getStyle(chr(65 + $i) . $row)->getBorders()->applyFromArray($borderAll);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($moneyFmt);
        $sheet->getStyle("H{$row}")->getNumberFormat()->setFormatCode($moneyFmt);
        $row += 2;

        $sheet->mergeCells("A{$row}:H{$row}");
        $sheet->setCellValue("A{$row}", 'Всего к оплате: ' . sumToWordsLine($totalSum));
        $sheet->getStyle("A{$row}")->getAlignment()->setWrapText(true);
        $sheet->getRowDimension($row)->setRowHeight(30);
        $row++;
        $sheet->mergeCells("A{$row}:H{$row}");
        $sheet->setCellValue("A{$row}", 'НДС не облагается.');
        $row += 2;

        $sheet->mergeCells("A{$row}:D{$row}"); $sheet->setCellValue("A{$row}", "Директор {$executor}");
        $sheet->mergeCells("E{$row}:F{$row}"); $sheet->setCellValue("E{$row}", '______________');
        $sheet->mergeCells("G{$row}:H{$row}"); $sheet->setCellValue("G{$row}", "/ {$execDirector} /");
        $row++;
        $sheet->mergeCells("A{$row}:D{$row}"); $sheet->setCellValue("A{$row}", 'Бухгалтер');
        $sheet->mergeCells("E{$row}:F{$row}"); $sheet->setCellValue("E{$row}", '______________');
        $sheet->mergeCells("G{$row}:H{$row}"); $sheet->setCellValue("G{$row}", "/ {$accountant} /");
        $row++;
        $sheet->setCellValue("A{$row}", 'м.п.');

        $widths = ['A' => 50, 'B' => 12, 'C' => 10, 'D' => 14, 'E' => 18, 'F' => 10, 'G' => 12, 'H' => 18];
        $filename = 'Schet_' . $branch . '_' . ($docNumber ?: date('Ymd')) . '.xlsx';
    }

    foreach ($widths as $col => $w) $sheet->getColumnDimension($col)->setWidth($w);

    // ========== ОТДАЧА ФАЙЛА ==========
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
    exit;

} catch (Throwable $e) {
    // Вместо 500-й лисички — понятный текст ошибки
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/plain; charset=utf-8');
    http_response_code(500);
    echo "Ошибка генерации документа:\n" . $e->getMessage() . "\nФайл: " . $e->getFile() . ":" . $e->getLine();
    exit;
}