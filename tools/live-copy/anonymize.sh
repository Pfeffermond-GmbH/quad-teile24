#!/usr/bin/env bash
# Anonymizes a raw live database dump (decision D9, docs/setup.md "Live data copy").
# Runs in a throwaway MariaDB 10.11 container: nothing touches DDEV or the repo.
# Output is checked by counts only; no data values are printed.
#
# Usage: tools/live-copy/anonymize.sh <raw-dump.sql[.gz]> [clean-dump.sql.gz]
# Env:   LOCAL_URL (default https://quad-teile24.ddev.site)
set -euo pipefail
umask 077 # dump files readable by the owner only

RAW=${1:?usage: anonymize.sh <raw-dump.sql.gz> [clean-dump.sql.gz]}
OUT=${2:-$(dirname "$RAW")/quad-clean-$(date +%Y%m%d).sql.gz}
LOCAL_URL=${LOCAL_URL:-https://quad-teile24.ddev.site}
HERE=$(cd "$(dirname "$0")" && pwd)
# bcrypt of "shopware" (local test password for customers and admin users)
PASSWORD_HASH='$2y$12$qAR6NLeiYfduBZaXb4n95upxbdLEhbGJrS.Xc1W.5mhIWqHz94r8G'

case "$(cd "$(dirname "$OUT")" && pwd -P)/" in
    "$(cd "$HERE/../.." && pwd -P)/"*) echo "Refusing to write the dump inside the repository: $OUT" >&2; exit 1 ;;
esac

NAME=quad-anon-$$
PW=$(openssl rand -hex 16)
# -v: also remove the image's anonymous data volume, otherwise the raw data stays on disk
cleanup() { docker rm -f -v "$NAME" >/dev/null 2>&1 || true; }
trap cleanup EXIT

db() { docker exec -i -e MYSQL_PWD="$PW" "$NAME" mariadb -uroot shop "$@"; }

echo "1/5 Starting temporary MariaDB 10.11 container ..."
docker run -d --rm --name "$NAME" -e MARIADB_ROOT_PASSWORD="$PW" -e MARIADB_DATABASE=shop \
    mariadb:10.11 --max-allowed-packet=1G --innodb-buffer-pool-size=1G >/dev/null
until docker logs "$NAME" 2>&1 | grep -q "port: 3306"; do sleep 2; done

echo "2/5 Importing raw dump (this can take a while) ..."
gzip -cdf "$RAW" | db # accepts gzip or plain SQL

echo "3/5 Anonymizing and defusing ..."
sed -e "s|@LOCAL_URL@|$LOCAL_URL|g" -e "s|@PASSWORD_HASH@|$PASSWORD_HASH|g" "$HERE/anonymize.sql" | db

echo "4/5 Verifying (counts only; every line must be 0) ..."
# Generic checks over every column with a personal-data name, so tables missed in anonymize.sql still show up.
CHECKS=$(db -N <<SQL
SET SESSION group_concat_max_len = 1000000;
SELECT GROUP_CONCAT(q SEPARATOR ' UNION ALL ') FROM (
    SELECT CONCAT('SELECT ''', table_name, '.', column_name, ''', COUNT(*) FROM \`', table_name, '\` WHERE \`', column_name,
                  '\` <> '''' AND \`', column_name, '\` NOT LIKE ''%@example.com''') AS q
    FROM information_schema.columns
    WHERE table_schema = 'shop' AND column_name LIKE '%email%' AND data_type IN ('varchar', 'char', 'text', 'mediumtext', 'longtext')
    UNION ALL
    SELECT CONCAT('SELECT ''', table_name, '.', column_name, ''', COUNT(*) FROM \`', table_name, '\` WHERE \`', column_name,
                  '\` <> '''' AND \`', column_name, '\` NOT IN (''Max'', ''Mustermann'', ''Musterstraße 1'', ''Musterstadt'', ''12345'')')
    FROM information_schema.columns
    WHERE table_schema = 'shop' AND data_type IN ('varchar', 'char', 'text')
      AND column_name IN ('first_name', 'last_name', 'firstname', 'lastname', 'street', 'city', 'zipcode', 'zip_code', 'phone_number', 'phone')
    UNION ALL
    SELECT 'SELECT ''system_config secrets'', COUNT(*) FROM system_config WHERE configuration_key LIKE ''core.mailerSettings.%'' OR (configuration_key REGEXP ''password|secret|token|clientid|apikey|api_key|accesskey|username|licen|merchant|webhook|customernumber|billingnumber|participation|credential'' AND configuration_key NOT REGEXP ''minlength|lifetime|^LeadPartstream\\\\.'')'
    UNION ALL
    SELECT 'SELECT ''sales_channel_domain not local'', COUNT(*) FROM sales_channel_domain WHERE url REGEXP ''^https?://'' AND url NOT LIKE ''$LOCAL_URL%'''
    UNION ALL
    SELECT 'SELECT ''active apps/webhooks/analytics'', (SELECT COUNT(*) FROM app WHERE active = 1) + (SELECT COUNT(*) FROM webhook WHERE active = 1) + (SELECT COUNT(*) FROM sales_channel_analytics WHERE active = 1)'
    UNION ALL
    SELECT 'SELECT ''carts/contexts/logs'', (SELECT COUNT(*) FROM cart) + (SELECT COUNT(*) FROM sales_channel_api_context) + (SELECT COUNT(*) FROM log_entry) + (SELECT COUNT(*) FROM messenger_messages)'
) t;
SQL
)
RESULT=$(echo "$CHECKS;" | db -N)
echo "$RESULT" | awk -F'\t' '{ printf "   %-60s %s\n", $1, $2 }'
if echo "$RESULT" | awk -F'\t' '$2 != 0 { bad = 1 } END { exit !bad }'; then
    echo "Verification FAILED: no clean dump written. Report the failing check names (not values)." >&2
    exit 1
fi

echo "5/5 Writing clean dump ..."
docker exec -e MYSQL_PWD="$PW" "$NAME" mariadb-dump -uroot \
    --single-transaction --quick --hex-blob --routines --triggers --default-character-set=utf8mb4 shop \
    | LC_ALL=C sed -E 's/DEFINER=`[^`]+`@`[^`]+`//g' | gzip -c > "$OUT"

echo "Done: $OUT"
echo "Next: delete the raw dump ->  rm '$RAW'"
