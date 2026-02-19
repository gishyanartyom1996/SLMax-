# NPT - Append-Only Binary Log with Cryptographic Verification

Production-grade CLI-утилита для работы с криптографически защищенным бинарным логом на PHP 8.4+.

## 🎯 Особенности

- **Append-Only** - блоки могут только добавляться, изменение невозможно
- **Криптографическая верификация** - Ed25519 подписи и SHA256 хеши
- **Цепочка блоков** - каждый блок содержит хеш предыдущего
- **Потоковая обработка** - чтение по блокам без загрузки всего файла в память
- **Строгая типизация** - PHP 8.4+ с `declare(strict_types=1)`
- **Clean Architecture** - слоистая архитектура: Controller → Service → Repository → Domain

## 📋 Требования

- PHP 8.4+
- ext-sodium
- ext-json
- Composer (для autoload)

## 🚀 Установка

```bash
composer install
chmod +x npt.php
```

## 🏗️ Архитектура

Проект построен по принципам clean architecture:

```
npt.php (entry point)
  └── Application
      └── Controller (InitController, WriteController, etc.)
          └── Service (InitService, WriteService, etc.)
              └── Repository (LogWriter, LogReader, LogVerifier)
                  └── Domain (Block, BlockEncoder, BlockHasher, etc.)
```

### Слои

1. **Domain Layer** (`src/Domain/`)
   - `Block` - immutable value object блока
   - `BlockEncoder` - сериализация в бинарный формат
   - `BlockDecoder` - десериализация из потока
   - `BlockHasher` - SHA256 хеширование
   - `BlockSigner` - Ed25519 подписи
   - `KeyManager` - управление ключами

2. **Repository Layer** (`src/Repository/`)
   - `LogWriter` - append-only запись
   - `LogReader` - потоковое чтение
   - `LogVerifier` - верификация цепочки
   - `SearchEngine` - поиск по критериям

3. **Service Layer** (`src/Service/`)
   - `InitService` - инициализация лога
   - `WriteService` - запись блоков
   - `GeneratorService` - генерация тестовых данных
   - `BlockFactory` - создание блоков
   - `Allowlist` - управление разрешенными ключами

4. **Controller Layer** (`src/Controller/`)
   - `InitController`, `WriteController`, `ReadController`, etc.
   - Обработка команд CLI

5. **DTO Layer** (`src/Dto/`)
   - Immutable объекты для передачи данных

6. **Validator Layer** (`src/Validator/`)
   - Валидация CLI аргументов

## 📦 Бинарный формат блока

Каждый блок имеет строго фиксированную структуру:

```
MAGIC (6 байт)    = "NOVIJ1"
LEN (4 байта, BE) = длина от TS до SIG включительно
TS (8 байт, BE)   = timestamp (nanoseconds)
PREV (32 байта)   = хеш предыдущего блока
PLEN (4 байта, BE)= длина JSON payload
PAYLOAD (PLEN)    = JSON данные
PUB (32 байта)    = Ed25519 публичный ключ
SIG (64 байта)    = Ed25519 подпись
HASH (32 байта)   = SHA256 хеш блока
```

### Что подписывается

Подпись создается от:

```
SIG = Ed25519_sign(SHA256(TS | PREV | PAYLOAD), secret_key)
```

То есть подписывается SHA256 от конкатенации:
- Timestamp (8 байт)
- Previous hash (32 байта)
- Payload JSON (переменная длина)

### Что хешируется

Хеш блока вычисляется от диапазона **LEN → SIG** включительно:

```
HASH = SHA256(LEN | TS | PREV | PLEN | PAYLOAD | PUB | SIG)
```

### PREV-цепочка

Каждый блок содержит хеш предыдущего блока в поле `PREV`:

- Первый блок: `PREV = 00000000...` (32 null-байта)
- Последующие блоки: `PREV = HASH предыдущего блока`

Это создает неразрывную цепочку блоков, любое изменение которой будет обнаружено при верификации.

## 🔧 Команды

### init

Инициализирует новый лог:
- Генерирует пару Ed25519 ключей в `keys/`
- Создает пустой `data.npt`
- Создает `.allowlist` с вашим публичным ключом

```bash
php npt.php init
```

### write

Записывает блок из stdin (JSON):

```bash
echo '{"message": "Hello, World!"}' | php npt.php write --stdin
```

Блок будет добавлен в лог только если ваш публичный ключ находится в allowlist.

### generate

Генерирует тестовые блоки:

```bash
# Случайные данные
php npt.php generate --count 5 --random

# По шаблону
php npt.php generate --count 10 --template template.json
```

### read

Читает блоки из лога:

```bash
# Все блоки
php npt.php read

# С offset и limit
php npt.php read --from 5 --limit 10

# С hex-представлением бинарных данных
php npt.php read --hex
```

### verify

Верифицирует целостность всего лога:

```bash
php npt.php verify
```

Проверяет:
1. Корректность хеша каждого блока
2. Валидность подписи Ed25519
3. Корректность PREV-цепочки

При обнаружении ошибок выводит:
- Индекс блока
- Offset в файле
- Тип ошибки
- Описание

### export

Экспортирует все блоки в JSON:

```bash
php npt.php export > backup.json
```

### search

Поиск блоков по критериям:

```bash
# Текстовый поиск
php npt.php search --q "hello"

# По полю (строгое сравнение типов)
php npt.php search --field id=123
php npt.php search --field status=active

# По времени
php npt.php search --since 1234567890 --until 1234567999

# По публичному ключу
php npt.php search --pub a1b2c3d4...

# Комбинация
php npt.php search --q "error" --since 1234567890
```

## 🛡️ Безопасность

### Allowlist

Только ключи из `.allowlist` могут записывать блоки. Формат файла:

```
a1b2c3d4e5f6... (hex публичного ключа)
0011223344... (еще один ключ)
```

### Валидация

- JSON payload валидируется перед записью
- Проверяется корректность LEN и PLEN
- Защита от битых данных при чтении
- Строгое сравнение типов в search `--field`

### Криптография

- **Ed25519** - современный и быстрый алгоритм подписи
- **SHA256** - стандарт хеширования
- **sodium** - надежная криптографическая библиотека

## 🔍 Поведение при повреждении

### Частично поврежденный блок

При чтении поврежденного блока:
1. Decoder пытается прочитать MAGIC
2. Если MAGIC неверный - выбрасывается исключение
3. Если LEN/PLEN некорректны - выбрасывается исключение
4. Чтение прекращается на первом битом блоке

### Ручная порча

Пример тестирования:

```bash
# Инициализация
php npt.php init
php npt.php generate --count 5

# Проверка (успех)
php npt.php verify

# Порча одного байта
printf '\x00' | dd of=data.npt bs=1 seek=100 count=1 conv=notrunc

# Повторная проверка (ошибка)
php npt.php verify
```

Вывод укажет:
- Блок в котором обнаружена ошибка
- Offset битых данных
- Тип ошибки (invalid_hash, invalid_signature, broken_chain, decode_error)

### Верификация

`verify` продолжает работу после обнаружения ошибки верификации (хеш/подпись), но останавливается при ошибке декодирования.

## 📚 Примеры использования

### Базовый workflow

```bash
# 1. Инициализация
php npt.php init

# 2. Добавление данных
echo '{"event": "user_login", "user_id": 123}' | php npt.php write --stdin
echo '{"event": "user_logout", "user_id": 123}' | php npt.php write --stdin

# 3. Чтение
php npt.php read

# 4. Верификация
php npt.php verify

# 5. Поиск
php npt.php search --field user_id=123

# 6. Экспорт
php npt.php export > audit.json
```

### Генерация тестовых данных

```bash
# Создать template.json
cat > template.json << 'EOF'
{
  "type": "test",
  "service": "api",
  "status": "ok"
}
EOF

# Сгенерировать 100 блоков
php npt.php generate --count 100 --template template.json

# Верификация
php npt.php verify
```

### Потоковая обработка больших логов

Благодаря потоковой архитектуре, лог может быть любого размера:

```bash
# Генерируем 10000 блоков
php npt.php generate --count 10000

# Читаем порциями
php npt.php read --from 0 --limit 100
php npt.php read --from 100 --limit 100

# Поиск работает потоково
php npt.php search --q "message"
```

## 🧪 Тестирование

### Сценарий 1: Успешная верификация

```bash
php npt.php init
php npt.php generate --count 5
php npt.php verify
# ✓ Log is valid
```

### Сценарий 2: Обнаружение повреждения

```bash
php npt.php init
php npt.php generate --count 5

# Портим один байт в середине лога
dd if=/dev/zero of=data.npt bs=1 seek=200 count=1 conv=notrunc

php npt.php verify
# ✗ Log verification failed
# Block #0 at offset 156:
#   Type: invalid_hash
#   Message: Block hash verification failed
```

### Сценарий 3: Поиск

```bash
php npt.php init
echo '{"user": "alice", "action": "login"}' | php npt.php write --stdin
echo '{"user": "bob", "action": "logout"}' | php npt.php write --stdin

php npt.php search --field user=alice
# === Block #0 ===
# ...
```

## 🤖 AI Usage

Этот проект был разработан с использованием AI-ассистента на основе следующих требований:

- Production-grade архитектура с четким разделением слоев
- Строгая типизация PHP 8.4+
- Immutable DTO и Value Objects
- Потоковая обработка бинарных данных
- Криптографическая защита через sodium
- Корректная обработка ошибок и граничных случаев

Архитектура следует принципам:
- SOLID
- Clean Architecture
- DDD (Domain-Driven Design)
- Separation of Concerns

Каждый компонент имеет единственную ответственность и минимальную связность с другими компонентами.

## 📝 Структура проекта

```
.
├── composer.json
├── npt.php (entry point)
├── src/
│   ├── Application.php
│   ├── Controller/
│   │   ├── InitController.php
│   │   ├── WriteController.php
│   │   ├── GenerateController.php
│   │   ├── ReadController.php
│   │   ├── VerifyController.php
│   │   ├── ExportController.php
│   │   └── SearchController.php
│   ├── Service/
│   │   ├── InitService.php
│   │   ├── WriteService.php
│   │   ├── GeneratorService.php
│   │   ├── BlockFactory.php
│   │   └── Allowlist.php
│   ├── Repository/
│   │   ├── LogWriter.php
│   │   ├── LogReader.php
│   │   ├── LogVerifier.php
│   │   └── SearchEngine.php
│   ├── Domain/
│   │   ├── Block.php
│   │   ├── BlockEncoder.php
│   │   ├── BlockDecoder.php
│   │   ├── BlockHasher.php
│   │   ├── BlockSigner.php
│   │   └── KeyManager.php
│   ├── Dto/
│   │   ├── InitRequest.php
│   │   ├── WriteRequest.php
│   │   ├── GenerateRequest.php
│   │   ├── ReadRequest.php
│   │   ├── VerifyRequest.php
│   │   ├── ExportRequest.php
│   │   └── SearchRequest.php
│   └── Validator/
│       ├── InitRequestValidator.php
│       ├── WriteRequestValidator.php
│       ├── GenerateRequestValidator.php
│       ├── ReadRequestValidator.php
│       ├── VerifyRequestValidator.php
│       ├── ExportRequestValidator.php
│       └── SearchRequestValidator.php
├── data.npt (generated)
├── keys/ (generated)
│   ├── secret.key
│   └── public.key
└── .allowlist (generated)
```

## 📄 Лицензия

Этот проект создан в образовательных целях как демонстрация production-grade архитектуры PHP приложения с криптографией и бинарными форматами.

## 🔗 Ссылки

- [libsodium documentation](https://doc.libsodium.org/)
- [Ed25519](https://ed25519.cr.yp.to/)
- [SHA-256](https://en.wikipedia.org/wiki/SHA-2)
- [Clean Architecture](https://blog.cleancoder.com/uncle-bob/2012/08/13/the-clean-architecture.html)

