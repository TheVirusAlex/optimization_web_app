<?php

session_start();
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
//обработчик ресет
if($action==='reset'){
    unset($_SESSION['step'],$_SESSION['total']);
    echo json_encode(['ok'=>true]);
    exit;
}
// обработчик шагов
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
http_response_code(400);
echo json_encode(['error'=>'UNK']);
?>