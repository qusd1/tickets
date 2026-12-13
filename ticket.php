<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php", true, 303);
    exit();
}

if (!isset($_GET["id"]) || !is_string($_GET["id"])) {
    http_response_code(400);
    exit("Некорректный ID заявки");
}

$id = filter_var($_GET["id"], FILTER_VALIDATE_INT);

if ($id === false || $id <= 0) {
    http_response_code(400);
    exit("Некорректный ID заявки");
}

require_once "config/db.php";

try {
    $sql = "SELECT * FROM tickets WHERE Id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute(["id" => $id]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ticket === false) {
        http_response_code(404);
        exit("Такого тикета нет");
    }
}
catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Ошибка при обращении к базе данных");
}

$user_id = (int)$_SESSION["user_id"];
$owner_id = (int)$ticket["User_ID"];
$role = $_SESSION["role"] ?? "";

if ($user_id !== $owner_id && $role !== "admin") {
    http_response_code(403);
    exit("Нет прав доступа");
}

$errors = [];
$message = "";
$statuses = ["new" => "Новая", "in_work" => "В работе", "updated" => "Обновлена", "closed" => "Закрыта"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!isset($_SESSION["token"], $_POST["csrf_token"]) || !is_string($_SESSION["token"]) || !is_string($_POST["csrf_token"]) || !hash_equals($_SESSION["token"], $_POST["csrf_token"])) {
        http_response_code(403);
        exit("Некорректный CSRF токен");
    }

    if (!isset($_POST["message"]) || !is_string($_POST["message"])) {
        http_response_code(400);
        exit("Некорректно введены данные");
    }

    $message = trim($_POST["message"]);

    if ($message === "") {
        $errors[] = "Комментарий не может быть пустым";
    }

    elseif (mb_strlen($message) > 5000) {
        $errors[] = "Комментарий не может быть больше 5000 символов";
    }

    if (empty($errors)) {
        try {
            $sql = "INSERT INTO comments (Message, User_ID, Ticket_ID) VALUES (:message, :user_id, :ticket_id)";
            $stmt = $conn->prepare($sql);
            $stmt->execute(["message" => $message, "user_id" => $user_id, "ticket_id" => $id]);

            header("Location: ticket.php?id=" . $id, true, 303);
            exit();
        }
        catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            exit("Ошибка при добавлении комментария");
        }
    }
}

try {
    $sql = "SELECT comments.Id, comments.Message, comments.CreatedAt, users.Name, users.Role FROM comments JOIN users ON comments.User_ID = users.Id WHERE comments.Ticket_ID = :id ORDER BY comments.CreatedAt ASC, comments.Id ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute(["id" => $id]);
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Ошибка при получении комментариев");
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Заявка — точка.</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="workspace">
    <aside class="sidebar">
        <a class="logo" href="account.php"><span class="logo-mark"></span>точка.</a>
        <p class="sidebar-label">РАБОЧЕЕ ПРОСТРАНСТВО</p>
        <nav class="sidebar-nav">
            <a class="nav-link active" href="account.php"><span>▤</span>Мои заявки</a>
            <a class="nav-link " href="create_ticket.php"><span>＋</span>Создать заявку</a>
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
        <header class="topbar">Рабочее пространство &nbsp;/&nbsp; Мои заявки</header>
        <main class="content">
            <div class="page-heading">
                <div><h1><?= htmlspecialchars($ticket["Title"], ENT_QUOTES, "UTF-8") ?></h1><p>Заявка #<?= (int)$ticket["Id"] ?> &nbsp;·&nbsp; <?= htmlspecialchars($ticket["CreatedAt"], ENT_QUOTES, "UTF-8") ?></p></div>
                <span class="status status-<?= htmlspecialchars($ticket["Ticket_Status"], ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars($statuses[$ticket["Ticket_Status"]] ?? $ticket["Ticket_Status"], ENT_QUOTES, "UTF-8") ?></span>
            </div>
            <div class="ticket-layout">
                <div class="ticket-main">
                    <section class="panel ticket-summary">
                        <h2>Описание обращения</h2>
                        <p><?= nl2br(htmlspecialchars($ticket["Description"], ENT_QUOTES, "UTF-8")) ?></p>
                        <a class="back-link" href="account.php">← &nbsp;К списку заявок</a>
                    </section>
                    <section class="panel comments-panel">
                        <div class="section-heading"><h2>Комментарии</h2><span><?= count($comments) ?> сообщений</span></div>
                        <?php if (!empty($comments)): ?>
                            <?php foreach ($comments as $comment): ?>
                                <div class="comment">
                                    <span class="avatar <?= $comment["Role"] === "admin" ? 'avatar-admin' : '' ?>">●</span>
                                    <div class="comment-content">
                                        <div class="comment-meta"><strong><?= htmlspecialchars($comment["Name"], ENT_QUOTES, "UTF-8") ?></strong><?php if ($comment["Role"] === "admin"): ?><span class="admin-label">Администратор</span><?php endif; ?><time><?= htmlspecialchars($comment["CreatedAt"], ENT_QUOTES, "UTF-8") ?></time></div>
                                        <p class="comment-message <?= $comment["Role"] === "admin" ? 'admin-message' : '' ?>"><?= nl2br(htmlspecialchars($comment["Message"], ENT_QUOTES, "UTF-8")) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?><p class="empty-comments">Комментариев пока нет</p><?php endif; ?>
                        <?php if (!empty($errors)): ?>
                            <div class="form-errors"><?php foreach ($errors as $error): ?><p><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></p><?php endforeach; ?></div>
                        <?php endif; ?>
                        <form class="comment-form" action="ticket.php?id=<?= $id ?>" method="POST">
                            <label>Ваш комментарий<textarea name="message" id="message" maxlength="5000" placeholder="Напишите сообщение…" required><?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?></textarea></label>
                            <span class="character-count" data-count-for="message" hidden></span>
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["token"], ENT_QUOTES, "UTF-8") ?>">
                            <button class="button primary" type="submit">Отправить</button>
                        </form>
                    </section>
                </div>
                <aside class="panel details-panel">
                    <h2>Детали заявки</h2>
                    <dl><div><dt>Номер</dt><dd>#<?= (int)$ticket["Id"] ?></dd></div><div><dt>Создана</dt><dd><?= htmlspecialchars($ticket["CreatedAt"], ENT_QUOTES, "UTF-8") ?></dd></div><div><dt>Обновлена</dt><dd><?= htmlspecialchars($ticket["UpdatedAt"], ENT_QUOTES, "UTF-8") ?></dd></div><div><dt>Статус</dt><dd><span class="status status-<?= htmlspecialchars($ticket["Ticket_Status"], ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars($statuses[$ticket["Ticket_Status"]] ?? $ticket["Ticket_Status"], ENT_QUOTES, "UTF-8") ?></span></dd></div></dl>
                    <?php if ($role === "admin"): ?>
                        <form class="status-form" action="update_status.php" method="POST">
                            <label>Изменить статус<select name="status">
                                <option value="new" <?= $ticket["Ticket_Status"] === "new" ? "selected" : "" ?>>Новая</option>
                                <option value="in_work" <?= $ticket["Ticket_Status"] === "in_work" ? "selected" : "" ?>>В работе</option>
                                <option value="updated" <?= $ticket["Ticket_Status"] === "updated" ? "selected" : "" ?>>Обновлена</option>
                                <option value="closed" <?= $ticket["Ticket_Status"] === "closed" ? "selected" : "" ?>>Закрыта</option>
                            </select></label>
                            <input type="hidden" name="ticket_id" value="<?= $id ?>">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["token"], ENT_QUOTES, "UTF-8") ?>">
                            <button class="button primary full" type="submit">Сохранить</button>
                        </form>
                    <?php endif; ?>
                </aside>
            </div>
        </main>
    </div>
    <script src="script.js" defer></script>
</body>
</html>
