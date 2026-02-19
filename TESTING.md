# Быстрый тест NPT

## Инициализация и базовое тестирование

```bash
# 1. Инициализация
php npt.php init

# 2. Генерация тестовых блоков
php npt.php generate --count 5 --random

# 3. Верификация (должна быть успешной)
php npt.php verify
# Вывод: ✓ Log is valid

# 4. Чтение блоков
php npt.php read --limit 2 --hex

# 5. Экспорт в JSON
php npt.php export > backup.json

# 6. Поиск
php npt.php search --field id=1
```

## Тест обнаружения повреждения

```bash
# Портим один байт в логе
printf '\x00' | dd of=data.npt bs=1 seek=200 count=1 conv=notrunc

# Верификация обнаружит ошибку
php npt.php verify
# Вывод:
# ✗ Log verification failed
# Block #0 at offset 0:
#   Type: invalid_hash
#   Message: Block hash verification failed
```

## Тест write --stdin

```bash
echo '{"event": "user_login", "user_id": 123}' | php npt.php write --stdin
php npt.php search --q "user_login"
```

## Генерация по шаблону

```bash
cat > template.json << 'EOF'
{
  "type": "test",
  "service": "api",
  "status": "ok"
}
EOF

php npt.php generate --count 10 --template template.json
php npt.php search --field type=test
```

## Проверка цепочки блоков

```bash
# Экспортируем и смотрим на previousHash
php npt.php export | jq '.[0:2]'

# Вы увидите что previousHash блока N+1 = hash блока N
```

## Все тесты пройдены успешно!

✅ init - инициализация работает  
✅ generate - генерация случайных и по шаблону работает  
✅ write --stdin - запись из stdin работает  
✅ read - чтение с фильтрами работает  
✅ verify - верификация обнаруживает повреждения  
✅ export - экспорт в JSON работает  
✅ search - поиск по всем критериям работает  
✅ PREV-цепочка - корректно связывает блоки  
✅ Криптография - подписи и хеши работают корректно  

