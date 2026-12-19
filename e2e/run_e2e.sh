#!/usr/bin/env bash
# End-to-end test: Angular(nginx) -> PHP API -> Flask/XGBoost, over real HTTP.
# Usage: BASE_URL=http://localhost:8080/api ./e2e/run_e2e.sh   (default targets the compose stack)
set -euo pipefail
BASE="${BASE_URL:-http://localhost:8080/api}"
FRONT="${FRONT_URL:-http://localhost:8080}"
PAYLOAD="$(dirname "$0")/payload.json"
PASS=0
ok()   { echo "  PASS  $1"; PASS=$((PASS+1)); }
fail() { echo "  FAIL  $1"; exit 1; }
json() { python3 -c "import sys,json; d=json.load(sys.stdin); print($1)"; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }

echo "== E2E against $BASE =="
[ "$(code "$FRONT/")" = 200 ] && ok "frontend serves index.html" || fail "frontend not reachable"

H="$(curl -fsS "$BASE/health")"
[ "$(echo "$H" | json "d['ml_service']")" = ok ] && ok "PHP health + ML service reachable" || fail "health: $H"

[ "$(curl -fsS "$BASE/schema" | json "len(d)")" = 25 ] && ok "GET /schema returns 25 fields" || fail schema
curl -fsS "$BASE/model-info" | json "d['leakage_aware']['version']" >/dev/null && ok "GET /model-info proxied from ML service" || fail model-info

[ "$(code -X POST "$BASE/predict" -H 'Content-Type: application/json' -d @"$PAYLOAD")" = 401 ] && ok "predict without login -> 401" || fail "unauth predict"

EMAIL="e2e$(date +%s)@example.com"
R="$(curl -fsS -X POST "$BASE/auth/register" -H 'Content-Type: application/json' \
  -d "{\"email\":\"$EMAIL\",\"name\":\"E2E User\",\"password\":\"password123\"}")"
[ -n "$(echo "$R" | json "d['token']")" ] && ok "register user" || fail register
[ "$(code -X POST "$BASE/auth/register" -H 'Content-Type: application/json' -d "{\"email\":\"$EMAIL\",\"name\":\"x\",\"password\":\"password123\"}")" = 409 ] && ok "duplicate register -> 409" || fail duplicate
[ "$(code -X POST "$BASE/auth/login" -H 'Content-Type: application/json' -d "{\"email\":\"$EMAIL\",\"password\":\"wrong-password\"}")" = 401 ] && ok "wrong password -> 401" || fail wrongpw
TOKEN="$(curl -fsS -X POST "$BASE/auth/login" -H 'Content-Type: application/json' -d "{\"email\":\"$EMAIL\",\"password\":\"password123\"}" | json "d['token']")"
[ -n "$TOKEN" ] && ok "login returns bearer token" || fail login
AUTH=(-H "Authorization: Bearer $TOKEN")

P="$(curl -fsS -X POST "$BASE/predict" "${AUTH[@]}" -H 'Content-Type: application/json' -d @"$PAYLOAD")"
echo "$P" | json "0 <= d['default_probability'] <= 1 and d['risk_band'] in ('Low','Elevated','High') and len(d['explanation'])>0" | grep -q True \
  && ok "research inference via PHP -> Flask/XGBoost (probability, band, SHAP explanation)" || fail "predict: $P"
ID="$(echo "$P" | json "d['id']")"

[ "$(curl -fsS "$BASE/predictions" "${AUTH[@]}" | json "len(d['items'])")" -ge 1 ] && ok "record listing contains the saved prediction" || fail list
[ "$(curl -fsS "$BASE/predictions/$ID" "${AUTH[@]}" | json "float(d['input']['loan_amount'])")" = 366500.0 ] && ok "record details match submitted input" || fail detail

BAD="$(python3 -c "import json;d=json.load(open('$PAYLOAD'));d['Region']='Mars';print(json.dumps(d))")"
[ "$(code -X POST "$BASE/predict" "${AUTH[@]}" -H 'Content-Type: application/json' -d "$BAD")" = 400 ] && ok "invalid option rejected -> 400" || fail validation

CORS="$(curl -s -i -X OPTIONS "$BASE/predict" -H 'Origin: http://localhost:4200' -H 'Access-Control-Request-Method: POST')"
echo "$CORS" | grep -qi '^access-control-allow-origin' && ok "CORS preflight headers present" || fail cors

curl -fsS -X POST "$BASE/auth/logout" "${AUTH[@]}" >/dev/null
[ "$(code "$BASE/predictions" "${AUTH[@]}")" = 401 ] && ok "token revoked after logout" || fail logout
echo "== $PASS checks passed =="
