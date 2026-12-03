#!/usr/bin/env bash
# Deploy to the live Hostinger site. Usage: GEG_SSH_PASSWORD='...' bash scripts/deploy.sh
# Server details come from .deploy.env (git-ignored). The password is never stored.
# Uploads the files git tracks or would track (not .env, vendor, node_modules, storage contents) plus public/build over
# SSH, so the server needs no GitHub access. Files deleted locally are not deleted on the server.
set -euo pipefail
cd "$(dirname "$0")/.."
source .deploy.env   # GEG_SSH_HOST, GEG_SSH_PORT, GEG_SSH_USER, GEG_REMOTE_APP, GEG_URL
: "${GEG_SSH_PASSWORD:?Set GEG_SSH_PASSWORD}"

ASK="$(mktemp)"; trap 'rm -f "$ASK"' EXIT
printf '#!/bin/sh\necho "$GEG_SSH_PASSWORD"\n' > "$ASK"; chmod +x "$ASK"
export SSH_ASKPASS="$ASK" SSH_ASKPASS_REQUIRE=force DISPLAY=x GEG_SSH_PASSWORD
SSH=(ssh -p "$GEG_SSH_PORT" -o PubkeyAuthentication=no -o StrictHostKeyChecking=accept-new "$GEG_SSH_USER@$GEG_SSH_HOST")
PHP=/opt/alt/php84/usr/bin/php

echo "== build assets"; npm run build >/dev/null
echo "== upload code + build, install, migrate"
{ git ls-files -co --exclude-standard; find public/build -type f; } | tar czf - -T - | "${SSH[@]}" "set -e; cd $GEG_REMOTE_APP && rm -rf public/build && tar xzf - && (grep -q 'alt-php84' public/.htaccess || sed -i '1i AddHandler application/x-httpd-alt-php84___ls'""'php .php' public/.htaccess) && $PHP \$(which composer) install --no-dev -o -n -q && $PHP artisan migrate --force && $PHP artisan images:import-seed && $PHP artisan optimize >/dev/null && (pkill -f '[l]sphp' || true) && (setsid nohup $PHP artisan source:import < /dev/null >> storage/logs/source-import.log 2>&1 &)"
echo "== live check"; curl -s -o /dev/null -w "%{http_code}\n" "$GEG_URL"
