#!/usr/bin/env bash
set -e
DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

PHP_BIN=""
for c in "$DIR/php/bin/php" "$DIR/php/php" "$DIR/php/php/bin/php"; do
    if [ -f "$c" ]; then
        chmod +x "$c" 2>/dev/null || true
        PHP_BIN="$c"
        break
    fi
done
if [ -z "$PHP_BIN" ] && command -v php >/dev/null 2>&1; then
    PHP_BIN="php"
fi

if [ -z "$PHP_BIN" ]; then
    echo "PHP was not found."
    echo
    echo "Put PHP inside a folder named \"php\" next to this script (php/bin/php),"
    echo "or install it:"
    echo "macOS:   brew install php"
    echo "Ubuntu/Debian:  sudo apt install php php-curl"
    echo
    exit 1
fi

echo "Using PHP at: $PHP_BIN"
echo "Starting Rahgozar at http://localhost:8080  (press Ctrl+C to stop)"
echo

( sleep 1 && (open "http://localhost:8080" 2>/dev/null || xdg-open "http://localhost:8080" 2>/dev/null || true) ) &

"$PHP_BIN" -S localhost:8080 -t "$DIR/public"
