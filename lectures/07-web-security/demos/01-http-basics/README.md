# Demo 01 — HTTP basics

Shows the HTTP request/response wire format, methods, query strings, form
bodies, and what a server writes to its access log.

This demo is a plain `nginx:alpine` container with static files. No PHP, no
build step.

## Quick start

```bash
make up
make get
make post
make logs
```

Open <http://127.0.0.1:8080/> in a browser with DevTools → Network open.

## Demo script

1. **`make get`** — a GET with a query string.
   - Point at the request line, headers, blank line, optional body.
   - Point at the status line and response headers.
2. **`make post`** — a form-encoded POST.
   - Same request shape; the body is at the end, after the blank line.
   - The stub endpoint answers 200, but nginx does not parse the body.
3. **`make raw`** — type a request by hand with `nc` (optional).
4. **`make logs`** — look at the access log.
   - The GET query string (with `token=secret`) is logged.
   - The POST body (`pass=s3cret`) is **not** logged.
   - Say: “GET leaks into logs, history and `Referer`; POST keeps it out of the
     log but not off the wire — that is what HTTPS is for.”
5. **`make head`** and **`make options`** — HEAD returns headers only; OPTIONS
   asks what the server supports (nginx answers `405` here, which is itself a
   useful HTTP lesson).

## Expected output

`make get` returns `200 OK`. `make post` returns the stub message. `make logs`
shows lines like:

```text
172.18.0.1 "GET /index.html?name=Alice&token=secret HTTP/1.1" 200 host=127.0.0.1 ...
172.18.0.1 "POST /login HTTP/1.1" 200 host=127.0.0.1 ...
```

The POST line has no `pass=` — the body is not in the access log.

## Reset / cleanup

```bash
make down
```

Stateless demo; `make down && make up` is a full reset.

## Files

- `compose.yaml` — nginx service, port 8080
- `nginx.conf` — access-log format and a `/login` stub
- `site/index.html` — links and a POST form
- `Makefile` — targets used in the demo

## Notes

- The `/login` location is a **stub** that returns 200 without processing
  anything. It exists only so the POST demo has a clean response.
- `make raw` needs `nc`. If it is missing, use `curl --http1.1 -v` instead.
