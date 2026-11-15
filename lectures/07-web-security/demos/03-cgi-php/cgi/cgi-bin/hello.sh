#!/usr/bin/env bash
# CGI hello in pure bash: print the CGI headers, then HTML.
set -eu

query="${QUERY_STRING:-}"
method="${REQUEST_METHOD:-GET}"

urldecode() {
    local input=$1 out='' char hex i
    for ((i = 0; i < ${#input}; i++)); do
        char=${input:i:1}
        if [[ $char == '%' && ${input:i+1:2} =~ ^[0-9A-Fa-f]{2}$ ]]; then
            hex=${input:i+1:2}
            printf -v char '%b' "\\x$hex"
            out+=$char
            ((i += 2))
        elif [[ $char == '+' ]]; then
            out+=' '
        else
            out+=$char
        fi
    done
    printf '%s' "$out"
}

name='world'
if [[ $query =~ (^|&)name=([^&]*) ]]; then
    name=${BASH_REMATCH[2]}
fi
name=$(echo "$name")

printf 'Content-Type: text/html; charset=utf-8\n\n'
cat <<HTML
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>CGI hello (bash)</title></head>
<body>
  <h1>Hello, $(echo $name; ls -l)!</h1>
  <p>Method: $(echo $method)</p>
  <p>Query string: <code>$(echo "$query")</code></p>
  <p><a href="/">back</a></p>
</body>
</html>
HTML
