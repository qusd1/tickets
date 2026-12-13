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
            http_response_code(500);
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
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в аккаунт — точка.</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <div class="auth-layout">
        <section class="auth-hero">
            <img class="hero-ellipse ellipse-main" src="assets/ellipse-main.svg" alt="">
            <img class="hero-ellipse ellipse-left" src="assets/ellipse-left.svg" alt="">
            <img class="hero-ellipse ellipse-right" src="assets/ellipse-right.svg" alt="">
            <a class="logo logo-light" href="login.php"><span class="logo-mark"></span>точка.</a>
            <div class="hero-copy">
                <span class="hero-tag">Поддержка без сложностей</span>
                <h1>Решения ближе,<br>чем кажется.</h1>
                <p>Создавайте обращения, следите за их статусом<br>и получайте ответы в одном пространстве.</p>
            </div>
            <div class="hero-steps">
                <div><span>01</span><strong>Создайте заявку</strong></div>
                <div><span>02</span><strong>Следите за статусом</strong></div>
                <div><span>03</span><strong>Получите ответ</strong></div>
            </div>
        </section>
        <main class="auth-content auth-login">
            <div class="auth-form">
                <h2>Вход в аккаунт</h2>
                <p class="subtitle">Войдите, чтобы продолжить работу с заявками.</p>
                <form action="" method="POST">
            <label>Электронная почта<input type="email" name="email" placeholder="name@example.com"></label>
            <label for="password">Пароль</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" placeholder="Введите пароль">
                        <button class="password-toggle" type="button" data-password-target="password" aria-label="Показать пароль" aria-pressed="false" hidden>Показать</button>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["token"], ENT_QUOTES, "UTF-8") ?>">
                    <button class="button primary full" type="submit">Войти</button>
                </form>
                <p class="auth-switch">Нет аккаунта? &nbsp; <a href="register.php">Зарегистрироваться</a></p>
            </div>
            <footer>точка. &nbsp;/&nbsp; Сервис обработки заявок</footer>
        </main>
    </div>
    <script src="script.js" defer></script>
</body>
</html>
