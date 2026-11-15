<?php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

$cookieRole = $_COOKIE['role'] ?? '—';
$sessionRole = $_SESSION['role'] ?? '—';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>ISC — cookies &amp; sessions</title>
</head>
<body>
  <h1>Cookies &amp; sessions</h1>

  <p>Plain cookie <code>role</code>: <b><?= htmlspecialchars((string) $cookieRole) ?></b></p>
  <p>Server-side session role: <b><?= htmlspecialchars((string) $sessionRole) ?></b></p>

  <ul>
    <li><a href="cookie.php">Cookie demo — client-side state</a></li>
    <li><a href="session.php">Session demo — server-side state</a></li>
    <li><a href="flags.php">Cookie flags</a></li>
  </ul>
</body>
</html>
