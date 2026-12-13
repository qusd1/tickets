
<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php", true, 303);
    exit();
}

if (($_SESSION["role"] ?? "") !== "admin") {
    http_response_code(403);
    exit("Нет прав доступа");
}

require_once "config/db.php";

$statuses = ["all" => "Все заявки", "new" => "Новая", "in_work" => "В работе", "updated" => "Обновлена", "closed" => "Закрыта"];

$status = $_GET["status"] ?? "all";

if (!is_string($status) || !array_key_exists($status, $statuses)) {
    http_response_code(400);
    exit("Некорректный статус");
}

$page = filter_var($_GET["page"] ?? "1", FILTER_VALIDATE_INT);

if ($page === false || $page <= 0) {
    http_response_code(400);
    exit("Некорректный номер страницы");
}

$limit = 10;

$where = "";
$params = [];

if ($status !== "all") {
    $where = "WHERE tickets.Ticket_Status = :status";
    $params["status"] = $status;
}

try {
    $sql = "SELECT COUNT(*) FROM tickets $where";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $total_tickets = (int)$stmt->fetchColumn();

    $total_pages = max(1, (int)ceil($total_tickets / $limit));

    if ($page > $total_pages) {
        header("Location: admin.php?status=" . $status . "&page=" . $total_pages, true, 303);
        exit();
    }

    $offset = ($page - 1) * $limit;

    $sql = "SELECT tickets.Id, tickets.Title, tickets.Description, tickets.Ticket_Status, tickets.CreatedAt, tickets.UpdatedAt, users.Name FROM tickets JOIN users ON tickets.User_ID = users.Id $where ORDER BY tickets.CreatedAt DESC, tickets.Id DESC LIMIT :limit OFFSET :offset";

    $stmt = $conn->prepare($sql);

    if ($status !== "all") {
        $stmt->bindValue(":status", $status, PDO::PARAM_STR);
    }

    $stmt->bindValue(":limit", $limit, PDO::PARAM_INT);
    $stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
    $stmt->execute();

    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Ошибка при обращении к базе данных");
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора</title>
</head>
<body>
    <nav>
        <a href="account.php">Личный кабинет</a>
        <a href="admin.php">Панель администратора</a>
    </nav>

    <form action="logout.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["token"], ENT_QUOTES, "UTF-8") ?>">
        <button type="submit">Выйти из аккаунта</button>
    </form>

    <h1>Все заявки пользователей</h1>

    <form action="admin.php" method="GET">
        <select name="status">
            <option value="all" <?= $status === "all" ? "selected" : "" ?>>Все заявки</option>
            <option value="new" <?= $status === "new" ? "selected" : "" ?>>Новые</option>
            <option value="in_work" <?= $status === "in_work" ? "selected" : "" ?>>В работе</option>
            <option value="updated" <?= $status === "updated" ? "selected" : "" ?>>Обновлённые</option>
            <option value="closed" <?= $status === "closed" ? "selected" : "" ?>>Закрытые</option>
        </select>
        <button type="submit">Применить фильтр</button>
    </form>

    <p>Найдено заявок: <?= $total_tickets ?></p>

    <div class="tickets">
        <?php
            if (!empty($tickets)) {
                foreach ($tickets as $ticket) {
                    echo '<div class="ticket">';
                    echo "<h2>" . htmlspecialchars($ticket["Title"]) . "</h2>";
                    echo "<p>Заявка №" . (int)$ticket["Id"] . "</p>";
                    echo "<p>Автор: " . htmlspecialchars($ticket["Name"]) . "</p>";
                    echo "<p>Статус: " . htmlspecialchars($statuses[$ticket["Ticket_Status"]]) . "</p>";
                    echo "<p>" . nl2br(htmlspecialchars($ticket["Description"])) . "</p>";
                    echo "<p>Создана: " . htmlspecialchars($ticket["CreatedAt"]) . "</p>";
                    echo "<p>Обновлена: " . htmlspecialchars($ticket["UpdatedAt"]) . "</p>";
                    echo '<a href="ticket.php?id=' . (int)$ticket["Id"] . '">Подробнее</a>';
                    echo "</div>";
                }
            }

            else {
                echo "Тикетов пока нет";
            }
        ?>
    </div>

    <div class="pagination">
        <?php
            if ($page > 1) {
                echo '<a href="admin.php?status=' . $status . '&amp;page=' . ($page - 1) . '">Назад</a> ';
            }

            for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++) {
                if ($i === $page) {
                    echo "<strong>$i</strong> ";
                }
                else {
                    echo '<a href="admin.php?status=' . $status . '&amp;page=' . $i . '">' . $i . '</a> ';
                }
            }

            if ($page < $total_pages) {
                echo '<a href="admin.php?status=' . $status . '&amp;page=' . ($page + 1) . '">Вперёд</a>';
            }
        ?>
    </div>

    <p>Страница <?= $page ?> из <?= $total_pages ?></p>
</body>
</html>
