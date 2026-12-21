#!/usr/bin/env bash
# Functional smoke test of the storefront (docs/setup.md "Smoke test checklist").
# Default: read-only checks plus one cart session - safe against live.
# --local: additionally PartStream /partsapi (creates a product) and admin document generation
#          (admin/shopware) - refused for any host other than the local DDEV shop.
#
# Usage: tools/smoke/smoke.sh [BASE_URL] [--local]
set -uo pipefail

BASE=${1:-https://quad-teile24.ddev.site}
LOCAL=${2:-}
PDP=/can-am-stossdaempferschutz-CA-715500301
JAR=$(mktemp); TMP=$(mktemp -d)
trap 'rm -rf "$JAR" "$TMP"' EXIT
FAIL=0

ok()   { printf '  ok    %s\n' "$1"; }
bad()  { printf '  FAIL  %s\n' "$1"; FAIL=1; }
get()  { curl -sk -b "$JAR" -c "$JAR" -o "$TMP/body" -w '%{http_code}' "$BASE$1"; }
check() { # name, path, expected text (optional)
    local code; code=$(get "$2")
    if [ "$code" != 200 ]; then bad "$1 (HTTP $code)"; return; fi
    if [ -n "${3:-}" ] && ! grep -q "$3" "$TMP/body"; then bad "$1 (missing: $3)"; return; fi
    ok "$1"
}

echo "Smoke test: $BASE"

echo "Pages"
check "home" /
check "parts catalogue page" /ersatzteile "ari-partstream-catalogue"
check "category listing" /zubehoer/sea-doo-zubehoer/ "product-box"
check "product detail page" "$PDP" "In den Warenkorb"
check "GPSR info on product page" "$PDP" "Details zur Produktsicherheit"
check "contact page" /kontakt/ "contact-form"

echo "Search"
check "search results" "/search?search=bremse" "product-box"
check "search suggest" "/suggest?search=bremse" "search-suggest"

echo "Cart"
get "$PDP" >/dev/null
PID=$(grep -oE 'name="lineItems\[[0-9a-f]{32}\]\[id\]"' "$TMP/body" | head -1 | grep -oE '[0-9a-f]{32}')
if [ -z "$PID" ]; then
    bad "product id not found on product page"
else
    curl -sk -b "$JAR" -c "$JAR" -o /dev/null \
        --data-urlencode "lineItems[$PID][id]=$PID" --data-urlencode "lineItems[$PID][referencedId]=$PID" \
        --data-urlencode "lineItems[$PID][type]=product" --data-urlencode "lineItems[$PID][quantity]=1" \
        --data-urlencode "redirectTo=frontend.cart.offcanvas" "$BASE/checkout/line-item/add"
    check "product in cart" /checkout/cart "$PID"
    check "delivery time per line item" /checkout/cart "line-item-delivery-date"
fi

if [ "$LOCAL" = "--local" ]; then
    case "$BASE" in https://quad-teile24.ddev.site*) ;; *) echo "--local is only allowed for the DDEV shop" >&2; exit 2 ;; esac

    echo "PartStream (local only: creates product SMOKE-<timestamp>)"
    SKU="SMOKE-$(date +%s)"
    RESP=$(curl -sk -b "$JAR" -c "$JAR" -H 'Content-Type: application/json' -H 'X-Requested-With: XMLHttpRequest' \
        -d "{\"data\":\"arisku=$SKU&ariprice=12.34&aribrand=KYG&aridescription=Smoke Test&ariqty=1\"}" "$BASE/partsapi")
    NEW=$(echo "$RESP" | python3 -c 'import json,sys; d=json.load(sys.stdin); print(d["id"] if d.get("status")=="INS" else "")' 2>/dev/null)
    if [ -n "$NEW" ]; then
        ok "/partsapi created product"
        curl -sk -b "$JAR" -c "$JAR" -o /dev/null \
            --data-urlencode "lineItems[$NEW][id]=$NEW" --data-urlencode "lineItems[$NEW][referencedId]=$NEW" \
            --data-urlencode "lineItems[$NEW][type]=product" --data-urlencode "lineItems[$NEW][quantity]=1" \
            "$BASE/checkout/line-item/add"
        check "PartStream product in cart" /checkout/cart "$SKU"
    else
        bad "/partsapi (response: ${RESP:0:120})"
    fi

    echo "Admin documents (local only)"
    TOKEN=$(curl -sk -H 'Content-Type: application/json' \
        -d '{"grant_type":"password","client_id":"administration","scopes":"write","username":"admin","password":"shopware"}' \
        "$BASE/api/oauth/token" | python3 -c 'import json,sys; print(json.load(sys.stdin).get("access_token",""))' 2>/dev/null)
    if [ -z "$TOKEN" ]; then
        bad "admin API login"
    else
        ok "admin API login"
        OID=$(curl -sk -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
            -d '{"limit":1,"sort":[{"field":"orderDateTime","order":"DESC"}],"includes":{"order":["id"]}}' \
            "$BASE/api/search/order" | python3 -c 'import json,sys; print(json.load(sys.stdin)["data"][0]["id"])' 2>/dev/null)
        for TYPE in quote order_confirmation; do
            R=$(curl -sk -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
                -d "[{\"orderId\":\"$OID\",\"type\":\"$TYPE\",\"fileType\":\"pdf\",\"config\":{}}]" \
                "$BASE/api/_action/order/document/$TYPE/create")
            if echo "$R" | python3 -c 'import json,sys; d=json.load(sys.stdin); sys.exit(0 if d.get("data") and not d.get("errors") else 1)' 2>/dev/null; then
                ok "document $TYPE created"
            else
                bad "document $TYPE (response: ${R:0:160})"
            fi
        done
    fi
fi

[ $FAIL = 0 ] && echo "All checks passed." || { echo "Some checks FAILED."; exit 1; }
