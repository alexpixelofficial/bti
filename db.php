<?php
// db.php - Движок для работы с JSON-базой

define('DATA_DIR', __DIR__ . '/data/');

// Создаем папку data, если её нет
if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0777, true);
}

/**
 * Получение данных из JSON файла
 */
function get_data($filename) {
    $path = DATA_DIR . $filename;
    if (!file_exists($path)) {
        return [];
    }
    $content = file_get_contents($path);
    return json_decode($content, true) ?: [];
}

/**
 * Сохранение данных в JSON файл
 */
function save_data($filename, $data) {
    $path = DATA_DIR . $filename;
    file_put_contents(
        $path, 
        json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        LOCK_EX
    );
}

/**
 * Инициализация базовых данных (заполняется один раз при первом запуске)
 */
function init_default_data() {
    // Наши реквизиты (из файла Акты август БПО.xlsx)
    if (!file_exists(DATA_DIR . 'company.json')) {
        $company = [
            'name_short' => 'ООО «Техинвестсервис»',
            'name_full' => 'Общество с ограниченной ответственностью «Техинвестсервис»',
            'inn' => '2123006662',
            'kpp' => '212301001',
            'address' => '429330, Чувашская Республика-Чувашия, г Канаш, ул Пушкина, д. 14 оф.3',
            'bank_account' => '40702810875000009662',
            'bank_name' => 'Кировское отделение № 8612 ПАО СБЕРБАНК г. Киров',
            'bik' => '043304609',
            'corr_account' => '30101810500000000609',
            'director' => 'Чумарова Татьяна Александровна',
            'director_short' => 'Т.А. Чумарова',
            'accountant' => 'Михайлова М.Н.'
        ];
        save_data('company.json', $company);
    }

    // Пустые массивы для реестра и контрагентов, если их нет
    if (!file_exists(DATA_DIR . 'registry.json')) save_data('registry.json', []);
    if (!file_exists(DATA_DIR . 'counterparties.json')) save_data('counterparties.json', []);
}

// Запускаем инициализацию при подключении
init_default_data();
?>