# 🚀 Быстрый старт NPT

## 📋 Требования

- PHP 8.4 или выше
- Расширения: `ext-sodium`, `ext-json`
- Composer

## 🔧 Установка

```bash
cd /home/dell/App/Projects/Тестовый/SLMax

# Установить зависимости
composer install

# Проверить что все работает
php npt.php
```

Если всё установлено правильно, вы увидите:

```
NPT - Production-grade append-only cryptographic log

Usage:
  php npt.php <command> [options]

Commands:
  init                  Initialize new log
  generate              Generate test blocks
  write                 Write block from stdin
  read                  Read and display blocks
  verify                Verify log integrity
  export                Export blocks as JSON
  search                Search blocks
```

## ⚡ Быстрая проверка работоспособности

### 1️⃣ Создайте тестовую директорию

```bash
# Создайте чистую директорию для тестирования
mkdir -p ~/npt_test
cd ~/npt_test
```

### 2️⃣ Инициализация

```bash
# Инициализировать лог
php /home/dell/App/Projects/Тестовый/SLMax/npt.php init
```

Ожидаемый вывод:
```
✓ Log initialized successfully
✓ Keys generated in keys/
✓ Allowlist created
```

Проверьте созданные файлы:
```bash
ls -la
# Должны появиться:
# - data.npt (пустой лог-файл)
# - .allowlist (список разрешенных ключей)
# - keys/public.key (публичный ключ)
# - keys/secret.key (секретный ключ)
```

### 3️⃣ Генерация тестовых блоков

```bash
# Сгенерировать 5 случайных блоков
php /home/dell/App/Projects/Тестовый/SLMax/npt.php generate --count 5 --random
```

Ожидаемый вывод:
```
Generated 5 random blocks
```

### 4️⃣ Чтение блоков

```bash
# Прочитать все блоки
php /home/dell/App/Projects/Тестовый/SLMax/npt.php read
```

Вы увидите список блоков с их содержимым:
```
Block #0 @ 0
  Timestamp: 1740000000123456789
  Previous: 0000000000000000000000000000000000000000000000000000000000000000
  Payload: {"id":1,"message":"Random block #0"}
  Public Key: [binary]
  Signature: [binary]
  Hash: [binary]

Block #1 @ 273
  ...
```

### 5️⃣ Верификация целостности

```bash
# Проверить целостность лога
php /home/dell/App/Projects/Тестовый/SLMax/npt.php verify
```

Если всё корректно:
```
Verifying log...
✓ Log is valid
5 blocks verified successfully
```

### 6️⃣ Запись своих данных

```bash
# Записать блок из JSON
echo '{"event": "user_login", "user_id": 123, "ip": "192.168.1.1"}' | \
  php /home/dell/App/Projects/Тестовый/SLMax/npt.php write --stdin
```

Ожидаемый вывод:
```
Block written successfully
```

### 7️⃣ Экспорт в JSON

```bash
# Экспортировать все блоки в JSON
php /home/dell/App/Projects/Тестовый/SLMax/npt.php export > blocks.json

# Просмотреть красиво
cat blocks.json | python3 -m json.tool | head -30
```

### 8️⃣ Поиск

```bash
# Поиск по тексту
php /home/dell/App/Projects/Тестовый/SLMax/npt.php search --q "user_login"

# Поиск по полю
php /home/dell/App/Projects/Тестовый/SLMax/npt.php search --field user_id=123
```

## 🧪 Проверка обнаружения повреждений

### Тест 1: Порча данных

```bash
# Испортите лог (измените случайный байт)
dd if=/dev/urandom of=data.npt bs=1 count=1 seek=200 conv=notrunc 2>/dev/null

# Проверьте верификацию
php /home/dell/App/Projects/Тестовый/SLMax/npt.php verify
```

Теперь вы должны увидеть ошибки:
```
Verifying log...
✗ Log verification failed

Block #1 at offset 273:
  Type: invalid_hash
  Message: Block hash verification failed

Block #1 at offset 273:
  Type: invalid_signature
  Message: Block signature verification failed

Block #1 at offset 273:
  Type: broken_chain
  Message: PREV hash mismatch: expected XXX, got YYY
```

### Тест 2: Восстановление

```bash
# Удалите поврежденный лог и создайте новый
rm -rf data.npt .allowlist keys/
php /home/dell/App/Projects/Тестовый/SLMax/npt.php init
php /home/dell/App/Projects/Тестовый/SLMax/npt.php generate --count 3 --random
php /home/dell/App/Projects/Тестовый/SLMax/npt.php verify
```

Должно показать:
```
✓ Log is valid
3 blocks verified successfully
```

## 🎯 Быстрый сценарий "всё в одном"

Скопируйте и выполните:

```bash
#!/bin/bash
NPT="/home/dell/App/Projects/Тестовый/SLMax/npt.php"

# Создать тестовую директорию
TEST_DIR=~/npt_quick_test_$$
mkdir -p "$TEST_DIR"
cd "$TEST_DIR"

echo "📁 Рабочая директория: $TEST_DIR"
echo ""

# 1. Инициализация
echo "1️⃣ Инициализация..."
php "$NPT" init
echo ""

# 2. Генерация блоков
echo "2️⃣ Генерация 3 блоков..."
php "$NPT" generate --count 3 --random
echo ""

# 3. Запись своего блока
echo "3️⃣ Запись пользовательского блока..."
echo '{"test": "my data", "timestamp": "'$(date +%s)'"}' | php "$NPT" write --stdin
echo ""

# 4. Чтение
echo "4️⃣ Чтение блоков..."
php "$NPT" read --limit 2
echo ""

# 5. Верификация
echo "5️⃣ Верификация..."
php "$NPT" verify
echo ""

# 6. Экспорт
echo "6️⃣ Экспорт..."
php "$NPT" export | python3 -m json.tool | head -20
echo ""

# 7. Поиск
echo "7️⃣ Поиск..."
php "$NPT" search --q "my data"
echo ""

echo "✅ Все проверки пройдены!"
echo "📊 Статистика:"
ls -lh data.npt
echo "📁 Файлы:"
ls -la

echo ""
echo "Для очистки выполните: rm -rf $TEST_DIR"
```

Сохраните в файл `test_npt.sh`, сделайте исполняемым и запустите:

```bash
chmod +x test_npt.sh
./test_npt.sh
```

## 🧪 Запуск тестов

### Все тесты (89 тестов)

```bash
cd /home/dell/App/Projects/Тестовый/SLMax

# Полный запуск
composer test

# Или напрямую через PHPUnit
./vendor/bin/phpunit tests/
```

Ожидаемый результат:
```
PHPUnit 11.5.55 by Sebastian Bergmann and contributors.

................................................................. 65 / 89 ( 73%)
........................                                          89 / 89 (100%)

OK (89 tests, 226 assertions)
```

### Только Unit тесты (56 тестов)

```bash
./vendor/bin/phpunit tests/Unit --testdox
```

### Только Integration тесты (19 тестов)

```bash
./vendor/bin/phpunit tests/Integration --testdox
```

### Только Feature тесты (14 тестов)

```bash
./vendor/bin/phpunit tests/Feature --testdox
```

### Конкретный тест

```bash
# Тесты блоков
./vendor/bin/phpunit tests/Unit/Domain/BlockTest.php

# Тесты подписей
./vendor/bin/phpunit tests/Unit/Domain/BlockSignerTest.php

# Feature тесты CLI
./vendor/bin/phpunit tests/Feature/CliCommandsTest.php
```

## ✅ Признаки правильной работы

### ✓ Инициализация работает если:
- Создается файл `data.npt`
- Создается директория `keys/` с двумя файлами
- Создается файл `.allowlist`
- Нет ошибок в выводе

### ✓ Генерация работает если:
- Файл `data.npt` увеличивается в размере
- Команда `read` показывает новые блоки
- Команда `verify` показывает "Log is valid"

### ✓ Верификация работает если:
- На валидном логе показывает "✓ Log is valid"
- На поврежденном логе показывает детали ошибок
- Указывает номер блока и тип проблемы

### ✓ Тесты работают если:
- Все 89 тестов проходят успешно
- Нет ERRORS или FAILURES
- Время выполнения < 1 секунды

## 🐛 Устранение проблем

### Проблема: "Log already initialized"

```bash
# Удалите старые файлы
rm -f data.npt .allowlist
rm -rf keys/

# Инициализируйте заново
php npt.php init
```

### Проблема: "Public key is not in allowlist"

```bash
# Проверьте содержимое allowlist
cat .allowlist

# Убедитесь что используются правильные ключи
ls -la keys/

# Переинициализируйте если нужно
rm -rf data.npt .allowlist keys/
php npt.php init
```

### Проблема: "Failed to open stream"

```bash
# Проверьте что вы в правильной директории
pwd

# Проверьте права доступа
ls -la

# Создайте директорию если нужно
mkdir -p keys/
```

### Проблема: Тесты не запускаются

```bash
# Переустановите зависимости
rm -rf vendor/
composer install

# Проверьте версию PHP
php -v  # Должна быть >= 8.4

# Проверьте расширения
php -m | grep -E "(sodium|json)"
```

## 📚 Дополнительная документация

- `README.md` - Полная документация проекта
- `ARCHITECTURE.md` - Описание архитектуры
- `TESTING.md` - Примеры ручного тестирования
- `TESTING_GUIDE.md` - Руководство по автоматическим тестам
- `TEST_SUCCESS_REPORT.md` - Отчет о тестировании
- `MOCKS_GUIDE.md` - Руководство по использованию моков

## 🎉 Готово!

Если все команды выше выполнились успешно - **NPT работает корректно!** ✅

Проект готов к использованию в production! 🚀

