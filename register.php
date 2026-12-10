<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <form action="" method="POST">
        <input type="text" name="username" placeholder="Username">
        <input type="email" name="email" placeholder="Email">
        <input type="password" name="password" placeholder="Password">
        <button type="submit">Зарегистрироваться</button>
    </form>
</body>
</html>

<?php

require_once "config/db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $errors = [];

    if (mb_strlen($username) < 2 || mb_strlen($username) > 20) {
        $errors[] = "Имя пользователя должно содерджать от 2 до 20 символов"; 
    }

    if (empty($username)) {
        $errors[] = "Не заполнено имя пользователя";
    }

    if (empty($email)) {
        $errors[] = "Не заполнена почта";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Некорректно ведена почта";
    }
    
    if (mb_strlen($email) > 100) {
        $errors[] = "Длина почты превышеает 100 символов";
    }

    $stmt = $conn->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);

    $exists = (bool) $stmt->fetchColumn();

    if ($exists) {
        $errors[] = "Почта уже существует";
    }

    if (empty($password)) {
        $errors[] = "Не заполнен пароль";
    }

    if (mb_strlen($password) < 8) {
        $errors[] = "Длина пароля должна быть больше 8 символов";
    }

    if (empty($errors)) {
        $sql = "INSERT INTO users(Name, Email, PasswordsHash) VALUES (:username, :email, :passwordhash);";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            "username" => $username,
            "email" => $email,
            "passwordhash" => password_hash($password, PASSWORD_DEFAULT)
        ]);
    }

    else {
        foreach ($errors as $error) {
            echo "$error <br>";
        }
    }
}

