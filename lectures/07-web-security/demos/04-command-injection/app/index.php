<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>ISC — command injection</title>
</head>
<body>
  <h1>Command injection demo</h1>

  <ul>
    <li><a href="lookup.php?host=127.0.0.1">lookup.php — vulnerable</a></li>
    <li><a href="safe.php?host=127.0.0.1">safe.php — escapeshellarg()</a></li>
    <li><a href="filtered.php?host=127.0.0.1">filtered.php — blocklist</a></li>
  </ul>

  <p>
    Try <code>lookup.php?host=127.0.0.1;id</code>, then compare with
    <code>safe.php</code>.
  </p>
</body>
</html>
