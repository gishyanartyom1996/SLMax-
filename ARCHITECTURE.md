# Архитектура NPT

## Обзор

NPT построен по принципам **Clean Architecture** с четким разделением ответственности между слоями.

```
┌─────────────────────────────────────────┐
│         CLI Entry Point (npt.php)       │
└──────────────────┬──────────────────────┘
                   │
┌──────────────────▼──────────────────────┐
│           Application Layer             │
│  • Routing команд CLI                   │
│  • Dependency injection                 │
└──────────────────┬──────────────────────┘
                   │
┌──────────────────▼──────────────────────┐
│          Controller Layer               │
│  • InitController                       │
│  • WriteController                      │
│  • GenerateController                   │
│  • ReadController                       │
│  • VerifyController                     │
│  • ExportController                     │
│  • SearchController                     │
└──────────────────┬──────────────────────┘
                   │
┌──────────────────▼──────────────────────┐
│         Validator Layer                 │
│  • Валидация CLI аргументов             │
│  • Создание DTO объектов                │
└──────────────────┬──────────────────────┘
                   │
┌──────────────────▼──────────────────────┐
│            DTO Layer                    │
│  • Immutable Request Objects            │
│  • Передача данных между слоями         │
└──────────────────┬──────────────────────┘
                   │
┌──────────────────▼──────────────────────┐
│          Service Layer                  │
│  • InitService                          │
│  • WriteService                         │
│  • GeneratorService                     │
│  • BlockFactory                         │
│  • Allowlist                            │
└──────────────────┬──────────────────────┘
                   │
┌──────────────────▼──────────────────────┐
│        Repository Layer                 │
│  • LogWriter (append-only)              │
│  • LogReader (streaming)                │
│  • LogVerifier                          │
│  • SearchEngine                         │
└──────────────────┬──────────────────────┘
                   │
┌──────────────────▼──────────────────────┐
│          Domain Layer                   │
│  • Block (Value Object)                 │
│  • BlockEncoder                         │
│  • BlockDecoder                         │
│  • BlockHasher (SHA256)                 │
│  • BlockSigner (Ed25519)                │
│  • KeyManager                           │
└─────────────────────────────────────────┘
```

## Слои и их ответственность

### 1. Domain Layer (src/Domain/)

**Цель**: Бизнес-логика, независимая от инфраструктуры

**Компоненты**:

- `Block` - Immutable value object, представляющий блок
  - Валидация длин ключей, подписей, хешей
  - Строгая типизация всех полей
  
- `BlockEncoder` - Сериализация блока в бинарный формат
  - Формирование данных для подписи
  - Формирование данных для хеширования
  
- `BlockDecoder` - Потоковая десериализация
  - Чтение строго по размерам
  - Валидация MAGIC, LEN, PLEN
  - Обработка EOF и битых данных
  
- `BlockHasher` - SHA256 хеширование
  - Хеш от диапазона LEN→SIG
  - Верификация хешей
  
- `BlockSigner` - Ed25519 подписи
  - Подпись SHA256(TS|PREV|PAYLOAD)
  - Верификация подписей через sodium
  
- `KeyManager` - Управление ключами
  - Генерация пары Ed25519
  - Безопасное хранение (secret.key = 0600)
  - Загрузка ключей

### 2. Repository Layer (src/Repository/)

**Цель**: Взаимодействие с файловой системой и потоковая обработка

**Компоненты**:

- `LogWriter` - Append-only запись
  - Файловые блокировки (flock)
  - Атомарная запись
  - Получение хеша последнего блока
  
- `LogReader` - Потоковое чтение
  - Generator для экономии памяти
  - Offset и limit
  - Обработка ошибок декодирования
  
- `LogVerifier` - Проверка целостности
  - Верификация хешей
  - Верификация подписей
  - Проверка PREV-цепочки
  - Детальная информация об ошибках
  
- `SearchEngine` - Потоковый поиск
  - Текстовый поиск (--q)
  - Поиск по полям (--field)
  - Временные фильтры (--since, --until)
  - Фильтр по публичному ключу (--pub)

### 3. Service Layer (src/Service/)

**Цель**: Бизнес-логика приложения, оркестрация

**Компоненты**:

- `InitService` - Инициализация системы
  - Генерация ключей
  - Создание allowlist
  - Создание пустого лога
  
- `WriteService` - Запись блоков
  - Проверка allowlist
  - Делегирование BlockFactory
  
- `GeneratorService` - Генерация тестовых данных
  - Случайная генерация
  - Генерация по шаблону
  
- `BlockFactory` - Создание блоков
  - Получение последнего хеша
  - Создание подписи
  - Вычисление хеша блока
  
- `Allowlist` - Управление разрешенными ключами
  - Добавление/удаление
  - Проверка наличия
  - Персистентность в .allowlist

### 4. DTO Layer (src/Dto/)

**Цель**: Передача данных между слоями

**Особенности**:
- Все DTO - `readonly` классы
- Immutable
- Строгая типизация

**Компоненты**:
- `InitRequest`, `WriteRequest`, `GenerateRequest`
- `ReadRequest`, `VerifyRequest`, `ExportRequest`
- `SearchRequest` - с методом `toCriteria()`

### 5. Validator Layer (src/Validator/)

**Цель**: Валидация и парсинг CLI аргументов

**Особенности**:
- Один валидатор на команду
- Возвращает соответствующий DTO
- Бросает `InvalidArgumentException` при ошибках

**Компоненты**:
- `InitRequestValidator`, `WriteRequestValidator`
- `GenerateRequestValidator`, `ReadRequestValidator`
- `VerifyRequestValidator`, `ExportRequestValidator`
- `SearchRequestValidator` - сложный парсинг с типизацией

### 6. Controller Layer (src/Controller/)

**Цель**: Обработка команд CLI

**Особенности**:
- Один контроллер на команду
- Принимает валидированный DTO
- Форматирует вывод
- Обрабатывает исключения

**Компоненты**:
- `InitController`, `WriteController`
- `GenerateController`, `ReadController`
- `VerifyController`, `ExportController`
- `SearchController`

### 7. Application Layer (src/Application.php)

**Цель**: Главный роутер и dependency injection

**Ответственность**:
- Роутинг команд
- Создание зависимостей
- Обработка глобальных ошибок
- Вывод справки

## Потоки данных

### Команда Init

```
CLI → Application → InitController
                    ↓
                    InitService
                    ↓
        ┌───────────┴───────────┐
        ↓                       ↓
    KeyManager              Allowlist
        ↓                       ↓
    LogWriter               .allowlist
        ↓
    data.npt
```

### Команда Write

```
STDIN → Application → WriteController
                      ↓
                      WriteService
                      ↓
          ┌───────────┴───────────┐
          ↓                       ↓
      Allowlist               BlockFactory
                                  ↓
                    ┌─────────────┴─────────────┐
                    ↓                           ↓
                BlockSigner                 BlockHasher
                    ↓                           ↓
                LogWriter ← Block ← BlockEncoder
                    ↓
                data.npt
```

### Команда Verify

```
CLI → Application → VerifyController
                    ↓
                    LogVerifier
                    ↓
        ┌───────────┴───────────┐
        ↓                       ↓
    BlockDecoder            BlockHasher
        ↓                       ↓
    data.npt               BlockSigner
                                ↓
                          Результат
```

## Принципы проектирования

### SOLID

1. **Single Responsibility** - каждый класс имеет одну ответственность
2. **Open/Closed** - расширение через композицию, не модификацию
3. **Liskov Substitution** - использование интерфейсов (хотя здесь минимально)
4. **Interface Segregation** - узкие интерфейсы (имплицитно)
5. **Dependency Inversion** - зависимости через конструктор

### Clean Architecture

- **Независимость от фреймворков** - только PHP stdlib + extensions
- **Тестируемость** - каждый слой можно тестировать изолированно
- **Независимость от UI** - CLI легко заменить на HTTP API
- **Независимость от БД** - файловая система легко заменяема
- **Независимость от внешних агентов**

### DDD (Domain-Driven Design)

- **Value Objects** - Block как immutable value object
- **Repositories** - паттерн Repository для доступа к данным
- **Services** - бизнес-логика в Service Layer
- **Entities** - нет сложных entities, только value objects

## Расширяемость

Система легко расширяема:

### Добавление новой команды

1. Создать `Dto/NewRequest.php`
2. Создать `Validator/NewRequestValidator.php`
3. Создать `Controller/NewController.php`
4. Создать Service если нужна логика
5. Добавить роутинг в `Application.php`

### Добавление нового типа хранилища

1. Создать интерфейс (например `LogStorageInterface`)
2. Реализовать для нового хранилища
3. Заменить зависимость в `Application.php`

### Добавление HTTP API

1. Создать HTTP роутер вместо CLI
2. Использовать те же Controller/Service/Repository
3. DTO остаются без изменений

## Безопасность

### Криптография

- **Ed25519** - современный алгоритм, устойчивый к side-channel атакам
- **SHA256** - проверенный временем алгоритм хеширования
- **sodium** - безопасная имплементация libsodium

### Валидация

- Проверка размеров на уровне Domain
- Валидация JSON перед записью
- Строгое сравнение типов в поиске
- Проверка LEN и PLEN от декодировании

### Права доступа

- `secret.key` - 0600 (только владелец)
- `public.key` - 0644 (чтение всем)
- `data.npt` - 0644
- `.allowlist` - 0644

## Performance

### Потоковая обработка

- Чтение по одному блоку через Generator
- Не загружаем весь файл в память
- Работа с логами любого размера

### Оптимизации

- Ранний выход при поиске
- Минимальные аллокации памяти
- Использование бинарных форматов

## Тестирование

Каждый слой тестируется независимо:

- **Domain Layer** - unit-тесты для Block, Encoder, Decoder
- **Repository Layer** - integration-тесты с временными файлами
- **Service Layer** - mock зависимости
- **Controller Layer** - functional-тесты
- **End-to-End** - полные сценарии через CLI

## Заключение

Архитектура NPT демонстрирует production-grade подход:

✅ Четкое разделение ответственности  
✅ Минимальная связность между компонентами  
✅ Высокая когезия внутри компонентов  
✅ Легкая расширяемость  
✅ Тестируемость  
✅ Безопасность  
✅ Performance  

Это не учебный пример, а полноценная система, готовая к использованию в production.

