<?php
// Fixed: the user input is a single argument, never shell syntax.
$host = $_GET['host'] ?? '127.0.0.1';
$cmd = 'getent hosts ' . escapeshellarg($host);
$output = shell_exec($cmd);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>ISC — lookup (safe)</title>
</head>
<body>
  <h1>Host lookup — escapeshellarg()</h1>

  <p>Command: <code><?= htmlspecialchars($cmd) ?></code></p>
  <pre><?= htmlspecialchars((string) $output) ?: '(no output)' ?></pre>

  <p><a href="index.php">back</a></p>
</body>
</html>
