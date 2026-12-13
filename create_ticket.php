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

    if ($title === "") {
        $errors[] = "Заголовк заявки не может быть пустым";
    }

    elseif (mb_strlen($title) < 5 || mb_strlen($title) > 255) {
        $errors[] = "Заголовк не может быть меньше 5 символов и больше 255 символов";
    }


    if ($description === "") {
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
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создать заявку — точка.</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="workspace">
    <aside class="sidebar">
        <a class="logo" href="account.php"><span class="logo-mark"></span>точка.</a>
        <p class="sidebar-label">РАБОЧЕЕ ПРОСТРАНСТВО</p>
        <nav class="sidebar-nav">
            <a class="nav-link " href="account.php"><span>▤</span>Мои заявки</a>
            <a class="nav-link active" href="create_ticket.php"><span>＋</span>Создать заявку</a>
            <?php if (($_SESSION["role"] ?? "") === "admin"): ?>
                <a class="nav-link " href="admin.php"><span>▦</span>Все заявки</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-user"><span class="avatar">●</span><div><strong><?= ($_SESSION["role"] ?? "") === "admin" ? "Администратор" : "Пользователь" ?></strong><small>Рабочее пространство</small></div></div>
            <form action="logout.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["token"], ENT_QUOTES, "UTF-8") ?>">
                <button class="logout" type="submit">↪ &nbsp;Выйти из аккаунта</button>
            </form>
        </div>
    </aside>
    <div class="workspace-main">
        <header class="topbar">Рабочее пространство &nbsp;/&nbsp; Создать заявку</header>
        <main class="content">
            <div class="page-heading"><div><h1>Создать заявку</h1><p>Расскажите, с чем возникла проблема.</p></div></div>
            <section class="form-card">
                <h2>Информация о заявке</h2>
                <form action="" method="POST">
                    <label>Заголовок заявки<input type="text" name="title" placeholder="Кратко опишите проблему"></label>
                    <label>Описание<textarea name="description" id="description" placeholder="Подробно расскажите, что произошло..."></textarea></label>
                    <span class="character-count" data-count-for="description" hidden></span>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["token"], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="form-actions"><button class="button primary" type="submit">Отправить заявку</button><a class="button secondary" href="account.php">Отмена</a></div>
                </form>
            </section>
            <a class="back-link" href="account.php">← &nbsp;Вернуться к моим заявкам</a>
        </main>
    </div>
    <script src="script.js" defer></script>
</body>
</html>
