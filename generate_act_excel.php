<?php
require_once 'vendor/autoload.php'; // Подключаем PhpSpreadsheet
require_once 'db.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

// Получаем данные из формы
$branch = $_POST['branch'] ?? '';
$date_from = $_POST['date_from'] ?? date('d.m.Y');
$date_to = $_POST['date_to'] ?? date('d.m.Y');
$signer_director = $_POST['signer_director'] ?? 'Чумарова Татьяна Александровна';
$signer_client = $_POST['signer_client'] ?? 'Анисимович Сергей Яковлевич';
$signer_checker = $_POST['signer_checker'] ?? ''; // Например, Плиско или Трофимов
$selected_ids = $_POST['selected_ids'] ?? [];

if (empty($selected_ids)) {
    die('Выберите хотя бы один объект для формирования акта.');
}

// Загружаем реестр
$registry = get_data('registry.json');
$objects = [];
$total_sum = 0;

foreach ($registry as $obj) {
    $id = trim($obj['id '] ?? $obj['id'] ?? '');
    if (in_array($id, $selected_ids)) {
        // Нормализуем данные
        $clean_obj = array_map(fn($v) => is_string($v) ? trim($v) : $v, $obj);
        
        // Фильтр по филиалу (если указан)
        if ($branch && $clean_obj['branch'] !== $branch) continue;
        
        $objects[] = $clean_obj;
        $total_sum += (float)($clean_obj['final_cost'] ?? 0);
    }
}

if (empty($objects)) {
    die('Нет объектов для формирования акта.');
}

// Создаем новый Excel
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Акт');

// --- ШАПКА АКТА ---
$sheet->mergeCells('A1:H1');
$sheet->setCellValue('A1', 'АКТ сдачи-приемки выполненных работ');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->mergeCells('A2:H2');
$act_number = date('YmdHis'); // Временный номер, можно заменить на автоинкремент
$sheet->setCellValue('A2', "№ {$act_number} от " . date('d.m.Y'));
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Реквизиты сторон
$sheet->mergeCells('A4:H4');
$sheet->setCellValue('A4', 'Заказчик: Публичное акционерное общество «Россети Волга» (ПАО «Россети Волга»), в лице директора филиала ПАО «Россети Волга» - «Ульяновские РС» ' . $signer_client . ', действующего на основании доверенности, с одной стороны, и исполнитель Общество с ограниченной ответственностью «Техинвестсервис» (ООО «Техинвестсервис»), в лице директора ' . $signer_director . ', действующего на основании Устава, с другой стороны, составили настоящий акт о следующем:');
$sheet->getStyle('A4')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
$sheet->getRowDimension(4)->setRowHeight(60);

$sheet->mergeCells('A5:H5');
$sheet->setCellValue('A5', '«Исполнителем» выполнены работы по договору (оказаны услуги) от 11 августа 2026г. № 2670-003648');
$sheet->getStyle('A5')->getFont()->setItalic(true);

// --- ТАБЛИЦА ОБЪЕКТОВ ---
$headers = ['№ п/п', 'Содержание работ (услуг)', 'Ед. измерения', 'Количество', 'Цена (тариф), руб.', 'Сумма, руб.', 'НДС руб', 'Всего с НДС, руб.'];
$col = 'A';
foreach ($headers as $header) {
    $sheet->setCellValue($col . '7', $header);
    $sheet->getStyle($col . '7')->getFont()->setBold(true);
    $sheet->getStyle($col . '7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
    $sheet->getStyle($col . '7')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    $col++;
}

$row_num = 8;
$item_num = 1;
foreach ($objects as $obj) {
    $desc = $obj['description'] ?? '';
    $cost = (float)($obj['final_cost'] ?? 0);
    
    $sheet->setCellValueExplicit('A' . $row_num, $item_num, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
    $sheet->setCellValue('B' . $row_num, $desc);
    $sheet->setCellValue('C' . $row_num, ''); // Ед. изм.
    $sheet->setCellValue('D' . $row_num, ''); // Количество
    $sheet->setCellValue('E' . $row_num, ''); // Цена
    $sheet->setCellValueExplicit('F' . $row_num, $cost, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
    $sheet->setCellValue('G' . $row_num, 'НДС не облагается');
    $sheet->setCellValueExplicit('H' . $row_num, $cost, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
    
    // Стилизация строки
    foreach (range('A', 'H') as $col_letter) {
        $cell = $col_letter . $row_num;
        $sheet->getStyle($cell)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle($cell)->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
    }
    $sheet->getStyle('A' . $row_num)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('F' . $row_num)->getNumberFormat()->setFormatCode('#,##0.00');
    $sheet->getStyle('H' . $row_num)->getNumberFormat()->setFormatCode('#,##0.00');
    
    $row_num++;
    $item_num++;
}

// ИТОГО
$sheet->mergeCells('A' . $row_num . ':E' . $row_num);
$sheet->setCellValue('A' . $row_num, 'ИТОГО:');
$sheet->getStyle('A' . $row_num)->getFont()->setBold(true);
$sheet->getStyle('A' . $row_num)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

$sheet->setCellValueExplicit('F' . $row_num, $total_sum, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);
$sheet->setCellValue('G' . $row_num, 'НДС не облагается');
$sheet->setCellValueExplicit('H' . $row_num, $total_sum, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC);

foreach (range('A', 'H') as $col_letter) {
    $cell = $col_letter . $row_num;
    $sheet->getStyle($cell)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    $sheet->getStyle($cell)->getFont()->setBold(true);
}
$sheet->getStyle('F' . $row_num)->getNumberFormat()->setFormatCode('#,##0.00');
$sheet->getStyle('H' . $row_num)->getNumberFormat()->setFormatCode('#,##0.00');

$row_num++;

// Период и сумма прописью
$sheet->mergeCells('A' . $row_num . ':H' . $row_num);
$sheet->setCellValue('A' . $row_num, "В период с {$date_from} по {$date_to}");
$sheet->getStyle('A' . $row_num)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$row_num++;
$sheet->mergeCells('A' . $row_num . ':H' . $row_num);
// Простая функция для суммы прописью (можно заменить на полноценную библиотеку)
$sum_text = number_format($total_sum, 2, '.', ' ') . ' руб.'; 
$sheet->setCellValue('A' . $row_num, "С надлежащим качеством и в полном объеме на общую сумму {$sum_text}");
$sheet->getStyle('A' . $row_num)->getAlignment()->setWrapText(true);
$sheet->getRowDimension($row_num)->setRowHeight(30);

$row_num += 2;

// --- ПОДПИСИ ---
$sheet->mergeCells('A' . $row_num . ':D' . $row_num);
$sheet->setCellValue('A' . $row_num, 'Работу сдал: Директор ООО «Техинвестсервис» _______________ / ' . $signer_director . ' /');
$sheet->mergeCells('E' . $row_num . ':H' . $row_num);
$sheet->setCellValue('E' . $row_num, 'Работу принял: Директор филиала ПАО «Россети Волга» - «Ульяновские РС» _______________ / ' . $signer_client . ' /');

$row_num += 2;
$sheet->mergeCells('A' . $row_num . ':D' . $row_num);
$sheet->setCellValue('A' . $row_num, 'м.п.');
$sheet->mergeCells('E' . $row_num . ':H' . $row_num);
$sheet->setCellValue('E' . $row_num, 'м.п.');

if ($signer_checker) {
    $row_num += 2;
    $sheet->mergeCells('A' . $row_num . ':H' . $row_num);
    $sheet->setCellValue('A' . $row_num, 'Полноту и правильность оформления акта проверил: _______________ / ' . $signer_checker . ' /');
}

// Настройка ширины колонок
$sheet->getColumnDimension('A')->setWidth(8);
$sheet->getColumnDimension('B')->setWidth(60);
$sheet->getColumnDimension('C')->setWidth(12);
$sheet->getColumnDimension('D')->setWidth(12);
$sheet->getColumnDimension('E')->setWidth(15);
$sheet->getColumnDimension('F')->setWidth(15);
$sheet->getColumnDimension('G')->setWidth(18);
$sheet->getColumnDimension('H')->setWidth(18);

// Сохранение и отдача файла
$filename = 'Act_' . $branch . '_' . date('Ymd_His') . '.xlsx';
$temp_file = sys_get_temp_dir() . '/' . $filename;

$writer = new Xlsx($spreadsheet);
$writer->save($temp_file);

// Заголовки для скачивания
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

readfile($temp_file);
unlink($temp_file); // Удаляем временный файл
exit;