<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php", true, 303);
    exit();
}

require_once "config/db.php";

$user_id = (int)$_SESSION["user_id"];
$role = $_SESSION["role"] ?? "";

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

$where = "WHERE User_ID = :user_id";
$params = ["user_id" => $user_id];

if ($status !== "all") {
    $where .= " AND Ticket_Status = :status";
    $params["status"] = $status;
}

try {
    $sql = "SELECT COUNT(*) FROM tickets $where";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $total_tickets = (int)$stmt->fetchColumn();

    $total_pages = max(1, (int)ceil($total_tickets / $limit));

    if ($page > $total_pages) {
        header("Location: account.php?status=" . $status . "&page=" . $total_pages, true, 303);
        exit();
    }

    $offset = ($page - 1) * $limit;

    $sql = "SELECT Id, Title, Ticket_Status, Description, CreatedAt FROM tickets $where ORDER BY CreatedAt DESC, Id DESC LIMIT :limit OFFSET :offset";
    $stmt = $conn->prepare($sql);

    $stmt->bindValue(":user_id", $user_id, PDO::PARAM_INT);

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
    <title>Мои заявки — точка.</title>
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
                <div><h1>Мои заявки</h1><p>Отслеживайте свои обращения и ответы поддержки.</p></div>
                <a class="button primary" href="create_ticket.php">＋ &nbsp;Создать заявку</a>
            </div>
            <div class="filter-bar">
                <div class="filters">
                    <?php foreach ($statuses as $key => $label): ?>
                        <a class="filter <?= $status === $key ? 'selected' : '' ?>" href="account.php?status=<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
                    <?php endforeach; ?>
                </div>
                <span>Найдено: <?= $total_tickets ?></span>
            </div>
            <div class="table-card">
                <div class="table-scroll">
                    <table class="ticket-table ">
                        <thead><tr><th>Номер</th><th>Заявка</th><th>Статус</th><th>Создана</th><th></th></tr></thead>
                        <tbody>
                        <?php if (!empty($tickets)): ?>
                            <?php foreach ($tickets as $ticket): ?>
                                <tr>
                                    <td class="ticket-number">#<?= (int)$ticket["Id"] ?></td>
                                    <td><a class="ticket-title" href="ticket.php?id=<?= (int)$ticket["Id"] ?>"><?= htmlspecialchars($ticket["Title"], ENT_QUOTES, "UTF-8") ?></a><span class="ticket-description"><?= htmlspecialchars($ticket["Description"], ENT_QUOTES, "UTF-8") ?></span></td>
                                    <td><span class="status status-<?= htmlspecialchars($ticket["Ticket_Status"], ENT_QUOTES, "UTF-8") ?>"><?= htmlspecialchars($statuses[$ticket["Ticket_Status"]] ?? $ticket["Ticket_Status"], ENT_QUOTES, "UTF-8") ?></span></td>
                                    <td class="date"><?= htmlspecialchars($ticket["CreatedAt"], ENT_QUOTES, "UTF-8") ?></td>
                                    <td><a class="row-arrow" href="ticket.php?id=<?= (int)$ticket["Id"] ?>" aria-label="Открыть заявку">→</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td class="empty-state" colspan="5">Заявок пока нет</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="table-footer">
                    <span>Страница <?= $page ?> из <?= $total_pages ?></span>
                    <div class="pagination">
                        <?php if ($page > 1): ?><a href="account.php?status=<?= $status ?>&amp;page=<?= $page - 1 ?>">‹</a><?php endif; ?>
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <?php if ($i === $page): ?><strong><?= $i ?></strong><?php else: ?><a href="account.php?status=<?= $status ?>&amp;page=<?= $i ?>"><?= $i ?></a><?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($page < $total_pages): ?><a href="account.php?status=<?= $status ?>&amp;page=<?= $page + 1 ?>">›</a><?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
