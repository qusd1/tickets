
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
    <title>Заявка №<?= (int)$ticket["Id"] ?></title>
</head>
<body>
    <nav>
        <a href="account.php">Личный кабинет</a>
        <?php if ($role === "admin"): ?>
            <a href="admin.php">Панель администратора</a>
        <?php endif; ?>
    </nav>

    <div class="ticket">
        <h1><?= htmlspecialchars($ticket["Title"]) ?></h1>
        <p>Заявка №<?= (int)$ticket["Id"] ?></p>
        <p>Статус: <?= htmlspecialchars($statuses[$ticket["Ticket_Status"]] ?? $ticket["Ticket_Status"]) ?></p>
        <p><?= nl2br(htmlspecialchars($ticket["Description"])) ?></p>
        <p>Создана: <?= htmlspecialchars($ticket["CreatedAt"]) ?></p>
        <p>Обновлена: <?= htmlspecialchars($ticket["UpdatedAt"]) ?></p>
    </div>

    <div class="messenger">
        <h2>Комментарии</h2>
        <?php
            if (!empty($comments)) {
                foreach ($comments as $comment) {
                    echo '<div class="comment">';
                    echo "<strong>" . htmlspecialchars($comment["Name"]) . "</strong>";

                    if ($comment["Role"] === "admin") {
                        echo " Администратор";
                    }

                    echo "<p>" . nl2br(htmlspecialchars($comment["Message"])) . "</p>";
                    echo "<small>" . htmlspecialchars($comment["CreatedAt"]) . "</small>";
                    echo "</div>";
                }
            }
            else {
                echo "Комментариев пока нет";
            }
        ?>
    </div>

    <?php
        if (!empty($errors)) {
            foreach ($errors as $error) {
                echo htmlspecialchars($error) . "<br>";
            }
        }
    ?>

    <form action="ticket.php?id=<?= $id ?>" method="POST">
        <textarea name="message" id="message" maxlength="5000" placeholder="Напишите комментарий" required><?= htmlspecialchars($message) ?></textarea>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["token"], ENT_QUOTES, "UTF-8") ?>">
        <button type="submit">Отправить сообщение</button>
    </form>

    <?php if ($role === "admin"): ?>
        <form action="update_status.php" method="POST">
            <select name="status">
                <option value="new" <?= $ticket["Ticket_Status"] === "new" ? "selected" : "" ?>>Новая</option>
                <option value="in_work" <?= $ticket["Ticket_Status"] === "in_work" ? "selected" : "" ?>>В работе</option>
                <option value="updated" <?= $ticket["Ticket_Status"] === "updated" ? "selected" : "" ?>>Обновлена</option>
                <option value="closed" <?= $ticket["Ticket_Status"] === "closed" ? "selected" : "" ?>>Закрыта</option>
            </select>
            <input type="hidden" name="ticket_id" value="<?= $id ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["token"], ENT_QUOTES, "UTF-8") ?>">
            <button type="submit">Изменить статус</button>
        </form>
    <?php endif; ?>
</body>
</html>
