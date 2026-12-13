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
    <title>Все заявки — точка.</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="workspace">
    <aside class="sidebar">
        <a class="logo" href="account.php"><span class="logo-mark"></span>точка.</a>
        <p class="sidebar-label">РАБОЧЕЕ ПРОСТРАНСТВО</p>
        <nav class="sidebar-nav">
            <a class="nav-link " href="account.php"><span>▤</span>Мои заявки</a>
            <a class="nav-link " href="create_ticket.php"><span>＋</span>Создать заявку</a>
            <?php if (($_SESSION["role"] ?? "") === "admin"): ?>
                <a class="nav-link active" href="admin.php"><span>▦</span>Все заявки</a>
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
        <header class="topbar">Рабочее пространство &nbsp;/&nbsp; Все заявки</header>
        <main class="content">
            <div class="page-heading">
                <div><h1>Все заявки</h1><p>Управляйте обращениями пользователей.</p></div>
            </div>
            <div class="filter-bar">
                <div class="filters">
                    <?php foreach ($statuses as $key => $label): ?>
                        <a class="filter <?= $status === $key ? 'selected' : '' ?>" href="admin.php?status=<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
                    <?php endforeach; ?>
                </div>
                <span>Найдено: <?= $total_tickets ?></span>
            </div>
            <div class="table-card">
                <div class="table-scroll">
                    <table class="ticket-table admin-table">
                        <thead><tr><th>Номер</th><th>Заявка</th><th>Автор</th><th>Статус</th><th>Создана</th><th>Обновлена</th></tr></thead>
                        <tbody>
                        <?php if (!empty($tickets)): ?>
                            <?php foreach ($tickets as $ticket): ?>
                                <tr>
                                    <td class="ticket-number">#<?= (int)$ticket["Id"] ?></td>
                                    <td><a class="ticket-title" href="ticket.php?id=<?= (int)$ticket["Id"] ?>"><?= htmlspecialchars($ticket["Title"], ENT_QUOTES, "UTF-8") ?></a><span class="ticket-description"><?= htmlspecialchars($ticket["Description"], ENT_QUOTES, "UTF-8") ?></span></td>
                                    <td><?= htmlspecialchars($ticket["Name"], ENT_QUOTES, "UTF-8") ?></td>
                                    <td><span class="status status-<?= htmlspecialchars($ticket["Ticket_Status"], ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars($statuses[$ticket["Ticket_Status"]] ?? $ticket["Ticket_Status"], ENT_QUOTES, "UTF-8") ?></span></td>
                                    <td class="date"><?= htmlspecialchars($ticket["CreatedAt"], ENT_QUOTES, "UTF-8") ?></td>
                                    <td class="date"><?= htmlspecialchars($ticket["UpdatedAt"], ENT_QUOTES, "UTF-8") ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td class="empty-state" colspan="6">Заявок пока нет</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="table-footer">
                    <span>Страница <?= $page ?> из <?= $total_pages ?></span>
                    <div class="pagination">
                        <?php if ($page > 1): ?><a href="admin.php?status=<?= $status ?>&amp;page=<?= $page - 1 ?>">‹</a><?php endif; ?>
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <?php if ($i === $page): ?><strong><?= $i ?></strong><?php else: ?><a href="admin.php?status=<?= $status ?>&amp;page=<?= $i ?>"><?= $i ?></a><?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($page < $total_pages): ?><a href="admin.php?status=<?= $status ?>&amp;page=<?= $page + 1 ?>">›</a><?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
