# Web security — live demos

Small, disposable Docker demos for the first part of Lecture 7.

| Dir | Topic | URL(s) |
|---|---|---|
| [`01-http-basics/`](./01-http-basics/) | raw HTTP, methods, forms, access logs | <http://127.0.0.1:8080> |
| [`02-cookies-sessions/`](./02-cookies-sessions/) | cookie tampering, flags, server sessions, session hijacking | <http://127.0.0.1:8081> |
| [`03-cgi-php/`](./03-cgi-php/) | CGI environment vs PHP rendering | <http://127.0.0.1:8082> (PHP), <http://127.0.0.1:8083> (CGI) |
| [`04-command-injection/`](./04-command-injection/) | `shell_exec()` injection, blind injection, the fix | <http://127.0.0.1:8084> |
| [`05-sql-injection/`](./05-sql-injection/) | error-based (POST login) and blind (GET search) SQL injection | <http://127.0.0.1:8085> |

## Requirements

- Docker Engine or Docker Desktop with Compose v2 (`docker compose`)
- `curl`
- `python3` (for the blind extractor in demo 05)
- optional: `nc` (netcat) for the raw-request demo

## Run

Each demo is self-contained:

```bash
cd 01-http-basics
make up          # build + start
make             # list targets
make down        # stop + remove
```

Suggested order (~31 min):

1. `01-http-basics` — 5 min
2. `02-cookies-sessions` — 7 min
3. `03-cgi-php` — 5 min
4. `04-command-injection` — 6 min
5. `05-sql-injection` — 8 min

Each demo has a `make test` target that runs the whole shell-side sequence;
use it to rehearse once before the lecture.

Ports are distinct, so all five can run at the same time. All services bind to
`127.0.0.1` only — do not expose them on a classroom network.

## Offline / venue prep

Pull and save the images before the lecture:

```bash
docker pull nginx:1.27-alpine
docker pull php:8.3-apache
docker pull python:3.12-slim
docker save nginx:1.27-alpine php:8.3-apache python:3.12-slim | gzip > isc-demo-images.tgz
# on the venue laptop:
docker load < isc-demo-images.tgz
```

Then build all the app images once while online:

```bash
for d in 0*/; do (cd "$d" && docker compose build); done
```

After that, `make up` does not need the network. Demo 05 installs Flask during
the build, so it must be built once before going offline (or save the built
image with `docker save isc-web-demo-sqli:latest`).

## Safety

These containers are **intentionally vulnerable**. They are for a local demo
only:

- bound to `127.0.0.1`, never `0.0.0.0`
- no host filesystem mounts (except the advertised read-only demo files)
- no Docker socket, no `--privileged`
- command injection runs as `www-data` **inside the container**, not on the host
- `make down` removes the container and its state
