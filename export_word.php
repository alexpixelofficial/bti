<?php
require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;

$file = __DIR__ . '/data.json';
if (!file_exists($file)) {
    die('Сначала сохраните данные на главной странице (index.php).');
}

$data = json_decode(file_get_contents($file), true);
$columns = $data['columns'] ?? [];
$rows    = $data['rows'] ?? [];

$phpWord = new PhpWord();
$section = $phpWord->addSection();

// Заголовок документа
$section->addTitle('Отчет по данным', 1);
$section->addText('Дата формирования: ' . date('d.m.Y H:i'), ['size' => 10]);
$section->addTextBreak(1);

// Стиль таблицы
$phpWord->addTableStyle('myTable', [
    'borderSize' => 6,
    'borderColor' => '666666',
    'cellMargin' => 80,
]);

$table = $section->addTable('myTable');

// Шапка
$table->addRow();
foreach ($columns as $header) {
    $table->addCell(3000, ['bgColor' => 'DDDDDD'])
          ->addText($header, ['bold' => true, 'size' => 11]);
}

// Строки данных
foreach ($rows as $row) {
    $table->addRow();
    foreach ($columns as $key) {
        $table->addCell(3000)->addText($row[$key] ?? '', ['size' => 11]);
    }
}

// Отдаём файл как docx
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="data.docx"');
header('Cache-Control: max-age=0');

$writer = IOFactory::createWriter($phpWord, 'Word2007');
$writer->save('php://output');
exit;