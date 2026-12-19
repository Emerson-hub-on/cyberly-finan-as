#!/usr/bin/env bash
# Publica a versão desta pasta em https://financas.cyberlysistema.duckdns.org (VM da Oracle).
# Rodar no Git Bash, na pasta do projeto:  bash deploy/publicar.sh
# Os dados do servidor (banco, comprovantes e .env) não são tocados; só as migrations novas são aplicadas.
set -euo pipefail
cd "$(dirname "$0")/.."

SERVIDOR=ubuntu@137.131.208.90
CHAVE=oracle/ssh-key-2026-11-16.key
DESTINO=/var/www/cyberly-financas
vm() { ssh -i "$CHAVE" -o IdentitiesOnly=yes -o BatchMode=yes -o StrictHostKeyChecking=yes "$SERVIDOR" "$@"; }

PACOTE="$(mktemp -d)"
trap 'rm -rf "$PACOTE"' EXIT

echo "== Compilando o visual"
npm run build > "$PACOTE.log" 2>&1 || { cat "$PACOTE.log"; exit 1; }
rm -f "$PACOTE.log"

echo "== Testes e pacote"
php artisan test & TESTES=$!
tar -cf - --exclude='public/hot' --exclude='public/storage' --exclude='database/*.sqlite' \
    app bootstrap/app.php bootstrap/providers.php config database lang public resources routes artisan composer.json composer.lock \
    | tar -xf - -C "$PACOTE"
mkdir -p "$PACOTE/bootstrap/cache"
composer install -d "$PACOTE" --no-dev --no-scripts --optimize-autoloader --no-interaction --quiet
wait $TESTES || { echo "Os testes falharam: nada foi publicado."; exit 1; }

echo "== Enviando"
vm "sudo rm -rf $DESTINO/nova && sudo mkdir $DESTINO/nova"
tar -czf - -C "$PACOTE" . | vm "sudo tar -xzf - --no-same-owner --no-same-permissions -C $DESTINO/nova"

echo "== Trocando a versão"
vm "sudo bash -s" <<'REMOTO'
set -euo pipefail
cd /var/www/cyberly-financas
artisan() { sudo -u financas php artisan "$@"; }

# O código é do root: o sistema só consegue gravar em storage e bootstrap/cache.
chown -R root:financas nova
chmod -R u=rwX,g=rX,o= nova
chmod -R o=rX nova/public
chown -R financas:financas nova/bootstrap/cache
chmod 770 nova/bootstrap/cache

[ ! -f artisan ] || artisan down --retry=15
rm -rf anterior
mkdir -m 700 anterior
for item in app bootstrap config database lang public resources routes vendor artisan composer.json composer.lock; do
    [ ! -e "$item" ] || mv "$item" anterior/
    mv "nova/$item" "$item"
done
rm -rf nova

artisan package:discover --quiet
artisan migrate --force
artisan optimize
artisan up
REMOTO

echo "== Pronto: https://financas.cyberlysistema.duckdns.org"
