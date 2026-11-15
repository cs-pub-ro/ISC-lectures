<?php
if (isset($_GET['login'])) {
    setcookie('role', 'user', ['path' => '/', 'samesite' => 'Lax']);
    header('Location: cookie.php');
    exit;
}

if (isset($_GET['logout'])) {
    setcookie('role', '', ['expires' => time() - 3600, 'path' => '/']);
    header('Location: cookie.php');
    exit;
}

$role = $_COOKIE['role'] ?? 'guest';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>ISC — plain cookie</title>
</head>
<body>
  <h1>Plain cookie</h1>

  <p>Role: <b><?= htmlspecialchars((string) $role) ?></b></p>
  <p>Raw cookie: <code><?= htmlspecialchars((string) ($_COOKIE['role'] ?? '(none)')) ?></code></p>

  <p>
    <a href="?login=1">log in</a> ·
    <a href="?logout=1">log out</a> ·
    <a href="index.php">back</a>
  </p>

  <p>
    <strong>Try:</strong> DevTools &rarr; Application &rarr; Cookies &rarr;
    change <code>role</code> to <code>admin</code>, then reload.
  </p>
</body>
</html>
