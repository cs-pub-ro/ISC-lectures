#!/usr/bin/env python3
"""Intentionally vulnerable Flask app for the SQL injection demo.

Endpoints:
  POST /login  -- error-based SQL injection in a login form
  GET  /search -- blind (boolean-based) SQL injection; only a count is returned

Every SQL statement is printed to stdout so `docker compose logs -f` shows the
exact query that reaches SQLite.
"""
import sqlite3
from pathlib import Path

from flask import Flask, render_template, request

BASE_DIR = Path(__file__).resolve().parent
DB_PATH = Path("/tmp/demo.db")

app = Flask(__name__)


def log_sql(sql, params=None):
    if params is None:
        print(f"[SQL] {sql}", flush=True)
    else:
        print(f"[SQL] {sql} -- params={params!r}", flush=True)


def connect():
    conn = sqlite3.connect(DB_PATH)
    conn.row_factory = sqlite3.Row
    return conn


def init_db():
    if DB_PATH.exists():
        DB_PATH.unlink()
    conn = connect()
    conn.executescript((BASE_DIR / "schema.sql").read_text())
    conn.commit()
    conn.close()
    print(f"[DB] initialized {DB_PATH}", flush=True)


def run_query(sql, params=None):
    """Run a query and return (rows, error). The query is logged verbatim."""
    log_sql(sql, params)
    conn = connect()
    try:
        return conn.execute(sql, params or ()).fetchall(), None
    except sqlite3.Error as exc:
        return [], f"{type(exc).__name__}: {exc}"
    finally:
        conn.close()


@app.get("/")
def index():
    return render_template("index.html")


@app.get("/login")
def login_form():
    return render_template(
        "login.html",
        query=None,
        error=None,
        result=None,
        username="alice",
        password="wonderland",
    )


@app.post("/login")
def login():
    username = request.form.get("username", "")
    password = request.form.get("password", "")

    # VULNERABLE: user input is concatenated into the SQL string.
    sql = (
        "SELECT id, username, role FROM users "
        f"WHERE username = '{username}' AND password = '{password}'"
    )

    rows, error = run_query(sql)
    result = tuple(rows[0]) if rows else None
    return render_template(
        "login.html",
        query=sql,
        error=error,
        result=result,
        username=username,
        password=password,
    )


@app.get("/search")
def search():
    q = request.args.get("q", "")
    query = None
    error = None
    count = None

    if q:
        # VULNERABLE: same concatenation bug, but only the COUNT is rendered.
        query = f"SELECT COUNT(*) AS n FROM secrets WHERE value LIKE '%{q}%'"
        rows, error = run_query(query)
        if rows:
            count = rows[0][0]

    return render_template(
        "search.html",
        q=q,
        query=None, # send query to enable visualization
        count=count,
        error=error,
    )


init_db()

if __name__ == "__main__":
    app.run(host="0.0.0.0", port=8000, debug=False)
