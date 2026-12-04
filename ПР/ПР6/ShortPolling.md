# Практическая работа 6. Реализация Short Polling

## Ход выполнения работы

### Шаг 1. Создание прогресс бара

Создали кнопку запуска, прогресс бар текстовое поле статуса задачи.

```html
    <button id="start">запустить</button>
    <div class="wrap"><div class="bar" id="bar">0%</div></div>
    <p id="status">ожидайте</p>
```

### Шаг 2. Реализация api.php

Создаем PHP сессию для хранения состояния задачи. При запросе reset сохранённые значения сбрасываем.

```php
session_start();
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
//обработчик ресет
if($action==='reset'){
    unset($_SESSION['step'],$_SESSION['total']);
    echo json_encode(['ok'=>true]);
    exit;
}
```

### Шаг 3. Выполнение задачи

При запросе step запускаем задачу из 50 шагов, с выполнением одного шага с задержкой в одну секунду и возвращаем процент выполнения и статус завершения в JSON. После очищаем данные сессии

```php
if($action==='step'){
    //инициализация при первом шаге
    if (!isset($_SESSION['step'])) {
        $_SESSION['step'] = 0;
        $_SESSION['total'] = 50;//на то сколько шагов делается задача

    }

    //место для реальной задачи
    usleep(1000000);//эмулируем выполнение задачи 0.1с
    //=======================================================

    $_SESSION['step']++;

    $done = $_SESSION['step']>=$_SESSION['total'];
    $result=[
        'progress'=> $done ? 100 : round($_SESSION['step'] / $_SESSION['total'] * 100),
        'done'=> $done,
    ];
    if ($done) {
        unset($_SESSION['step'],$_SESSION['total']);
    }
    echo json_encode($result);
    exit;

}
```

### Шаг 4. Опрашиваем сервер

При нажатии кнопки сбрасываем прогресс и отправляем запросы step. После каждого ответа обновляем индикатор. При завершении задачи или ошибке цикл прекращается.

```javascript
        const API = 'api.php' ;
        const bar = document.getElementById('bar') ;// сама красная полоска прогресса
        const status = document.getElementById('status'); // текст статуса под полоской
        
        //обработчик нажатой кнопки (async нужен, чтобы внутри работал await)
        document.getElementById('start').onclick = async () => {
            
            bar.style.width = '0%';
            bar.textContent = '0%';
            status.textContent = 'Работаю';

            // по хорошему в апи закинуть сброс
            await fetch(`${API}?action=reset`);
            //запустить вечный цикл и опрашивать сервер (метод Short Polling)
            while(true){
                try {
                    const res = await fetch(`${API}?action=step`);
                    const data = await res.json();
                    console.log(data);
                    bar.style.width = data.progress+'%';
                    console.log(data.progress);
                    bar.textContent = data.progress+'%';

                    if(data.done){
                        status.textContent = 'Задача завершена';
                        break;
                    }

                } catch (e) {
                    status.textContent = "Ошибка:"+e.message;
                    break;
                }
            }
        };
```


