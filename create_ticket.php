<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php", true, 303);
    exit();
}

require_once "config/db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!isset($_SESSION["token"], $_POST["csrf_token"]) || !is_string($_SESSION["token"]) || !is_string($_POST["csrf_token"]) || !hash_equals($_SESSION["token"], $_POST["csrf_token"])) {
        http_response_code(403);
        exit("Некорректный CSRF токен");
    }

    if (!isset($_POST["title"], $_POST["description"]) || !is_string($_POST["title"]) || !is_string($_POST["description"])) {
        http_response_code(400);
        exit("Некорректно введены данные, либо какие-то поля пустые");
    }

    $title = trim($_POST["title"]);
    $description = trim($_POST["description"]);
    $user_id = $_SESSION["user_id"];

    $errors = [];

    if (empty($title)) {
        $errors[] = "Заголовк заявки не может быть пустым";
    }

    elseif (mb_strlen($title) < 5 || mb_strlen($title) > 255) {
        $errors[] = "Заголовк не может быть меньше 5 символов и больше 255 символов";
    }


    if (empty($description)) {
        $errors[] = "Описание заявки не может быть пустым";
    }

    elseif (mb_strlen($description) < 10 || mb_strlen($description) > 5000) {
        $errors[] = "Описание не может быть меньше 10 символов и больше 5000 символов";
    }


    if (empty($errors)) {
        try {
            $sql = "INSERT INTO tickets (Title, Description, User_ID) VALUES (:title, :description, :user_id)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                "title" => $title,
                "description" => $description,
                "user_id" => $user_id
            ]);

            header("Location: account.php", true, 303);
            exit();
        }
        catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            $errors[] = "Ошибка при обращении к базе данных";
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <form action="" method="POST">
        <input type="text" name="title" placeholder="Title">
        <textarea name="description" id="description"></textarea>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["token"], ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">Отправить заявку</button>
    </form>
</body>
</html>