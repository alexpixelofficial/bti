import json
import re
import os
import sys

# --- НАСТРОЙКИ ---
INPUT_JSON = 'registry.json'
OUTPUT_JSON = 'registry_updated_december.json'

# Данные из актов за декабрь 2026
ACTS_DATA = {
    "BPO_306": {
        "act_number": "306",
        "act_date": "23.12.2026",
        "contract_ref": "2670-003648",
        "items": [
            ("ТП №П10-78", "Строительство отпайки от ВЛ-0,4 кВ №4 ТП №П10-78 ВЛ-10 кВ №10 ПС 110 кВ «ПОШ» с установкой узла учета в г.Инза (Козырев М.П.)", 78996.61),
            ("ТП №Куз15-26", "Строительство отпайки от ВЛ-0,4 кВ №4 ТП №Куз15-26 ВЛ-10 кВ №15 ПС 35 кВ «Кузоватово» с установкой узла учета в р.п.Кузоватово (Булин В.О.)", 66345.25),
            ("ТП №Ж18-02", "Строительство отпайки от ВЛ-0,4 кВ №2 ТП №Ж18-02 ВЛ-10 кВ №18 ПС 35 кВ «Жадовка» с установкой узла учета в с.Румянцево (АО «Почта России»)", 60019.56),
            ("ТП №Сп7-14", "Строительство отпайки от ВЛ-0,4 кВ №2 ТП №Сп7-14 ВЛ-10 кВ №7 ПС 35 кВ «Спешневка» с установкой узла учета в с.Екатериновка (ООО «Газпром газификация»)", 66345.25),
            ("ТП №Сп3-07", "Строительство отпайки от ВЛ-0,4 кВ №2 ТП №Сп3-07 ВЛ-10 кВ №3 ПС 35 кВ «Спешневка» с установкой узла учета в п.Первомайский (ООО «Газпром газификация»)", 53693.88),
            ("ТП №Сп1-01", "Строительство отпайки от ВЛ-0,4 кВ №2 ТП №Сп1-01 ВЛ-10 кВ №1 ПС 35 кВ «Спешневка» с установкой узла учета в с.Спешневка (ООО «Газпром газификация»)", 85322.30),
            ("ТП №Г9-10", "Строительство отпайки от ВЛ-0,4 кВ №1 ТП №Г9-10 ВЛ-10 кВ №9 ПС 35 кВ «Гимово» с установкой узла учета в с.Стоговка (ООО «Газпром газификация»)", 66345.25),
            ("ТП №Б17-11", "Строительство отпайки от ВЛ-0,4 кВ №4 ТП №Б17-11 ВЛ-10 кВ №17 ПС 110 кВ «Барыш тяговая» с установкой узла учета в г.Барыш (ИП Мирибян С.Л.)", 34716.82)
        ]
    },
    "DPO_305": {
        "act_number": "305",
        "act_date": "23.12.2026",
        "contract_ref": "2670-003648",
        "items": [
            ("ТП №2158", "Выполнение инженерных изысканий по объекту: Строительство отпайки от ВЛ 0,4 кВ № 5 ТП №2158 ВЛ 10 кВ № 8 ПС 110кВ Зенит с установкой узла учета в Чердаклинском районе (Валиуллов Марат Фанилович)", 24916.69)
        ]
    },
    "UPO_307": {
        "act_number": "307",
        "act_date": "23.12.2026",
        "contract_ref": "2670-003648",
        "items": [
            ("ТП № 17", "Строительство отпайки от ВЛ-0,4 кВ № 8 ТП № 17 ВЛ-10 кВ № 19 ПС Тереньга с установкой узла учета в р.п. Тереньга (Т2 Мобайл ООО)", 24916.69),
            ("ПС Бирючевская", "Установка ПКУ-10 с монтажом линейного разъединителя на ВЛ-10 кВ № 3 ПС Бирючевская в пос. Новая Бирючевка (ООО Агрофирма Абушаев)", 24916.69),
            ("ТП № 1762п", "Строительство отпайки от ВЛ-0,4 кВ № 4 ТП № 1762п ВЛ-6 кВ № 335 ПС Кременки с установкой узла учета в СНТ Поляна (Лазарева Н.С.)", 24916.69),
            ("ТП № 41", "Строительство ВЛ-0,4 кВ от ТП № 41 ВЛ-10 кВ № 5 ПС Сенгилей-Город с установкой узла учета в г.Сенгилей (ИП Мухитов М. А.)", 34716.82),
            ("ТП № 1741п", "Строительство отпайки от ВЛ-0,4 кВ № 2 ТП № 1741п ВЛ-10 кВ № 2 ПС Бирючевская с установкой узла учета в с. Лаишевка (Мошков Н. П.)", 23642.06),
            ("ТП № 13", "Строительство отпайки от ВЛ-0,4 кВ № 2 ТП № 13 ВЛ-6 кВ № 612 ПС Кременки с установкой узла учета в г. Новоульяновск (Кутяйкина О. Н.)", 24916.69),
            ("ТП № 48-н", "Строительство отпайки от ВЛ-0,4 кВ № 2 ТП № 48-н ВЛ-6 кВ № 507 ПС Кременки с установкой узла учета в г. Новоульяновск (Яшин Д. Ю.)", 39901.70),
            ("ТП № 32", "Строительство отпайки от ВЛ-0,4 кВ № 5 ТП № 32 ВЛ-10 кВ № 11 ПС Ишеевка с установкой узла учета в ст Юбилейный (Карелин В. В.)", 25665.94),
            ("ТП № 1034", "Строительство отпайки от ВЛ-0,4 кВ № 2 ТП № 1034 ВЛ-10 кВ № 24 ПС Ишеевка с установкой узла учета в ст Березка (Хайбуллаев Ш. Д.)", 24916.69),
            ("ТП № 1444п", "Строительство отпайки от ВЛ-0,4 кВ № 1 ТП № 1444п ВЛ-6 кВ № 13 ПС Гидронамыв с установкой узла учета в ст Залив-2 (Масин И. А.)", 24916.69),
            ("ТП № 1205", "Строительство отпайки от ВЛ-0,4 кВ № 2 ТП № 1205 ВЛ-6 кВ № 8 ПС Криуши с установкой узла учета в г. Новоульяновск (Краснобрыж Е. С.)", 33907.70),
            ("ТП № 6194", "Строительство отпайки от ВЛ-0,4 кВ № 3 ТП № 6194 ВЛ-10 кВ № 4 ПС Скугареевка с установкой узла учета в с. Солдатская Ташла (Сергеев М. А.)", 34282.32),
            ("ТП № 1282", "Строительство отпайки от ВЛ-0,4 кВ № 4 ТП № 1282 ВЛ-10 кВ № 3 ПС Б.Ключ с установкой узла учета в с. Белый Ключ (Заббаров А. Н.)", 36155.45),
            ("ТП № 36", "Строительство отпайки от ВЛ-0,4 кВ № 1 ТП № 36 ВЛ-10 кВ № 5 ПС Сенгилей-Город с установкой узла учета в г. Сенгилей (Вилкова Е.А.)", 116950.72),
            ("ТП №4174", "Строительство отпайки от ВЛ-0,4кВ №1, ТП №4174, яч. №111, ПС «Восточная» ((ВР- УРС32544) 7370 H/B ВЛ №1 от ТП-4174 по пл. Ак. Тулайкова, ул. Ясная, 1пер. Ясный инв. ном.16690) с установкой узла учета в Ульяновской области, г. Ульяновск, Заволжский район, ТОО «Индовое», участок 15, кадастровый номер 73:24:020911:128 (Ладыгина Н.В.)", 24916.69),
            ("тТП №1813", "Строительство отпайки от ВЛ-0,4кВ №5, тТП №1813, яч. №44, ПС «Северная» с установкой узла учета на территории с/т «Рассвет» (Миначева М.А.)", 34716.82),
            ("ТП № 6370", "Строительство отпайки от ВЛ-0,4 кВ № 1 ТП № 6370 ВЛ-10 кВ № 16 ПС Скугареевка с установкой узла учета в р. п. Тереньга (ВОЛГО-ВЯТСКУПРАВТОДОР ФКУ)", 47394.21),
            ("ЗТП № 13", "Строительство ВЛ-0,4 кВ № от ЗТП № 13 ВЛ-10 кВ № 3 ПС Карсун с установкой узла учета в р.п. Карсун (ИП Глушко К. Д.)", 53693.88),
            ("ТП № 1044", "Строительство отпайки от ВЛ-0,4 кВ № 1 ТП № 1044 ВЛ-10 кВ № 24 ПС Ишеевка с установкой узла учета в д. Салмановка (АО Почта России)", 53693.88),
            ("ТП № 1127", "Строительство отпайки от ВЛ-0,4 кВ № 5 ТП № 1127 ВЛ-10 кВ № 4 ПС Отрада с установкой узла учета в с. Кротовка (Перов А.Ю.)", 24916.69),
            ("ТП № 9", "Строительство отпайки от ВЛ-0,4 кВ № 2 ТП № 9 ВЛ-6 кВ № 335 ПС Кременки с установкой узла учета в г. Новоульяновск (Пантелеев А. Д.)", 24916.69),
            ("ТП № 54Н", "Строительство отпайки от ВЛ-0,4 кВ № 3 ТП № 54Н ВЛ-6 кВ № 507 ПС Кременки с установкой узла учета в СНТ Цементник (Абейдуллова М. А.)", 24916.69),
            ("ТП № 1069", "Строительство отпайки от ВЛ-0,4 кВ № 1 ТП № 1069 ВЛ-10 кВ № 7 ПС Ишеевка с установкой узла учета в ст Связист (Амирова А. Д.)", 28662.94),
            ("ТП № 1376", "Строительство отпайки от ВЛ-0,4 кВ № 2 ТП № 1376 ВЛ-10 кВ № 9 ПС Б.Ключищи с установкой узла учета в с. Большие Ключищи (Мигунова Л. П.)", 24916.69),
            ("ТП № 1358", "Строительство отпайки от ВЛ-0,4 кВ № 1 ТП № 1358 ВЛ-10 кВ № 25 ПС Ишеевка с установкой узла учета в с. Новая Беденьга (Вафин М. Т.)", 24870.15),
            ("ТП № 4205", "Строительство отпайки от ВЛ-0,4 кВ № 2 ТП № 4205 ВЛ-10 кВ № 7 ПС Языково с установкой узла учета в с. Прислониха (Бутов С. С.)", 22414.25),
            ("ТП №1813 яч44", "Строительство отпайки от ВЛ-0,4кВ №3, ТП №1813, яч. №44, ПС «Северная» с установкой узла учета в Ульяновская область, г.Ульяновск, р-н Ленинский, с/т «Березка» (Корпусова Н.А.)", 34716.82)
        ]
    }
}

def normalize(text):
    if not text: return ""
    return re.sub(r'\s+', ' ', text.strip().lower())

def calculate_estimate_mock(estimate_type, area_ha, agreement_cost=21451):
    """
    Эмуляция логики estimate_engine.php на основе анализа смет из актов.
    Возвращает рассчитанную стоимость.
    """
    # Базовые коэффициенты и константы, выведенные из анализа актов
    BASE_COST = 21451.00
    LAND_WORK_BASE = 136.30
    BORDER_WORK_BASE = 35.50
    PRICE_INDEX_2026 = 22.23267669
    DISCOUNT_K = 0.609
    MINISTRY_K = 1.25
    
    # Коэффициенты сложности и типа территории (выведены из смет)
    TYPE_COEFFS = {
        'geo_1_built': {'field_k': 0.55, 'cam_base_a': 1218, 'cam_base_b': 1883, 'field_base': 26170},
        'geo_2_built': {'field_k': 0.55, 'cam_base_a': 2556, 'cam_base_b': 4071, 'field_base': 38848},
        'geo_3_built': {'field_k': 0.67, 'cam_base_a': 3544, 'cam_base_b': 6023, 'field_base': 54785},
        'geo_1_unbuilt': {'field_k': 0.55, 'cam_base_a': 1218, 'cam_base_b': 1883, 'field_base': 26170}, # Предположительно как built I
        'geo_2_unbuilt': {'field_k': 0.55, 'cam_base_a': 2556, 'cam_base_b': 4071, 'field_base': 38848},
        'geo_3_unbuilt': {'field_k': 0.67, 'cam_base_a': 3544, 'cam_base_b': 6023, 'field_base': 54785}
    }
    
    coeffs = TYPE_COEFFS.get(estimate_type)
    if not coeffs or area_ha <= 0:
        return 0.0
        
    # 1. Полевые работы
    field_work = coeffs['field_base'] * coeffs['field_k'] * area_ha
    
    # 2. Камеральные работы
    cam_plan = coeffs['cam_base_a'] + coeffs['cam_base_b'] * area_ha
    cam_comms = 220 + 341 * area_ha
    cam_total = cam_plan + cam_comms
    
    # 3. Доп. затраты на полевые (Ульяновская обл., <200км, <250т.р.)
    add_field = field_work * (0.29 + 0.132 + 0.307)
    
    # 4. Прочие затраты
    other_agree = BASE_COST
    other_report = (field_work + cam_total + add_field) / 100000 * 19000
    other_total = other_agree + other_report
    
    # 5. Итого по изысканиям
    total_survey = field_work + cam_total + add_field + other_total
    
    # 6. Коэфф. Минстроя
    with_ministry = total_survey * MINISTRY_K
    
    # 7. Землеустроительные работы (СРЗУ)
    land_work = (LAND_WORK_BASE + BORDER_WORK_BASE) * PRICE_INDEX_2026
    
    # 8. Итого в ценах 2026
    total_2026 = with_ministry + land_work
    
    # 9. Применение коэффициента уступки
    final_cost = total_2026 * DISCOUNT_K
    
    return round(final_cost, 2)

def find_best_match(act_cost, target_types=None):
    """
    Подбирает тип сметы и площадь, при которых расчетная стоимость 
    максимально близка к стоимости в акте.
    """
    best_diff = float('inf')
    best_params = None
    
    types_to_check = target_types or ['geo_1_built', 'geo_2_built', 'geo_3_built', 
                                      'geo_1_unbuilt', 'geo_2_unbuilt', 'geo_3_unbuilt']
    
    # Перебираем площади с шагом 0.01 га от 0.01 до 3.0 га
    for area_ha_100 in range(1, 301):
        area_ha = area_ha_100 / 100.0
        for est_type in types_to_check:
            calc_cost = calculate_estimate_mock(est_type, area_ha)
            diff = abs(calc_cost - act_cost)
            
            if diff < best_diff:
                best_diff = diff
                best_params = (est_type, area_ha, calc_cost)
                
            # Если нашли точное совпадение (±0.5 руб), можно прерывать
            if diff <= 0.5:
                return best_params
                
    return best_params if best_diff < 1.0 else None

def main():
    print("="*60)
    print("🔍 ПРОВЕРКА И ОБНОВЛЕНИЕ РЕЕСТРА ПО АКТАМ ДЕКАБРЯ 2026")
    print("="*60)
    
    if not os.path.exists(INPUT_JSON):
        print(f"❌ Ошибка: Файл {INPUT_JSON} не найден!")
        input("Нажмите Enter для выхода...")
        return

    with open(INPUT_JSON, 'r', encoding='utf-8') as f:
        registry = json.load(f)

    # Создаем карту существующих объектов для быстрого поиска
    existing_map = {}
    for i, item in enumerate(registry):
        desc_norm = normalize(item.get('description', ''))
        obj_name_norm = normalize(item.get('object_name', ''))
        key = desc_norm if desc_norm else obj_name_norm
        if key:
            existing_map[key] = i

    updated_count = 0
    added_count = 0
    skipped_count = 0
    mismatch_count = 0
    report = []

    for act_name, act_data in ACTS_DATA.items():
        print(f"\n📄 Обработка акта: {act_name} (№{act_data['act_number']} от {act_data['act_date']})")
        branch = act_name.split('_')[0] # BPO, DPO, UPO -> БПО, ДПО, УПО
        branch_ru = branch.upper()
        
        for search_key, full_desc, act_cost in act_data['items']:
            search_norm = normalize(search_key)
            found_idx = None
            
            # Поиск по ключевой фразе (ТП, ПС) или полному описанию
            for key, idx in existing_map.items():
                if search_norm in key or search_norm in normalize(registry[idx].get('object_name', '')):
                    # Проверяем, не был ли объект уже обработан другим актом
                    current_act = registry[idx].get('act_number', '').strip()
                    if current_act and current_act != act_data['act_number']:
                        continue # Уже есть акт, пропускаем
                    found_idx = idx
                    break
            
            if found_idx is None:
                # Объект не найден в базе - создаем новую запись
                print(f"  ➕ Новый объект: {search_key}")
                
                # Определяем параметры сметы
                match = find_best_match(act_cost)
                if match:
                    est_type, area_ha, calc_cost = match
                    print(f"     ✅ Найдено совпадение: {est_type}, {area_ha}га = {calc_cost} руб.")
                else:
                    est_type = "geo_2_built" # Дефолт
                    area_ha = 0.1
                    calc_cost = act_cost
                    print(f"     ⚠️ Совпадение не найдено, используем дефолт: {est_type}, {area_ha}га")
                    mismatch_count += 1
                
                new_obj = {
                    "id": f"TIS-{len(registry) + added_count + 1:03d}",
                    "month": "Декабрь",
                    "status": "",
                    "seq_number": "",
                    "object_name": full_desc[:100],
                    "description": full_desc,
                    "branch": branch_ru,
                    "parameters": "",
                    "contract_number": act_data["contract_ref"],
                    "contract_date": "11.08.2026",
                    "address": "",
                    "cadastral_number": "",
                    "coordinating_org": "",
                    "surveyor": "",
                    "execution_status": "вып",
                    "area": "",
                    "estimate_cost": "",
                    "final_cost": str(calc_cost),
                    "act_number": act_data["act_number"],
                    "act_date": act_data["act_date"],
                    "estimate_name": f"Смета №{act_data['act_number'][-1]}", # Примерная логика номера сметы
                    "counterparty_name": full_desc.split('(')[-1].rstrip(')'),
                    "contract_full": f"{act_data['contract_ref']} от 11.08.2026",
                    "work_period_from": "10.12.2026",
                    "work_period_to": "23.12.2026",
                    "estimate_type": est_type,
                    "area_ha": str(area_ha),
                    "agreement_cost": "21451",
                    "pto_approver": "",
                    "client_approver": ""
                }
                registry.append(new_obj)
                added_count += 1
                report.append((act_name, search_key, "ADDED", est_type, area_ha, act_cost, calc_cost))
            else:
                # Объект найден - проверяем и обновляем
                item = registry[found_idx]
                current_cost_str = item.get('final_cost', '0.00').strip()
                try:
                    current_cost = float(current_cost_str) if current_cost_str else 0.0
                except ValueError:
                    current_cost = 0.0
                
                # Если стоимость уже стоит и она не нулевая, проверяем совпадение
                if current_cost > 0 and abs(current_cost - act_cost) > 1.0:
                    print(f"  ⚠️ Расхождение стоимости: {search_key}")
                    print(f"     В базе: {current_cost}, В акте: {act_cost}")
                    mismatch_count += 1
                    report.append((act_name, search_key, "MISMATCH", item.get('estimate_type',''), item.get('area_ha',''), current_cost, act_cost))
                    # Не перезаписываем, если есть расхождение - требует ручной проверки
                    continue
                
                # Определяем параметры сметы
                match = find_best_match(act_cost)
                if match:
                    est_type, area_ha, calc_cost = match
                    print(f"  ✅ Обновлено: {search_key} -> {est_type}, {area_ha}га = {calc_cost} руб.")
                    
                    registry[found_idx]['final_cost'] = str(calc_cost)
                    registry[found_idx]['act_number'] = act_data["act_number"]
                    registry[found_idx]['act_date'] = act_data["act_date"]
                    registry[found_idx]['estimate_name'] = f"Смета №{act_data['act_number'][-1]}"
                    registry[found_idx]['execution_status'] = 'вып'
                    registry[found_idx]['month'] = 'Декабрь'
                    registry[found_idx]['estimate_type'] = est_type
                    registry[found_idx]['area_ha'] = str(area_ha)
                    registry[found_idx]['contract_number'] = act_data["contract_ref"]
                    registry[found_idx]['contract_date'] = "11.08.2026"
                    registry[found_idx]['contract_full'] = f"{act_data['contract_ref']} от 11.08.2026"
                    registry[found_idx]['work_period_from'] = "10.12.2026"
                    registry[found_idx]['work_period_to'] = "23.12.2026"
                    
                    # Чистка пробелов в ключах
                    clean_item = {k.strip(): v.strip() if isinstance(v, str) else v for k, v in registry[found_idx].items()}
                    registry[found_idx] = clean_item
                    
                    updated_count += 1
                    report.append((act_name, search_key, "UPDATED", est_type, area_ha, act_cost, calc_cost))
                else:
                    print(f"  ❌ Не удалось подобрать смету: {search_key} (акт: {act_cost})")
                    mismatch_count += 1
                    report.append((act_name, search_key, "NO_MATCH", "", "", act_cost, 0))

    # Сохранение результата
    try:
        with open(OUTPUT_JSON, 'w', encoding='utf-8') as f:
            json.dump(registry, f, ensure_ascii=False, indent=2)
        print(f"\n💾 Результат сохранен в: {OUTPUT_JSON}")
    except Exception as e:
        print(f"\n❌ Ошибка сохранения: {e}")

    print("\n" + "="*60)
    print("📊 СТАТИСТИКА И ОТЧЕТ")
    print("="*60)
    print(f"✅ Обновлено существующих: {updated_count}")
    print(f"➕ Добавлено новых: {added_count}")
    print(f"⚠️ Расхождений/проблем: {mismatch_count}")
    print(f"⏭️ Пропущено (уже есть акт): {skipped_count}")
    
    if report:
        print("\n📋 Детальный отчет:")
        print(f"{'Акт':<10} {'Объект':<20} {'Статус':<10} {'Тип':<15} {'Площадь':<8} {'Акт':<12} {'Расчет':<12}")
        print("-"*90)
        for row in report:
            print(f"{row[0]:<10} {row[1][:18]:<20} {row[2]:<10} {str(row[3]):<15} {str(row[4]):<8} {row[5]:<12.2f} {row[6]:<12.2f}")
    
    input("\nНажмите Enter для выхода...")

if __name__ == "__main__":
    main()