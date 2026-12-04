# Практическая работа 7. Реализация Long Polling

## Ход выполнения работы

### Шаг 1. Создание прогресс бара

Создали кнопку запуска, прогресс бар текстовое поле статуса задачи.

```html
    <button id="start">Запустить</button>
    <div class="wrap">
        <div class="bar" id="bar">
            0%
        </div>
    </div>
    <p id="status">Ожидайте...</p>
```

### Шаг 2. Запуск задачи на сервере

При запросе start генерируем идентификатор задачи и создаем JSON файл с начальным состоянием. 

```php
if($action === 'start'){

    $taskId = bin2hex(random_bytes(8));

    $file = __DIR__. "/progress/{$taskId}.json";

    //Начальное состояние

    file_put_contents($file, json_encode([
        'progress' => 0,
        "status" => "running",
        "message" => 'Задача запущена',
        'updated' => microtime()
    ]));

    //Запуск задачи в фоне

    pclose(popen($cmd, 'r'));

    echo json_encode(["taskId" => $taskId]);

    exit;


}
```

### Шаг 3. Выполнение задачи

В worker.php получаем идентификатор из GET параметра. Выполнение делаем с помощью цикла из 50 шагов с задержкой 0,2 секунды. На каждом шаге в JSON-файл записываем прогресс, статус, сообщение и время обновления.

```php
$taskId = $_GET['taskId'] ?? '';

echo $taskId;
echo "<h1>222</h1>";

if(!$taskId) exit;

$file = __DIR__ . "/progress/{$taskId}.json";

$totalSteps = 50;

for($i=0; $i < $totalSteps; $i++){
    //Наша Работа
    usleep(200000);

    $done = $i >= $totalSteps-1;

        file_put_contents($file, json_encode([
        'progress' => $done ? 100: round($i/$totalSteps*100),
        "status" => $done? 'completed':'running',
        "message" => "Шаг {$i} из {$totalSteps}",
        'updated' => microtime()
    ]),LOCK_EX);


}
```

### Шаг 4. Реализация опроса

Проверяем наличие файла задачи. Реализуем цикл ожидания нового состояния с тайм-аутом 25 секунд

```php
if($action === 'pool'){
    $taskId = preg_replace('/[^a-f0-9]/', '', $_GET['taskId']??'');
    $last = (float)($_GET['last'] ?? 0);

    $file = __DIR__. "/progress/{$taskId}.json";

    if(!$taskId || !file_exists($file)){

        http_response_code(404);

        exit;
    }


    $timeout = 25; //25 секунд буду держать задачу
    $startTime = time();

    //цикл ожидания задачи
    $data = file_get_contents($file);
    while(true){
        clearstatcache(true, $file);
  
        
        //Если у нас есть новое событие то отдаем результат
        if(($data['updated'] ?? 0) > $last || ($data['status'] ?? '') !== "running"){
            echo $data;
            exit;
        }
        //ТамеАут - отдаем после

        if(time() - $startTime > $timeout){
            echo $data;
            exit;
        }

        usleep(2000000); //Спать 0.2 сек
    }
```

### Шаг 5. Получение и отображение прогресса

Клиент запускает задачу, получает её идентификатор и вызывает longPoll. После ответа обновляется интерфейс и отправляется следующий запрос.  Воркер запускается через fetch HTTP запрос к worker.php. При ошибке повторное подключение через секунду.

```javascript
        const API = 'newapi.php'; //путь к файлу
        const APItwo = 'worker.php'; //путь к файлу
        const bar = document.getElementById("bar");
        const status = document.getElementById("status");
        var test = null;

        //Что произойдет при нажатии на кнопку

        document.getElementById("start").onclick = async() => {
            bar.style.width = '0%';
            bar.textContent = '0%';
            status.textContent = "Работаю...";

            //Сброс прогресса перед стартом

            const res = await fetch(`${API}?action=start`);
            const data = await res.json();


            longPoll(data.taskId, 0);

           

        }


        async function longPoll(taskId, lastUpdated){

            
            try{
                const res = await fetch(`${API}?action=pool&&taskId=${taskId}&&last=${lastUpdated}`);


                const data = await res.json();

                //Обновляем UI
                bar.style.width = data.progress + '%';
                bar.textContent = data.progress + '%';
                status.textContent = data.message;

                if(data.status === 'completed'){
                    status.textContent = 'Gotovo';
                    test = null;
                    return;
                }


                longPoll(taskId, data.updated);

                if(test == null)
                    test = fetch(`${APItwo}?taskId=${taskId}`);

            }catch(e){

                status.textContent = "переподключение";
                setTimeout(()=> longPoll(taskId, lastUpdated), 1000);

                
            }
```

