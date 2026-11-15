<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>ISC — PHP</title>
</head>
<body>
  <h1>PHP demo</h1>

  <ul>
    <li><a href="hello.php?name=Alice">hello.php?name=Alice</a></li>
    <li><a href="hello.php?name=%3Cb%3EAlice%3C/b%3E">HTML injection</a></li>
    <li><a href="hello.php?name=%3Cscript%3Ealert(1)%3C/script%3E">XSS teaser</a></li>
  </ul>

  <p>CGI demo: <a href="http://127.0.0.1:8083/">http://127.0.0.1:8083/</a></p>
</body>
</html>
