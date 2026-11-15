<?php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

if (isset($_GET['login'])) {
    $_SESSION['role'] = 'user';
    session_regenerate_id(true);
    header('Location: session.php');
    exit;
}

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/']);
    header('Location: session.php');
    exit;
}

$role = $_SESSION['role'] ?? 'guest';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>ISC — server session</title>
</head>
<body>
  <h1>Server-side session</h1>

  <p>Role: <b><?= htmlspecialchars((string) $role) ?></b></p>
  <p>Session ID: <code><?= htmlspecialchars(session_id()) ?></code></p>

  <p>
    <a href="?login=1">log in</a> ·
    <a href="?logout=1">log out</a> ·
    <a href="index.php">back</a>
  </p>

  <p>
    <strong>Try:</strong> <code>document.cookie</code> in the console —
    <code>PHPSESSID</code> is missing (<code>HttpOnly</code>). Copy it from
    DevTools and reuse it with <code>make hijack SID=...</code>.
  </p>
</body>
</html>
