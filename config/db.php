<?php

try {
    $conn = new PDO("mysql:host=localhost;dbname=tickets_db", "root", "");
}

catch (PDOException $e) {
    echo "Ошибка " . $e->getMessage();
}