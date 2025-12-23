# Быстрый старт AdminLogPanel

## Минимальная установка (5 минут)

### 1. Создайте базу данных

```bash
createdb adminlogpanel
psql -d adminlogpanel -f database.sql
```

### 2. Запустите сервер

```bash
./start_server.sh
```

Или вручную:

```bash
cd public_www
php -S localhost:8000
```

### 3. Откройте в браузере

```
http://localhost:8000
```

### 4. Войдите в систему

**Администратор:**
- Login: `admin`
- Password: `password`

**Пользователь:**
- Login: `user`
- Password: `password`

### 5. Сгенерируйте тестовые данные

```bash
cd worker
php worker.php 50
```

Это создаст 50 записей для пользователя `user` (ID=2).

Для администратора:

```bash
php worker.php 50 1
```

## Готово!

Теперь вы можете:

- Просматривать логи
- Управлять пользователями (админ)
- Смотреть статистику (админ)
- Искать и сортировать данные

## Следующие шаги

1. Прочитайте [README.md](README.md) для подробной документации
2. Изучите [examples.sql](examples.sql) для работы с БД
3. Настройте веб-сервер для production (Apache/Nginx)

## Устранение проблем

### База данных не подключается

Измените параметры в [public_www/config/database.php](public_www/config/database.php:7-11) или установите переменные окружения:

```bash
export DB_HOST=localhost
export DB_NAME=adminlogpanel
export DB_USER=postgres
export DB_PASSWORD=your_password
```

### Воркер выдает ошибки GeoIP

Это нормально - API имеет лимит 45 запросов в минуту. Подождите минуту и попробуйте снова.

### Не работают роуты (404)

Убедитесь, что используете встроенный PHP сервер или правильно настроили Apache/Nginx согласно README.md.
