<?php
/**
 * Универсальный фикс: нормализация ключей + удаление пустых + создание 6 объектов из актов
 */
ini_set('display_errors', 1);
error_reporting(E_ALL);

$jsonFile = __DIR__ . '/data/registry.json';
echo "=== Универсальный фикс реестра ===\n";

$data = json_decode(file_get_contents($jsonFile), true);
if (!is_array($data)) die("❌ JSON битый\n");
echo "Записей до: " . count($data) . "\n";

// 1. Нормализация ключей и значений
$clean = [];
foreach ($data as $row) {
    $newRow = [];
    foreach ($row as $k => $v) {
        $newKey = trim($k);
        $newVal = is_string($v) ? trim($v) : $v;
        $newRow[$newKey] = $newVal;
    }
    $clean[] = $newRow;
}
echo "✔ Ключи нормализованы\n";

// 2. Удаление пустых записей
$filtered = [];
$removed = 0;
foreach ($clean as $row) {
    $id = $row['id'] ?? '';
    $desc = $row['description'] ?? '';
    if ($id === '' && $desc === '') {
        $removed++;
        continue;
    }
    $filtered[] = $row;
}
echo "Удалено пустых: $removed\n";

// 3. Создание 6 объектов из актов (если ещё нет)
$acts = [
    '228' => ['date'=>'28.09.2026','from'=>'14.09.2026','to'=>'28.09.2026','month'=>'Сентябрь'],
    '269' => ['date'=>'19.11.2026','from'=>'05.11.2026','to'=>'19.11.2026','month'=>'Ноябрь'],
    '270' => ['date'=>'19.11.2026','from'=>'05.11.2026','to'=>'19.11.2026','month'=>'Ноябрь'],
];
$newObjects = [
    ['act'=>'228','branch'=>'УПО','cost'=>'24916.69','ha'=>'0.1','type'=>'geo_2_built','est'=>'Смета № 4','cp'=>'ОГКП Агентство стратегического консалтинга','desc'=>'Строительство отпайки от ВЛ-0,4 кВ № 2 ТП № 4198 ВЛ-10 кВ № 13 ПС Языково с установкой узла учета в с. Теньковка (ОГКП Агентство стратегического консалтинга)'],
    ['act'=>'269','branch'=>'УПО','cost'=>'33715.41','ha'=>'1.3','type'=>'geo_1_unbuilt','est'=>'Смета № 1','cp'=>'Зайцева С.В.','desc'=>'Строительство ВЛ-0,4 кВ от ТП № 2396 ВЛ-10 кВ № 3 ПС Б.Нагаткино с установкой узла учета в с. Большое Нагаткино (Зайцева С.В.)'],
    ['act'=>'269','branch'=>'УПО','cost'=>'38077.41','ha'=>'1.7','type'=>'geo_1_unbuilt','est'=>'Смета № 1','cp'=>'Бабскова Н.М.','desc'=>'Строительство отпайки от ВЛ-0,4 кВ № 1 ТП № 1034 ВЛ-10 кВ № 24 ПС Ишеевка с установкой узла учета в снт Березка (Бабскова Н.М.)'],
    ['act'=>'269','branch'=>'УПО','cost'=>'43035.45','ha'=>'1.3','type'=>'geo_2_unbuilt','est'=>'Смета № 3','cp'=>'Зейнетдинов Р.А.','desc'=>'Строительство ВЛ-0,4 кВ от ТП № 2396 ВЛ-10 кВ № 3 ПС Б.Нагаткино с установкой узла учета в с. Большое Нагаткино (Зейнетдинов Р.А.)'],
    ['act'=>'270','branch'=>'ДПО','cost'=>'51140.46','ha'=>'0.8','type'=>'geo_2_built','est'=>'Смета № 4','cp'=>'ООО «Сантерра-Агро»','desc'=>'Строительство отпайки от ВЛ-0,4 кВ № 2 ТП №3088/160 кВА ВЛ-10 кВ № 7 ПС 35 кВ Большая Кандала с установкой узла учета в с. Большая Кандала (ООО «Сантерра-Агро»)'],
    ['act'=>'270','branch'=>'ДПО','cost'=>'39901.70','ha'=>'0.5','type'=>'geo_2_built','est'=>'Смета № 4','cp'=>'АО «Почта России»','desc'=>'Строительство отпайки от ВЛ 0,4 кВ № 1 ЗТП № 1517/400 ВЛ 10 кВ № 2 ПС 110 кВ Тиинск с установкой узла учета в с. Тиинск (АО «Почта России»)'],
];

$maxNum = 0;
$descIndex = [];
foreach ($filtered as $row) {
    if (preg_match('/^TIS-(\d+)$/', $row['id'] ?? '', $m)) $maxNum = max($maxNum, (int)$m[1]);
    $d = preg_replace('/\s+/u', ' ', trim($row['description'] ?? ''));
    if ($d !== '') $descIndex[$d] = true;
}

$added = 0;
foreach ($newObjects as $n) {
    $d = preg_replace('/\s+/u', ' ', trim($n['desc']));
    if (isset($descIndex[$d])) { echo "⏭️  Уже есть: {$n['cp']}\n"; continue; }
    $maxNum++;
    $a = $acts[$n['act']];
    $base = [
        'id' => 'TIS-' . str_pad((string)$maxNum, 3, '0', STR_PAD_LEFT),
        'month' => $a['month'], 'status' => '', 'seq_number' => '',
        'object_name' => mb_substr($n['desc'], 0, 100), 'description' => $n['desc'],
        'branch' => $n['branch'], 'parameters' => '', 'contract_number' => '', 'contract_date' => '',
        'address' => '', 'cadastral_number' => '', 'coordinating_org' => '', 'surveyor' => '',
        'execution_status' => 'вып', 'area' => '', 'estimate_cost' => '', 'final_cost' => $n['cost'],
        'act_number' => $n['act'], 'act_date' => $a['date'], 'estimate_name' => $n['est'],
        'counterparty_name' => $n['cp'], 'contract_full' => '',
        'work_period_from' => $a['from'], 'work_period_to' => $a['to'],
        'estimate_type' => $n['type'], 'area_ha' => $n['ha'], 'agreement_cost' => '21451',
        'pto_approver' => 'Г.М. Плиско', 'client_approver' => 'С.Я. Анисимович',
    ];
    $filtered[] = $base;
    $descIndex[$d] = true;
    $added++;
    printf("➕ %s | %10.2f руб | %s\n", $base['id'], (float)$n['cost'], $n['cp']);
}

// Сохранение
copy($jsonFile, $jsonFile . '.bak_' . date('Ymd_His'));
file_put_contents($jsonFile, json_encode($filtered, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

echo "\n---------- СТАТИСТИКА ----------\n";
echo "Записей после: " . count($filtered) . "\n";
echo "Удалено пустых: $removed\n";
echo "Создано карточек: $added\n";
echo "💾 Файл сохранен: $jsonFile\n";
echo "\n✅ Готово. Обновите registry.php в браузере.\n";
echo "Нажмите Enter для выхода...\n";
if (PHP_SAPI === 'cli') fgets(STDIN);