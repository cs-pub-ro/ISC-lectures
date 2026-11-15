<?php
// Intentionally vulnerable: user input is concatenated into a shell command.
$host = $_GET['host'] ?? '127.0.0.1';
$cmd = 'getent hosts ' . $host;
$output = shell_exec($cmd);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>ISC — lookup (vulnerable)</title>
</head>
<body>
  <h1>Host lookup — vulnerable</h1>

  <p>Command: <code><?= htmlspecialchars($cmd) ?></code></p>
  <pre><?= htmlspecialchars((string) $output) ?></pre>

  <p><a href="index.php">back</a></p>
</body>
</html>
