#!/usr/bin/env bash
set -e

cd /var/www/html

echo "[entrypoint] Préparation de l'application Symfony (APP_ENV=${APP_ENV:-prod})..."

# Permissions sur le cache / logs
mkdir -p var/cache var/log
chown -R www-data:www-data var

# Cache prod (auto-scripts désactivés au build, on chauffe ici avec l'env présent)
php bin/console cache:clear --no-warmup
php bin/console cache:warmup

# Migrations Doctrine (la DB est déjà "healthy" via depends_on, petite tolérance malgré tout)
echo "[entrypoint] Exécution des migrations Doctrine..."
for i in 1 2 3 4 5; do
    if php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration; then
        break
    fi
    echo "[entrypoint] DB pas encore prête, nouvelle tentative ($i/5)..."
    sleep 3
done

chown -R www-data:www-data var

echo "[entrypoint] Démarrage des services."
exec "$@"
