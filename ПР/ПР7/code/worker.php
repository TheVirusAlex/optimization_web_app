<?php
header('Content-type: application/json');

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

?>