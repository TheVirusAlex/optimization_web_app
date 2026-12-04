<?php
header('Content-type: application/json');

$action = $_GET['action'] ?? '';

// --- Запуск задачи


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

    $php = 'C:\ospanel\modules\php\PHP_8.1\php.exe';
    $cmd = 'php ' . escapeshellarg(__DIR__ .'/worker.php') . ' ' . escapeshellarg($taskId) . '>/dev/null 2>&1 &';

    pclose(popen($cmd, 'r'));

    echo json_encode(["taskId" => $taskId]);

    exit;


}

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

    http_response_code(400);

}
?>