<?php
setcookie('plain', 'visible-to-js', ['path' => '/', 'samesite' => 'Lax']);
setcookie('httponly', 'hidden-from-js', ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
setcookie('samesite_lax', 'cross-site-blocked', ['path' => '/', 'samesite' => 'Lax']);
setcookie('secure_demo', 'https-only', ['path' => '/', 'secure' => true, 'samesite' => 'Lax']);

$seen = $_COOKIE;
ksort($seen);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>ISC — cookie flags</title>
</head>
<body>
  <h1>Cookie flags</h1>

  <p>Reload once: this response sets the cookies, the next request sends them back.</p>

  <p>Server sees (<code>$_COOKIE</code>):</p>
  <pre><?= htmlspecialchars(json_encode($seen, JSON_PRETTY_PRINT) ?: '[]') ?></pre>

  <p>JavaScript sees (<code>document.cookie</code>):</p>
  <pre id="js"></pre>

  <ul>
    <li><code>plain</code> — no flags; JavaScript can read it.</li>
    <li><code>httponly</code> — the server gets it; JavaScript cannot.</li>
    <li><code>samesite_lax</code> — sent on same-site requests, blocked cross-site.</li>
    <li><code>secure_demo</code> — only sent over HTTPS; over plain HTTP it is missing (that is the point).</li>
  </ul>

  <p><a href="index.php">back</a></p>

  <script>
    document.getElementById('js').textContent = document.cookie || '(empty)';
  </script>
</body>
</html>
