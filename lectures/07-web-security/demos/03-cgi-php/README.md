# Demo 03 — CGI vs PHP

Shows two server-side execution models:

- **CGI**: the web server forks an external process per request and passes the
  request metadata through environment variables.
- **PHP**: the server executes the script in-process (here, `mod_php`) and
  returns only the generated HTML.

## Quick start

```bash
make up
make env
make hello-cgi
make hello
```

- PHP: <http://127.0.0.1:8082/>
- CGI: <http://127.0.0.1:8083/>

## Demo script

### 1. CGI: request metadata as environment variables

```bash
make env
```

Point out `REQUEST_METHOD`, `QUERY_STRING`, `REMOTE_ADDR`, `HTTP_USER_AGENT`.
The web server parsed HTTP; the script only sees the variables.

The same CGI contract in **bash**:

```bash
make hello-cgi
```

`hello.sh` parses `QUERY_STRING`, URL-decodes `name`, and HTML-escapes it before
printing. CGI does not care which language the script is written in.

### 2. PHP: code is executed, not served

```bash
make hello
curl -s http://127.0.0.1:8082/hello.php | head
```

- The response contains rendered HTML, never `<?php`.
- `curl -sI` shows `X-Powered-By: PHP/8.3.x`.

### 3. Reflection / XSS teaser

```bash
make xss
```

Then open the same URL in a browser:

```text
http://127.0.0.1:8082/hello.php?name=<script>alert(1)</script>
```

The `name` parameter is echoed unescaped. This is a 30-second preview of the
XSS section; do not spend the full demo here.

### 4. CGI vs PHP

- CGI is a separate process per request; PHP is a module inside Apache.
- CGI passes metadata via environment variables; PHP exposes it as
  `$_GET`, `$_SERVER`, etc.
- Both end up writing HTML to stdout / the response body.
- Modern PHP deployments use **FastCGI / PHP-FPM** rather than `mod_php`, but
  the security model is the same: the app process is trusted to generate the
  page.

## Expected output

`make env` returns an HTML table with the CGI variables. `make hello-cgi`
returns the bash-generated greeting. `make hello` returns rendered HTML and
`X-Powered-By`. `make xss` returns the unescaped script tag in the body.

## Reset / cleanup

```bash
make down
```

Stateless demo; `make down && make up` is a full reset.

## Files

- `compose.yaml` — two services: PHP (8082) and CGI (8083)
- `php/` — `php:8.3-apache` + `hello.php` (intentionally unescaped)
- `cgi/` — `python:3.12-slim` running `python -m http.server --cgi`
- `cgi/cgi-bin/env.py` — dumps CGI environment variables
- `cgi/cgi-bin/hello.sh` — same thing in **bash**, to show CGI is language-agnostic

## Notes

- `python -m http.server --cgi` is a teaching server, not production. It is
  enough to show the CGI contract without configuring Apache.
- Python 3.12 is pinned because `CGIHTTPRequestHandler` is deprecated in 3.13.
- The image is Debian-based (`-slim`) so `bash` is available for `hello.sh`.
- The PHP page intentionally reflects `name` unescaped. That is the point; do
  not copy it into anything real.
