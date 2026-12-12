<?php
session_start();
if (empty($_SESSION["token"])) {
    $token = bin2hex(random_bytes(32));
    $_SESSION["token"] = $token;
}

require_once "config/db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!isset($_SESSION["token"], $_POST["csrf_token"]) || !is_string($_SESSION["token"]) || !is_string($_POST["csrf_token"]) || !hash_equals($_SESSION["token"], $_POST["csrf_token"])) {
        http_response_code(403);
        exit("Некорректный CSRF токен");
    }

    if (!isset($_POST["email"], $_POST["password"]) || !is_string($_POST["email"]) || !is_string($_POST["password"])) {
        http_response_code(400);
        exit("Некорректно введены данные, либо какие-то поля пустые");
    }
    
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $errors = [];


    if (empty($email)) {
        $errors[] = "Не заполнена почта";
    }

    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Некорректно ведена почта";
    }
    
    elseif (mb_strlen($email) > 100) {
        $errors[] = "Длина почты превышеает 100 символов";
    }


    if (empty($password)) {
        $errors[] = "Не заполнен пароль";
    }

    elseif (mb_strlen($password) < 8) {
        $errors[] = "Длина пароля должна быть больше 8 символов";
    }

    elseif (strlen($password) > 72) {
        $errors[] = "Слишком длинный пароль";
    }

    elseif (trim($password) === "") {
        $errors[] = "Пароль не может состоять из пробелов";
    }

    elseif (str_contains($password, "\0")) {
        $errors[] = "Так делать нельзя";
    }

    if (empty($errors)) {
        try {
            $stmt = $conn->prepare('SELECT Id, Name, Email, Role, PasswordsHash FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user === false) {
                $errors[] = "Неверная почта или пароль";
            }
            elseif (!password_verify($password, $user["PasswordsHash"])) {
                $errors[] = "Неверная почта или пароль";
            }
        }
        catch (PDOException $e){

            error_log($e->getMessage());
            $errors[] = "Ошибка при обращении к базе данных";
        }
    }


    if (empty($errors)) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["Id"];
        $_SESSION["role"] = $user["Role"];
        $token = bin2hex(random_bytes(32));
        $_SESSION["token"] = $token;

        header("Location: account.php", true, 303);
        exit();
    }

    if(!empty($errors)) {
        foreach ($errors as $error) {
            echo "$error <br>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <form action="" method="POST">
        <input type="email" name="email" placeholder="Email">
        <input type="password" name="password" placeholder="Password">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["token"], ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">Войти</button>
    </form>
</body>
</html>