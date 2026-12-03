#!/usr/bin/env bash
# ONE-TIME first install on Hostinger. After this, use scripts/deploy.sh for every change.
# Usage (from the project root, Git Bash):
#   GEG_SSH_PASSWORD='...' GEG_DB_PASSWORD='...' GEG_ADMIN_EMAIL='you@example.com' bash scripts/first-deploy.sh
# Server and database names come from .deploy.env (git-ignored). Passwords only come from the environment and are
# never written to a local file. The production .env is written on the server only. The code is uploaded over SSH
# (the files git tracks or would track, plus public/build), so the server needs no GitHub access. The admin login is
# generated here and printed once at the end (change it in Admin > Admin users).
set -euo pipefail
cd "$(dirname "$0")/.."
source .deploy.env   # GEG_SSH_HOST, GEG_SSH_PORT, GEG_SSH_USER, GEG_REMOTE_APP, GEG_URL, GEG_DB_*
: "${GEG_SSH_PASSWORD:?Set GEG_SSH_PASSWORD}" "${GEG_DB_PASSWORD:?Set GEG_DB_PASSWORD}"

ASK="$(mktemp)"; trap 'rm -f "$ASK"' EXIT
printf '#!/bin/sh\necho "$GEG_SSH_PASSWORD"\n' > "$ASK"; chmod +x "$ASK"
export SSH_ASKPASS="$ASK" SSH_ASKPASS_REQUIRE=force DISPLAY=x GEG_SSH_PASSWORD
SSH=(ssh -p "$GEG_SSH_PORT" -o PubkeyAuthentication=no -o StrictHostKeyChecking=accept-new "$GEG_SSH_USER@$GEG_SSH_HOST")
PHP=/opt/alt/php84/usr/bin/php
URL="${GEG_URL%/}"
DOMAIN_DIR="${GEG_REMOTE_APP%/app}"
ADMIN_EMAIL="${GEG_ADMIN_EMAIL:?set GEG_ADMIN_EMAIL (the first admin login)}"
ADMIN_PASSWORD="$(openssl rand -base64 18 | tr -d '/+=' | cut -c1-20)"
DBPASS_ESC="${GEG_DB_PASSWORD//\\/\\\\}"; DBPASS_ESC="${DBPASS_ESC//\"/\\\"}"; DBPASS_ESC="${DBPASS_ESC//\$/\\\$}"

echo "== build assets"; npm run build >/dev/null

echo "== upload code"
"${SSH[@]}" "if [ -e $GEG_REMOTE_APP/artisan ]; then echo 'App already installed: use scripts/deploy.sh'; exit 1; fi; mkdir -p $GEG_REMOTE_APP"
{ git ls-files -co --exclude-standard; find public/build -type f; } | tar czf - -T - | "${SSH[@]}" "cd $GEG_REMOTE_APP && tar xzf -"

echo "== configure, install, seed (server)"
# The production .env goes over stdin and is written on the server only.
cat <<ENV | "${SSH[@]}" "set -e
  cd $GEG_REMOTE_APP && umask 077 && cat > .env && chmod 600 .env && umask 022
  grep -q 'alt-php84' public/.htaccess || sed -i '1i AddHandler application/x-httpd-alt-php84___ls'""'php .php' public/.htaccess
  $PHP \$(which composer) install --no-dev -o -n -q
  $PHP artisan key:generate --force
  $PHP artisan migrate --force
  ADMIN_SEED_EMAIL='$ADMIN_EMAIL' ADMIN_SEED_PASSWORD='$ADMIN_PASSWORD' $PHP artisan db:seed --force
  $PHP artisan storage:link
  chmod -R 775 storage bootstrap/cache
  $PHP artisan optimize >/dev/null
  cd $DOMAIN_DIR
  if [ -d public_html ] && [ ! -L public_html ]; then mv public_html public_html.hostinger-default-\$(date +%Y%m%d%H%M%S); fi
  [ -L public_html ] || ln -s app/public public_html
  cd $GEG_REMOTE_APP && (pkill -f '[l]sphp' || true)
  (setsid nohup $PHP artisan source:import < /dev/null >> storage/logs/source-import.log 2>&1 &)"
APP_NAME="Go Euro Golf"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=$URL
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12
LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=warning
DB_CONNECTION=mysql
DB_HOST=$GEG_DB_HOST
DB_PORT=3306
DB_DATABASE=$GEG_DB_DATABASE
DB_USERNAME=$GEG_DB_USERNAME
DB_PASSWORD="$DBPASS_ESC"
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
BROADCAST_CONNECTION=log
FILESYSTEM_DISK=public
# sync until a cron queue worker is set up (dispatches are wrapped, so a failure never blocks an enquiry)
QUEUE_CONNECTION=sync
CACHE_STORE=database
MAIL_MAILER=log
MAIL_FROM_ADDRESS="${GEG_MAIL_FROM:-noreply@example.com}"
MAIL_FROM_NAME="\${APP_NAME}"
# Google's public TEST keys until real ones are entered in Admin > reCAPTCHA
RECAPTCHA_SITE_KEY=6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI
RECAPTCHA_SECRET_KEY=6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe
GHL_API_TOKEN=
GHL_LOCATION_ID=
ENV

echo "== live check"; curl -s -o /dev/null -w "%{http_code}\n" "$URL/"
echo "Photos are downloading in the background (log: storage/logs/source-import.log on the server)."
echo "Admin login: $URL/admin  $ADMIN_EMAIL / $ADMIN_PASSWORD  (shown once; change it in Admin > Admin users)"
