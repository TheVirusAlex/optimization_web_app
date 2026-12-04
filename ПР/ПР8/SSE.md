# Практическая работа 8. Реализация SSE

## Ход выполнения работы

### Шаг 1. Создание интерфейса

Создаем блок статуса и блок уведомлений 

```html
    <h1>Уведомление</h1>
    <div id="status" class="disconected">Подключение...</div>
    <div id="notification"></div>
```

### Шаг 2. Настройка серверного соединения

Устанавливаем тип ответа text/event-stream, отключаем буферизацию и убираем время выполнения php скрипта.

```php
header('Content-Type: text/event-stream');
header('Cash-Control: no-cache');
header('X-Accel-Buffering: no');
header('Connection: keep-alive');

//Отключаем буфер вывода

while(ob_get_level() > 0){

    ob_end_flush();

}

ob_implicit_flush(true);

//Убрать время выполнения

set_time_limit(0);
ignore_user_abort(false);
```

### Шаг 3. Формирование и отправка событий
Создаем массив сообщений и типы уведомлений, в цикле создаем событие с идентификатором, заголовком, сообщением и временем. Событие notification отправляем в с JSON данными, после чего делаем паузу в две секунды, при разрыве соединения прекращаем цикл

```php
$messages = [
    "Ваш заказ доставлен!",
    "Привет, спишь?",
    "Система поиска п активирована",
    "Вы забанены по IP",
    "Вам повестка из военкомата"
];

$types = ['info', 'success', "warning", "error"];

$counter = 0;

while(true){
    //Проверим подключение

    if(connection_aborted()){
        break;
    }

    $counter++;

    $data = [
        'id' => $counter,
        'type' => $types[array_rand($types)],
        'title' => "Уведомление № ". $counter,
        'message' => $messages[array_rand($messages)],
        'time' => date('H:i:s')
    ];

    echo "id: {$counter}\n";
    echo "event: notification\n";
    echo "data: " . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n\n";

    flush();

    //пауза

    sleep(2);
}
```

### Шаг 4. Реализуем сторону клиента

Создаем объект EventSource для подключения к sse.php. Обработчики изменяют статус соединения, а при получении notification выполняем разбор JSON и вызываем функцию отображения.

```javascript
        const statusEl = document.getElementById("status");
        const notificationEl = document.getElementById("notification");

        function connect(){
            const evySourc = new EventSource('sse.php');

            evySourc.onopen = () => {
                statusEl.textContent = "Подключено";
                statusEl.className = "connected";
            };

            evySourc.onerror = () => {
                statusEl.textContent = "Соединение разорвано";
                statusEl.className = "disconected";
            };

            evySourc.addEventListener("notification", (e) => {
                   console.log("test");
                   console.log(e.data);
                const dat = JSON.parse(e.data);
                addNotification(dat);
    
            });


   

        }
```

### Шаг 5. Отображение уведомлений

Создаем уведомление и добавляем его в начало списка. Количество уведомлений ограничено 15 элементами. Вызов connect запускает подключение при загрузке страницы.

```javascript
        function addNotification(data){
            const div = document.createElement("div");

            div.className = "notification" + data.type;
            div.innerHTML = `
                <div class="title">${data.title}</div>
                <div class="message">${data.message}</div>
                <div class="time">${data.time}</div>
            `;

            notificationEl.prepend(div);

            //Ограничения количества

            while(notificationEl.children.length > 15){
                notificationEl.lastChild.remove();
            };
        }

        connect();
```


