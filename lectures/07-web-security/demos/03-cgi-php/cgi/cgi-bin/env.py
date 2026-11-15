#!/usr/bin/env python3
import html
import os

keys = [
    "REQUEST_METHOD",
    "QUERY_STRING",
    "REMOTE_ADDR",
    "HTTP_USER_AGENT",
    "SERVER_PROTOCOL",
]

print("Content-Type: text/html; charset=utf-8\n")
print("<!doctype html><html lang=\"en\"><head><meta charset=\"utf-8\">")
print("<title>CGI environment</title></head><body>")
print("<h1>CGI environment</h1>")
print("<table border=\"1\" cellpadding=\"4\">")
for key in keys:
    value = html.escape(os.environ.get(key, ""))
    print(f"<tr><th>{key}</th><td>{value}</td></tr>")
print("</table>")
print("<p><a href=\"/\">back</a></p>")
print("</body></html>")
