# 🚀 Quick Start Guide

## Установка

```bash
# 1. Клонировать/распаковать проект
cd /path/to/SLMax

# 2. Установить зависимости
composer install

# 3. Сделать исполняемым
chmod +x npt.php
```

## Быстрый старт за 30 секунд

```bash
# Инициализация
php npt.php init

# Генерация тестовых данных
php npt.php generate --count 5 --random

# Проверка целостности
php npt.php verify

# Чтение блоков
php npt.php read --limit 2

# Поиск
php npt.php search --field id=1
```

## Примеры использования

### Запись данных

```bash
# Из stdin
echo '{"event": "user_login", "user_id": 123}' | php npt.php write --stdin

# Массовая генерация
php npt.php generate --count 1000 --random
```

### Чтение и экспорт

```bash
# Первые 10 блоков
php npt.php read --limit 10

# С hex-представлением
php npt.php read --limit 5 --hex

# Экспорт всего лога
php npt.php export > backup.json
```

### Поиск

```bash
# По тексту
php npt.php search --q "error"

# По полю (строгое сравнение типов!)
php npt.php search --field user_id=123
php npt.php search --field status=active

# По времени
php npt.php search --since 1234567890 --until 1234567999

# Комбинированный
php npt.php search --q "login" --field user_id=123
```

### Верификация

```bash
# Проверка целостности
php npt.php verify

# Если есть ошибки, вы увидите:
# Block #5 at offset 1234:
#   Type: invalid_hash
#   Message: Block hash verification failed
```

## Тестирование повреждений

```bash
# Инициализация и генерация
php npt.php init
php npt.php generate --count 5

# Верификация (OK)
php npt.php verify

# Портим один байт
printf '\x00' | dd of=data.npt bs=1 seek=200 count=1 conv=notrunc

# Верификация (FAIL)
php npt.php verify
# Увидите детальную информацию об ошибке
```

## Генерация по шаблону

```bash
# Создаем шаблон
cat > my_template.json << 'EOF'
{
  "type": "audit",
  "service": "api",
  "environment": "production"
}
EOF

# Генерируем 100 блоков
php npt.php generate --count 100 --template my_template.json

# Ищем их
php npt.php search --field type=audit
```

## Структура файлов

После инициализации:

```
.
├── data.npt          # Бинарный лог
├── keys/
│   ├── secret.key    # Приватный ключ (0600)
│   └── public.key    # Публичный ключ (0644)
└── .allowlist        # Разрешенные ключи
```

## Управление allowlist

```bash
# Смотрим текущие ключи
cat .allowlist

# Добавляем новый ключ (hex-формат)
echo "a1b2c3d4e5f6..." >> .allowlist

# Только ключи из allowlist могут писать блоки!
```

## API команд

```bash
# Справка
php npt.php

# Команды:
init                           # Инициализация
write --stdin                  # Запись из stdin
generate --count N [options]   # Генерация
read [options]                 # Чтение
verify                         # Верификация
export                         # Экспорт в JSON
search [options]               # Поиск
```

## Performance

Система использует потоковую обработку:

- ✅ Читает по одному блоку (Generator)
- ✅ Не загружает весь файл в память
- ✅ Работает с логами любого размера

```bash
# Работает быстро даже с большими логами
php npt.php generate --count 100000

# Поиск тоже потоковый
php npt.php search --q "something"
```

## Troubleshooting

### Ошибка "Log already initialized"

```bash
# Удалите старые данные
rm -rf data.npt .allowlist keys/

# Инициализируйте заново
php npt.php init
```

### Ошибка "Public key is not in allowlist"

Ваш ключ не в allowlist. Проверьте:

```bash
# Ваш публичный ключ
cat keys/public.key | xxd -p -c 32

# Ключи в allowlist
cat .allowlist
```

### Лог поврежден

```bash
# Запустите verify для деталей
php npt.php verify

# Увидите блок, offset и тип ошибки
```

## Документация

- **README.md** - Полная документация
- **ARCHITECTURE.md** - Детали архитектуры
- **TESTING.md** - Примеры тестирования
- **CHECKLIST.md** - Выполненные требования
- **SUMMARY.md** - Обзор проекта

## Требования

- PHP 8.4+
- ext-sodium
- ext-json
- Composer

## Лицензия

Educational project demonstrating production-grade PHP architecture.

---

🎯 **Production-ready** append-only binary log with cryptographic verification!

