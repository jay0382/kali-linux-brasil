<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    file_put_contents(__DIR__ . '/logs.txt', print_r($_POST, true), FILE_APPEND);
    echo json_encode(['status'=>'ok']);
    exit;
}
?>
