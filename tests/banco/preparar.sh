#!/usr/bin/env bash
# Cria um Postgres 17 descartável em 127.0.0.1:55432 com as migrações do SysMec e dados de teste.
# Rode no Linux ou no WSL: bash tests/banco/preparar.sh [pasta das migrações do sysmec_app]
set -e
AQUI="$(cd "$(dirname "$0")" && pwd)"
MIGRACOES="${1:-/mnt/c/projetos_flutter/sysmec_app/supabase/migrations}"
[ -d "$MIGRACOES" ] || { echo "Pasta das migrações não encontrada: $MIGRACOES"; exit 1; }
B=/usr/lib/postgresql/17/bin; D=/tmp/sysmec_teste
[ -f $D/dados/postmaster.pid ] && $B/pg_ctl -D $D/dados -m fast -w stop >/dev/null
rm -rf $D/dados; mkdir -p $D
$B/initdb -D $D/dados -U supabase_admin -A trust -E UTF8 --locale=C.UTF-8 >/dev/null
$B/pg_ctl -D $D/dados -o "-p 55432 -k $D -c listen_addresses=127.0.0.1 -c fsync=off" -l $D/log -w start >/dev/null
P="psql -q -v ON_ERROR_STOP=1 -h 127.0.0.1 -p 55432"
$P -U supabase_admin -d postgres -f "$AQUI/supabase_minimo.sql"
# As rotinas (pg_cron e pg_net) só existem no Supabase.
ls "$MIGRACOES"/*.sql | grep -v _rotina_ | xargs cat > $D/todas.sql
$P -U postgres -d sysmec -f $D/todas.sql >/dev/null
$P -U postgres -d sysmec -f "$AQUI/dados.sql" >/dev/null
echo "Banco de teste pronto."
