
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

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    exit("Недопустимый метод запроса");
}

if (
    !isset($_SESSION["token"], $_POST["csrf_token"]) ||
    !is_string($_SESSION["token"]) ||
    !is_string($_POST["csrf_token"]) ||
    !hash_equals($_SESSION["token"], $_POST["csrf_token"])
) {
    http_response_code(403);
    exit("Некорректный CSRF токен");
}

if (
    !isset($_POST["status"], $_POST["ticket_id"]) ||
    !is_string($_POST["status"]) ||
    !is_string($_POST["ticket_id"])
) {
    http_response_code(400);
    exit("Некорректно введены данные");
}

$ticket_id = filter_var($_POST["ticket_id"], FILTER_VALIDATE_INT);

if ($ticket_id === false || $ticket_id <= 0) {
    http_response_code(400);
    exit("Некорректный ID заявки");
}

$allowed_statuses = ["new", "in_work", "updated", "closed"];
$status = $_POST["status"];

if (!in_array($status, $allowed_statuses, true)) {
    http_response_code(400);
    exit("Недопустимый статус");
}

require_once "config/db.php";

try {
    $sql = "SELECT Id FROM tickets WHERE Id = :ticket_id";
    $stmt = $conn->prepare($sql);
    $stmt->execute(["ticket_id" => $ticket_id]);

    if ($stmt->fetchColumn() === false) {
        http_response_code(404);
        exit("Заявка не найдена");
    }

    $sql = "UPDATE tickets SET Ticket_Status = :status WHERE Id = :ticket_id";
    $stmt = $conn->prepare($sql);

    $stmt->execute([
        "status" => $status,
        "ticket_id" => $ticket_id
    ]);

    header("Location: ticket.php?id=" . $ticket_id, true, 303);
    exit();
}

catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Ошибка при обновлении статуса заявки");
}
