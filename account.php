<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php", true, 303);
    exit();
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
    <form action="logout.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["token"], ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">Выйти из аккаунта</button>
    </form>
</body>
</html>