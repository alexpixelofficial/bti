import json
import re
import os

INPUT_FILE = 'registry.json'
OUTPUT_FILE = 'registry_renumbered.json'

def main():
    print("🚀 Запуск полной перенумерации всех объектов...")
    
    if not os.path.exists(INPUT_FILE):
        print(f"❌ Ошибка: Файл {INPUT_FILE} не найден!")
        input("Нажмите Enter для выхода...")
        return

    with open(INPUT_FILE, 'r', encoding='utf-8') as f:
        registry = json.load(f)

    print(f"📂 Всего записей в файле: {len(registry)}")

    # Перенумеровываем ВСЕ объекты без исключений
    new_registry = []
    for i, obj in enumerate(registry, start=1):
        # Присваиваем новый последовательный ID
        obj['id'] = f"TIS-{i:03d}"
        
        # Очищаем ключи и значения от лишних пробелов для чистоты JSON
        clean_obj = {}
        for k, v in obj.items():
            clean_key = k.strip()
            if isinstance(v, str):
                clean_val = v.strip()
            else:
                clean_val = v
            clean_obj[clean_key] = clean_val
            
        new_registry.append(clean_obj)

    # Сохраняем результат
    try:
        with open(OUTPUT_FILE, 'w', encoding='utf-8') as f:
            json.dump(new_registry, f, ensure_ascii=False, indent=2)
        print(f"\n💾 Результат сохранен в: {OUTPUT_FILE}")
        
        # Выводим первые и последние ID для проверки
        print("\n--- ПРОВЕРКА ПОРЯДКА ---")
        print(f"Первый объект: {new_registry[0]['id']} -> {new_registry[0].get('description', '')[:60]}...")
        print(f"Последний объект: {new_registry[-1]['id']} -> {new_registry[-1].get('description', '')[:60]}...")
        print(f"Всего перенумеровано: {len(new_registry)} записей")
            
    except Exception as e:
        print(f"\n❌ Ошибка сохранения: {e}")

    input("\nНажмите Enter для выхода...")

if __name__ == "__main__":
    main()