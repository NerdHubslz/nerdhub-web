#!/bin/sh
set -eu

# Garante a estrutura de diretórios graváveis (importante quando storage/ é montado como volume)
mkdir -p \
    /var/www/html/storage/app/private \
    /var/www/html/storage/app/public \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

# Cria symlink de storage público se ainda não existir
if [ ! -L /var/www/html/public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

# Executa migrations opcionalmente no boot (defina RUN_MIGRATIONS=true)
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

# Gera caches de configuração, rotas, views, eventos e Filament usando as env vars de runtime
if [ "${SKIP_OPTIMIZE:-false}" != "true" ]; then
    php artisan optimize --no-interaction
fi

exec "$@"
