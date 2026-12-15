<?php
require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$file = __DIR__ . '/data.json';
if (!file_exists($file)) {
    die('Сначала сохраните данные на главной странице (index.php).');
}

$data = json_decode(file_get_contents($file), true);
$columns = $data['columns'] ?? [];
$rows    = $data['rows'] ?? [];

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Данные');

// Заголовки
$col = 1;
foreach ($columns as $header) {
    $sheet->setCellValue([$col, 1], $header);
    $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
    $col++;
}

// Строки данных
$r = 2;
foreach ($rows as $row) {
    $c = 1;
    foreach ($columns as $key) {
        $sheet->setCellValue([$c, $r], $row[$key] ?? '');
        $c++;
    }
    $r++;
}

$lastCol = Coordinate::stringFromColumnIndex(count($columns));
$lastRow = $r - 1;

// Оформление шапки
$sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
$sheet->getStyle("A1:{$lastCol}1")->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->getStartColor()->setRGB('DDDDDD');

// Границы вокруг всей таблицы
$sheet->getStyle("A1:{$lastCol}{$lastRow}")->getBorders()
    ->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

// Отдаём файл как xlsx
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="data.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;