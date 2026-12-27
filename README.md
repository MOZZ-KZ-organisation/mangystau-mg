## Настройка переменных окружения
### Добавьте следующие переменные окружения и измените на необходимые значения:
```sh
ADMIN_PASSWORD="password"
```

# API Документация

## Регистрация пользователя

**POST** `/api/register`

### Пример запроса:
```sh
{
    "name": "John Doe",
    "employee_number": "EMP001",
    "email": "to7zhan@gmail.com",
    "phone": "1234567890",
    "password": "password",
    "password_confirmation": "password"
}
```
### Пример ответа:
```sh
{
    "message": "User created successfully"
}
```
### Ответ при ошибке (например, если email уже существует):
```sh
{
    "message": "The phone has already been taken.",
    "errors": {
        "phone": [
            "The phone has already been taken."
        ]
    }
}
```
## Логин пользователя

**POST** `/api/login`

### Пример запроса:
```sh
{
    "email": "to7zhan@gmail.com",
    "password": "password"
}
```
### Пример ответа:
```sh
{
    "token": "1|U8zKF6mTm3TiBpeM1s1Z2B8SRhcJY4GoCNeFqfM13c17d07a"
}
```
## Подтверждение кода для входа

**POST** `/api/verify-code`

### Пример запроса:
```sh
{
    "email": "to7zhan@gmail.com",
    "code": 1234
}
```
### Пример ответа:
```sh
{
    "token": "1|U8zKF6mTm3TiBpeM1s1Z2B8SRhcJY4GoCNeFqfM13c17d07a"
}
```
## Логаут пользователя

**POST** `/api/logout`

Завершает только текущий сеанс. Если вход был через активацию, устройство отвязывается, и для входа нужна новая активация.

### Заголовки
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
{
    "message": "User logged out successfully"
}
```

## QR-пропуск и талоны на питание

**POST** `/api/qr-codes` — нужен `Bearer token`, полученный при входе по табельному номеру или ИИН. Для остальных — 403 `EMPLOYEE_LOGIN_REQUIRED`.

Тело: `{"device_key": "открытый ключ Ed25519 телефона, base64url без ="}`.
Ответ: `server_time`, `employee`, `pass` и `meals` — пропуск на 7 дней и по одному талону на смену. Время — Unix, секунды.

Телефон раз в 15 секунд добавляет к `code` текущее время и свою подпись: `{code}.{время}.{подпись}`. Терминал проверяет код без связи с сервером, см. `App\Support\QrCode::verify`. У талона есть `is_used` — обед за эту смену уже выдан. Если пропуск заблокирован, ответ 403 `PASS_BLOCKED`.

Вид кода: `P1` — пропуск, `M1` — талон, `D1` — тестовый талон, обед по нему не выдаётся.

## Терминалы: КПП и столовая

Планшет добавляют в админке, «Терминалы», и вводят на нём одноразовый код. У планшетов свой токен: к данным сотрудников он не подходит, а токен сотрудника не подходит терминалу. Без действующего токена — 401 `TERMINAL_ACTIVATION_REQUIRED`.

- **POST** `/api/terminal/activate` — `{"code": "..."}`, в ответе `token` и `terminal` с типом `gate` или `canteen`.
- **GET** `/api/terminal/sync` — всё для работы без связи: открытый ключ, сотрудники, отключённые ключи телефонов и выданные обеды (`сотрудник:дата смены`). С заголовком `If-None-Match` без изменений отвечает 304. Часы сверяйте по заголовку `Date`.
- **POST** `/api/terminal/events` — до 100 событий: `id` (UUID от планшета), `code`, `scanned_at` (Unix, секунды), `is_offline` (планшет уже пропустил человека сам) и `direction` (`in` или `out`). Для каждого события возвращается `result`; пропускать можно только при `accepted`. Одно и то же событие можно отправлять повторно.

Без связи планшет сам проверяет подпись, время, список сотрудников, отключённые ключи и выданные обеды, а события копит и отправляет позже.

### Сканер в приложении сотрудника

Вместо планшета можно сканировать с телефона: в админке, «Терминалы», сотруднику выдают доступ к месту, при желании со сроком. Нужен обычный токен сотрудника, вошедшего по табельному номеру и SMS, иначе 403 `EMPLOYEE_LOGIN_REQUIRED`.

- **GET** `/api/scanner` — где сотрудник может сканировать: `id`, `name`, `type`, `expires_at` (Unix или `null`). Пустой список — раздел не показываем.
- **GET** `/api/scanner/{id}/sync` и **POST** `/api/scanner/{id}/events` — то же, что у планшета. В `sync` есть ещё `scanner`: `user_id`, `expires_at` и `offline_hours`. Без доступа — 403 `SCANNER_ACCESS_REQUIRED`: приложение удаляет список сотрудников.

Если успешного `sync` (200 или 304) не было `offline_hours` часов или прошло `expires_at`, приложение перестаёт сканировать и удаляет список. Очередь, накопленную до снятия доступа, сервер принимает ещё 7 дней. Дополнительные результаты: `own_code` — свой код сканировать нельзя, `no_access` — в это время доступа не было.

## Просмотр профиля пользователя

**GET** `/api/user/profile`
### Заголовки
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
{
    "id": 1,
    "name": "John Doe",
    "phone": "1234567890",
    "email": "john.doe@example.com"
}
```

## Обновление профиля пользователя

**PUT** `/api/user/profile`
### Заголовки
- `Authorization`: `Bearer token`

### Пример запроса:
```sh
{
    "name": "John Smith",
    "phone": "0987654321",
    "email": "john.smith@example.com"
}
```
### Пример ответа:
```sh
{
    "message": "Profile updated successfully"
}
```

## Список видов спорта

**GET** `/api/sports`
### Заголовки
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
[
    {
        "id": 1,
        "name": "Football",
        "description": "A popular team sport played worldwide.",
        "image_path": "http://example.com/images/football.jpg"
    },
    {
        "id": 2,
        "name": "Basketball",
        "description": "A fast-paced game played on a rectangular court.",
        "image_path": "http://example.com/images/basketball.jpg"
    }
]
```
## Просмотр вида спорта

**GET** `/api/sports/{id}`
### Заголовки
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
{
    "id": 1,
    "name": "Football",
    "description": "A popular team sport played worldwide.",
    "image_path": "http://example.com/images/football.jpg"
}
```

## Заявка на участие в виде спорта

**POST** `/api/sports/apply`
### Заголовки
- `Authorization`: `Bearer token`

### Пример запроса:
```sh
{
    "sport_id": 1
}
```
### Пример ответа:
```sh
{
    "message": "Application submitted successfully"
}
```

## Список санаториев

**GET** `/api/sanatoriums`
### Заголовки
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
[
    {
        "id": 1,
        "name": "Sanatorium A",
        "description": "A relaxing place with great facilities.",
        "image_path": "http://example.com/images/sanatorium_a.jpg"
    },
    {
        "id": 2,
        "name": "Sanatorium B",
        "description": "A rejuvenating retreat in the mountains.",
        "image_path": "http://example.com/images/sanatorium_b.jpg"
    }
]
```
## Просмотр санатория

**GET** `/api/sanatoriums/{id}`
### Заголовки
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
{
    "id": 1,
    "name": "Sanatorium A",
    "description": "A relaxing place with great facilities.",
    "image_path": "http://example.com/images/sanatorium_a.jpg"
}
```

## Заявка на посещение санатория

**POST** `/api/sanatoriums/apply`
### Заголовки
- `Authorization`: `Bearer token`

### Пример запроса:
```sh
{
    "sanatorium_id": 1
}
```
### Пример ответа:
```sh
{
    "message": "Application submitted successfully"
}
```

## Список туристических мест

**GET** `/api/tourist-spots`
### Заголовки
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
[
    {
        "id": 1,
        "name": "Tourist Spot A",
        "description": "A beautiful location with stunning views.",
        "image_path": "http://example.com/images/tourist_spot_a.jpg"
    },
    {
        "id": 2,
        "name": "Tourist Spot B",
        "description": "An historic site with rich cultural heritage.",
        "image_path": "http://example.com/images/tourist_spot_b.jpg"
    }
]
```
## Просмотр туристического места

**GET** `/api/tourist-spots/{id}`
### Заголовки
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
{
    "id": 1,
    "name": "Tourist Spot A",
    "description": "A beautiful location with stunning views.",
    "image_path": "http://example.com/images/tourist_spot_a.jpg"
}
```

## Заявка на посещение туристического места

**POST** `/api/tourist-spots/apply`
### Заголовки
- `Authorization`: `Bearer token`

### Пример запроса:
```sh
{
    "tourist_spot_id": 1
}
```
### Пример ответа:
```sh
{
    "message": "Application submitted successfully"
}
```

## Получение заявок пользователя

**GET** `/api/user/applications`
### Заголовки
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
{
    "sanatorium_applications": [
        {
            "id": 1,
            "user": {
                "id": 1,
                "name": "John Doe",
                "phone": "1234567890",
                "email": "john.doe@example.com"
            },
            "sanatorium": {
                "id": 1,
                "name": "Sanatorium A",
                "description": "A relaxing place with great facilities.",
                "image_path": "http://example.com/images/sanatorium_a.jpg"
            }
        }
    ],
    "sport_applications": [
        {
            "id": 1,
            "user": {
                "id": 1,
                "name": "John Doe",
                "phone": "1234567890",
                "email": "john.doe@example.com"
            },
            "sport": {
                "id": 1,
                "name": "Football Match",
                "description": "A thrilling football match.",
                "image_path": "http://example.com/images/football_match.jpg"
            }
        }
    ],
    "tourist_spot_applications": [
        {
            "id": 1,
            "user": {
                "id": 1,
                "name": "John Doe",
                "phone": "1234567890",
                "email": "john.doe@example.com"
            },
            "tourist_spot": {
                "id": 1,
                "name": "Historical Monument",
                "description": "A beautiful historical monument.",
                "image_path": "http://example.com/images/historical_monument.jpg"
            }
        }
    ]
}
```
## Получение списка новостей

**GET** `/api/news`
### Заголовки
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
[
    {
        "id": 1,
        "title": "Новость 1",
        "content": "Содержание новости 1"
    },
    {
        "id": 2,
        "title": "Новость 2",
        "content": "Содержание новости 2"
    }
]
```
## Получение одной новости по ID

**GET** `/api/news/{id}`
### Заголовки
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
{
    "id": 1,
    "title": "Новость 1",
    "content": "Содержание новости 1"
}
```
## Авторизация администратора

**POST** `/api/admin/login`

### Пример запроса:
```sh
{
    "password": "password"
}
```
### Пример ответа:
```sh
{
    "token": "1|U8zKF6mTm3TiBpeM1s1Z2B8SRhcJY4GoCNeFqfM13c17d07a"
}
```
## Создание вида спорта

**POST** `/api/sports`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример запроса:
```sh
{
  "name": "Football",
  "description": "A team sport played with a round ball",
  "image": "<file>"  // Здесь отправляете файл 
}
```

### Пример ответа:
```sh
{
    "message": "Sport created successfully"
}
```
## Обновление вида спорта

**PUT** `/api/sports/{id}`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример запроса:
```sh
{
  "name": "Football",
  "description": "A team sport played with a round ball",
  "image": "<file>"  // Здесь отправляете файл 
}
```

### Пример ответа:
```sh
{
    "message": "Sport updated successfully"
}
```
## Удаление спорта

**DELETE** `/api/sports/{id}`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

## Получение всех заявок на спорт

**GET** `/api/sport-applications`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
[
    {
        "id": 1,
        "user": {
            "id": 1,
            "name": "John Doe",
            "phone": "1234567890",
            "email": "john.doe@example.com"
        },
        "sport": {
            "id": 1,
            "name": "Football",
            "description": "A team sport played with a round ball",
            "image_path": "http://example.com/storage/images/football.jpg"
        }
    }
]
```
## Удаление заявки на спорт

**DELETE** `/api/sport-applications/{id}`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
{
    "message": "Application deleted successfully"
}
```
## Создание санатория

**POST** `/api/sanatoriums`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример запроса:
```sh
{
  "name": "Sanatorium A",
  "description": "A relaxing place with great facilities.",
  "image": "<file>"  // Здесь отправляете файл 
}
```

### Пример ответа:
```sh
{
    "message": "Sanatorium created successfully"
}
```
## Обновление санатория

**PUT** `/api/sanatoriums/{id}`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример запроса:
```sh
{
  "name": "Sanatorium A",
  "description": "A relaxing place with great facilities.",
  "image": "<file>"  // Здесь отправляете файл 
}
```

### Пример ответа:
```sh
{
    "message": "Sanatorium updated successfully"
}
```
## Удаление санатория

**DELETE** `/api/sanatoriums/{id}`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

## Получение всех заявок на санатории

**GET** `/api/sanatorium-applications`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
[
    {
        "id": 1,
        "user": {
            "id": 1,
            "name": "John Doe",
            "phone": "1234567890",
            "email": "john.doe@example.com"
        },
        "sanatorium": {
            "id": 1,
            "name": "Sunny Spa",
            "description": "A relaxing spa with beautiful views",
            "image_path": "http://example.com/storage/images/sunny_spa.jpg"
        }
    }
]
```
## Удаление заявки на санаторий

**DELETE** `/api/sanatorium-applications/{id}`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
{
    "message": "Application deleted successfully"
}
```

## Создание туристического места

**POST** `/api/tourist-spots`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример запроса:
```sh
{
  "name": "Tourist Spot A",
  "description": "A beautiful location with stunning views.",
  "image": "<file>"  // Здесь отправляете файл 
}
```

### Пример ответа:
```sh
{
    "message": "Tourist spot created successfully"
}
```
## Обновление туристического места

**PUT** `/api/tourist-spots/{id}`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример запроса:
```sh
{
  "name": "Tourist Spot A",
  "description": "A beautiful location with stunning views.",
  "image": "<file>"  // Здесь отправляете файл 
}
```

### Пример ответа:
```sh
{
    "message": "Tourist spot updated successfully"
}
```
## Удаление туристического места

**DELETE** `/api/tourist-spots/{id}`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

## Получение всех заявок на туристические места

**GET** `/api/tourist-spot-applications`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
[
    {
        "id": 1,
        "user": {
            "id": 1,
            "name": "Jane Doe",
            "phone": "0987654321",
            "email": "jane.doe@example.com"
        },
        "tourist_spot": {
            "id": 1,
            "name": "Grand Canyon",
            "description": "A massive canyon carved by the Colorado River",
            "image_path": "http://example.com/storage/images/grand_canyon.jpg"
        }
    }
]
```
## Удаление заявки на туристическое место

**DELETE** `/api/tourist-spot-applications/{id}`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример ответа:
```sh
{
    "message": "Application deleted successfully"
}
```
## Создание новости

**POST** `/api/news`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример запроса:
```sh
{
  "title": "Breaking News: New API Released",
  "content": "We are excited to announce the release of our new API, which includes several new features and improvements."
}
```

### Пример ответа:
```sh
{
    "message": "News created successfully"
}
```
## Обновление новости

**PUT** `/api/news/{id}`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

### Пример запроса:
```sh
{
  "title": "Breaking News: New API Released",
  "content": "We are excited to announce the release of our new API, which includes several new features and improvements."
}
```

### Пример ответа:
```sh
{
    "message": "News updated successfully"
}
```
## Удаление новости

**DELETE** `/api/news/{id}`
### Заголовки (токен админа)
- `Authorization`: `Bearer token`

## Сеансы, телефоны и опросы

- Токен активации и входа по PIN действует `DEVICE_TOKEN_DAYS` дней (по умолчанию 30). Затем сервер отвечает 401, и приложение получает новый токен через `/api/pin-login`. Токен входа по почте срока не имеет.
- После 5 неверных PIN удаляются и устройство, и его токен.
- Телефон сотрудника хранится в виде `77001234567`. Старые номера: `php artisan phones:normalize` показывает изменения, `php artisan phones:normalize --apply` записывает их.
- Повторный ответ на опрос: `POST /api/surveys/answers` возвращает 409 `ALREADY_ANSWERED`. В списке опросов и в самом опросе есть поле `is_answered`.

## График и табель

- `GET /api/work-schedule?month=2026-12` (нужен токен) возвращает дни месяца и итоги только этого сотрудника.
- Типы дня: `day`, `night`, `off`, `vacation`, `sick`, `business_trip`, `absence`. `is_rotation` — день вахты. `worked_hours: null` — в табеле за этот день ещё нет данных.
- Таблица `work_days`: одна строка на сотрудника и дату. Сюда же потом будет писать обмен с ERP.
- Тестовые данные: `php artisan schedule:demo ТАБЕЛЬНЫЙ_НОМЕР --pattern=15/15`, удалить: `--remove`. Настоящие записи команда не меняет.
- После выкладки: `php artisan migrate` и `php artisan route:cache`, потому что маршруты на сервере кэшируются.

## Заявки

- `GET /api/requests` возвращает свои заявки (`mine`), заявки подчинённых (`incoming`), `is_approver` и `approver_name`.
- `POST /api/requests`: `type` (`vacation`, `day_off`, `certificate`), `start_date` и `end_date` или `certificate_type` (`employment`, `income`, `experience`), `comment`, `client_key`. Повтор с тем же `client_key` возвращает уже созданную заявку.
- `POST /api/requests/{id}/cancel` отзывает свою заявку, `POST /api/requests/{id}/decision` со `status` (`approved`, `rejected`) и `comment` принимает решение. Для отказа комментарий обязателен.
- Ошибки 409: `NO_APPROVER` (руководитель не назначен), `REQUEST_OVERLAP` (на эти даты уже есть заявка), `REQUEST_CLOSED` (решение уже принято).
- Согласует личный руководитель сотрудника, а если его нет, то руководитель подразделения. Их назначают кадры в админке: «Заявки» → «Руководители».
- После выкладки: `php artisan migrate` и `php artisan route:cache`. Миграция сама добавляет право кадрам, ИТ и администратору и пункт меню, другие права она не меняет.
