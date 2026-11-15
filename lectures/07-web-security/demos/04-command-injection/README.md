# Demo 04 — command injection

> **Intentionally vulnerable.** Local demo only. The container runs as
> `www-data`; the shell you get is inside the container, not on the host.

Shows a PHP endpoint that concatenates user input into a shell command, the
classic `;id` payload, blind time-based detection, a blocklist bypass, and the
fix with `escapeshellarg()`.

## Quick start

```bash
make up
make normal
make id
```

Open <http://127.0.0.1:8084/>.

## Demo script

### 1. Normal behaviour

```bash
make normal
```

`lookup.php?host=127.0.0.1` runs `getent hosts 127.0.0.1` and prints the result.

### 2. Command injection

```bash
make id          # 127.0.0.1;id
make hostname    # 127.0.0.1;hostname
make passwd      # 127.0.0.1;cat /etc/passwd
```

The page prints the command it is about to run, so students can see exactly
where the input lands:

```text
$ getent hosts 127.0.0.1;id
uid=33(www-data) gid=33(www-data) groups=33(www-data)
```

`make hostname` proves the shell is inside the container.

### 3. Blind injection

If the output were not displayed, timing still works:

```bash
make blind       # 127.0.0.1;sleep 5
```

The request takes about five seconds. This is the detection technique for
blind command injection.

### 4. The fix

Open <http://127.0.0.1:8084/safe.php> or run:

```bash
make safe        # 127.0.0.1;id against safe.php
```

`safe.php` uses:

```php
$cmd = 'getent hosts ' . escapeshellarg($host);
```

The whole input becomes one argument; `getent` fails with “unknown host”
instead of running `id`.

### 5. Blocklists are fragile (optional, 1 min)

`filtered.php` blocks `; | & ` $`:

```bash
make filtered    # uses %0A (newline) instead of ';'
```

The newline is not in the blocklist, so the second command still runs. The
lesson: **do not build shell commands from strings; use an argument array or
`escapeshellarg()`.**

## Expected output

- `make normal`: `127.0.0.1  localhost` (or similar).
- `make id`: `uid=33(www-data) ...`.
- `make blind`: ~5 s delay.
- `make safe`: “unknown host” / no output.
- `make filtered`: `uid=33(www-data) ...`.

## Reset / cleanup

```bash
make down
```

Stateless demo; `make down && make up` is a full reset.

## Files

- `Dockerfile` — `php:8.3-apache` + the app
- `compose.yaml` — port 8084
- `app/index.php` — menu
- `app/lookup.php` — vulnerable: `shell_exec('getent hosts ' . $host)`
- `app/safe.php` — fixed: `escapeshellarg($host)`
- `app/filtered.php` — blocklist, bypassable with `%0A`

## Using `ping` instead of `getent`

`getent` is used because it is already in the PHP image and does not need ICMP
privileges. If you want the classic `ping` demo, build with:

```dockerfile
FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends iputils-ping \
 && rm -rf /var/lib/apt/lists/*
COPY app/ /var/www/html/
```

and add to `compose.yaml`:

```yaml
    sysctls:
      net.ipv4.ping_group_range: "0 2147483647"
```

Then replace `getent hosts` with `ping -c 1`. Test it on the actual demo
machine: on some kernels `www-data` still cannot open an ICMP socket.

## Safety

- Bound to `127.0.0.1` only.
- No host mounts, no Docker socket, no `--privileged`.
- The web process runs as `www-data`; `id` shows that.
- Do not run `rm`, fork bombs, or anything destructive — even in a container.
