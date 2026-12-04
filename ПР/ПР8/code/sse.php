<?php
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

//Сообщение для рандома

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


?>