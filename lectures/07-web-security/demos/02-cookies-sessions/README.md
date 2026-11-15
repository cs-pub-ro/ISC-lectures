# Demo 02 — cookies, flags & server sessions

Shows why client-side state is untrusted, how cookie flags work, and how a
server-side session can still be hijacked if the session ID leaks.

## Quick start

```bash
make up
```

Open <http://127.0.0.1:8081/>.

## Demo script

### 1. Client-side trust: tamper with a cookie

1. Open <http://127.0.0.1:8081/cookie.php> and click **log in**.
2. DevTools → Application → Cookies → `http://127.0.0.1:8081`.
3. Change `role=user` to `role=admin`, reload.
4. The page now says **Role: admin** — the server trusted the client.

Shell equivalent:

```bash
make cookie
curl -si -H 'Cookie: role=admin' http://127.0.0.1:8081/cookie.php
```

### 2. Server-side state: an opaque session ID

1. Open <http://127.0.0.1:8081/session.php> and click **log in**.
2. DevTools shows `PHPSESSID` — the role is **not** in the cookie.
3. In the console, `document.cookie` does **not** contain `PHPSESSID`
   (`HttpOnly`).
4. Edit/delete the cookie, reload: the server no longer knows you.

### 3. Session hijacking: reuse the ID

```bash
make session          # logs in and saves the cookie jar
make sid              # prints the PHPSESSID
make hijack SID=<value from make sid>
```

The last command talks to the server with the stolen session ID and gets the
logged-in session. That is the whole attack: **the cookie is a bearer token**.

### 4. Cookie flags

Open <http://127.0.0.1:8081/flags.php> and reload once.

- `plain` — visible to JavaScript and sent back.
- `httponly` — sent by the browser, but **missing from `document.cookie`**.
- `samesite_lax` — sent on same-site requests; blocked on cross-site ones.
- `secure_demo` — set with `Secure`; over plain HTTP it is not sent back
  (that is exactly the point; HTTPS is covered in the HTTPS slide / Lecture 10).

`make flags` shows the raw `Set-Cookie` headers.

## Reset / cleanup

```bash
make reset      # recreate the container (drops server-side sessions)
make down
```

Browser cookies are client-side: use an incognito window or
DevTools → Application → Clear site data between runs.

## Expected output

`make cookie` includes:

```http
Set-Cookie: role=user; path=/; SameSite=Lax
```

`make session` includes:

```http
Set-Cookie: PHPSESSID=...; path=/; HttpOnly; SameSite=Lax
```

`make hijack SID=...` returns the same `Role: user` as the original session.

## Files

- `Dockerfile` — `php:8.3-apache` + the app
- `compose.yaml` — port 8081
- `app/index.php` — menu and current state
- `app/cookie.php` — plain `role` cookie (tamperable)
- `app/session.php` — `PHPSESSID`, `HttpOnly`, `SameSite=Lax`, ID rotation
- `app/flags.php` — `plain` / `HttpOnly` / `SameSite` / `Secure` comparison

## Notes

- `session_regenerate_id(true)` on login blocks **session fixation**: a
  pre-login ID stops being valid.
- `Secure` cookies are only sent over HTTPS. On `http://127.0.0.1` the browser
  may set it but will not send it back; the page explains this rather than
  hiding it.
- The app intentionally has no CSRF protection — that is the next demo topic.
