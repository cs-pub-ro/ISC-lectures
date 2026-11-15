<?php
// Bad defense: a blocklist. Newlines are not blocked, so %0A still works.
$host = $_GET['host'] ?? '127.0.0.1';

if (preg_match('/[;|&`$]/', $host)) {
    http_response_code(400);
    exit('Blocked by the filter: ; | & ` $ are not allowed');
}

$cmd = 'getent hosts ' . $host;
$output = shell_exec($cmd);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>ISC — lookup (filtered)</title>
</head>
<body>
  <h1>Host lookup — blocklist</h1>

  <p>Command: <code><?= htmlspecialchars($cmd) ?></code></p>
  <pre><?= htmlspecialchars((string) $output) ?></pre>

  <p><a href="index.php">back</a></p>
</body>
</html>
