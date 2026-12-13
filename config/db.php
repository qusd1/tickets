<?php

try {
    $conn = new PDO("mysql:host=localhost;dbname=tickets_db", "root", "");
}

catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Ошибка при обращении к базе данных");
}
