#!/usr/bin/env bash
# Runs ON THE LIVE SERVER (piped via ssh, see docs/setup.md "Live data copy").
# Reads DATABASE_URL from the shop's .env files and streams a gzipped dump to stdout.
# Credentials stay on the server; nothing is written there.
# Usage (from the local machine):
#   ssh <user>@<host> 'bash -s' -- '<shop-path>' < tools/live-copy/remote-dump.sh > ~/quad-dumps/live-raw.sql.gz
set -euo pipefail

SHOP_PATH=${1:?shop path required}
cd "$SHOP_PATH"

# Parse DATABASE_URL with Symfony Dotenv (same resolution order as Shopware: .env, .env.local, ...).
eval "$(php -r '
require "vendor/autoload.php";
(new Symfony\Component\Dotenv\Dotenv())->usePutenv(false)->bootEnv(".env");
$u = parse_url($_SERVER["DATABASE_URL"]);
foreach (["host" => "DB_HOST", "port" => "DB_PORT", "user" => "DB_USER", "pass" => "DB_PASS"] as $k => $v) {
    echo $v, "=", escapeshellarg(rawurldecode((string) ($u[$k] ?? ""))), "\n";
}
echo "DB_NAME=", escapeshellarg(ltrim($u["path"] ?? "", "/")), "\n";
')"

DUMP=$(command -v mariadb-dump || command -v mysqldump)

MYSQL_PWD="$DB_PASS" "$DUMP" \
    --host="$DB_HOST" --port="${DB_PORT:-3306}" --user="$DB_USER" \
    --single-transaction --quick --hex-blob --no-tablespaces \
    --routines --triggers --default-character-set=utf8mb4 \
    "$DB_NAME" | gzip -c
