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

    if (!isset($_POST["username"], $_POST["email"], $_POST["password"], $_POST["password_repeat"]) || !is_string($_POST["username"]) || !is_string($_POST["email"]) || !is_string($_POST["password"]) || !is_string($_POST["password_repeat"])) {
        http_response_code(400);
        exit("Некорректно введены данные, либо какие-то поля пустые");
    }
    
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $password_repeat = $_POST["password_repeat"];

    $errors = [];

    if (empty($username)) {
        $errors[] = "Не заполнено имя пользователя";
    }

    elseif (mb_strlen($username) < 2 || mb_strlen($username) > 20) {
        $errors[] = "Имя пользователя должно содерджать от 2 до 20 символов"; 
    }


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

    if ($password_repeat === "") {
    $errors[] = "Повторите пароль";
    }

    elseif ($password !== $password_repeat) {
        $errors[] = "Пароли не совпадают";
    }

    if (empty($errors)) {
        try {
            $stmt = $conn->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);

            $exists = (bool) $stmt->fetchColumn();

            if ($exists) {
                $errors[] = "Почта уже существует";
            }
        }
        catch (PDOException $e){

            error_log($e->getMessage());
            http_response_code(500);
            $errors[] = "Ошибка при обращении к базе данных";
        }
    }
 

    if (empty($errors)) {
        try {
            $sql = "INSERT INTO users(Name, Email, PasswordsHash) VALUES (:username, :email, :passwordhash);";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                "username" => $username,
                "email" => $email,
                "passwordhash" => password_hash($password, PASSWORD_DEFAULT)
            ]);

            header("Location: login.php", true, 303);
            exit();
        }
        catch (PDOException $e) {
            $err_email = $e->errorInfo[1] ?? null;
            if ($err_email === 1062) {
                $errors[] = "Почта уже существует";
            }
            else {
                error_log($e->getMessage());
                http_response_code(500);
                $errors[] = "Ошибка при обращении к базе данных";
            }
            
        }
        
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
    <title>Создать аккаунт — точка.</title>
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
                <h1>Начните с точки.</h1>
                <p>Создавайте обращения, следите за их статусом<br>и получайте ответы в одном пространстве.</p>
            </div>
            <div class="hero-steps">
                <div><span>01</span><strong>Создайте заявку</strong></div>
                <div><span>02</span><strong>Следите за статусом</strong></div>
                <div><span>03</span><strong>Получите ответ</strong></div>
            </div>
        </section>
        <main class="auth-content auth-register">
            <div class="auth-form">
                <h2>Создать аккаунт</h2>
                <p class="subtitle">Зарегистрируйтесь, чтобы отправлять заявки.</p>
                <form action="" method="POST">
            <label>Ваше имя<input type="text" name="username" placeholder="Введите имя"></label>
            <label>Электронная почта<input type="email" name="email" placeholder="name@example.com"></label>
            <label for="password">Пароль</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" placeholder="Введите пароль">
                        <button class="password-toggle" type="button" data-password-target="password" aria-label="Показать пароль" aria-pressed="false" hidden>Показать</button>
                    </div>
            <label for="password_repeat">Повторите пароль</label>
                    <div class="password-field">
                        <input type="password" id="password_repeat" name="password_repeat" placeholder="Введите пароль ещё раз">
                        <button class="password-toggle" type="button" data-password-target="password_repeat" aria-label="Показать повторный пароль" aria-pressed="false" hidden>Показать</button>
                    </div>
            <p class="field-hint">Минимум 8 символов</p>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["token"], ENT_QUOTES, "UTF-8") ?>">
                    <button class="button primary full" type="submit">Зарегистрироваться</button>
                </form>
                <p class="auth-switch">Уже есть аккаунт? &nbsp; <a href="login.php">Войти</a></p>
            </div>
            <footer>точка. &nbsp;/&nbsp; Сервис обработки заявок</footer>
        </main>
    </div>
    <script src="script.js" defer></script>
</body>
</html>
