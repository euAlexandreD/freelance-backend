#!/bin/sh
# Sobe a API em produção: prepara o Laravel, aplica as migrations e roda, no mesmo
# container, o servidor web, a fila de e-mails e o agendador (o plano grátis do
# Render só permite um serviço, sem worker separado).
set -e

php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan migrate --force
# Só as categorias: os dados de demonstração (senha "password") não vão para produção.
php artisan db:seed --class=CategoriaServicoSeeder --force

# Sem S3 configurado, as fotos ficam no disco do container (somem a cada deploy).
php artisan storage:link 2>/dev/null || true

# Se a fila ou o agendador caírem, sobem de novo depois de 5 s.
(while true; do php artisan queue:work --tries=3 --max-time=3600 || true; sleep 5; done) &
(while true; do php artisan schedule:work || true; sleep 5; done) &

exec frankenphp php-server --listen ":${PORT:-8080}" --root public/
