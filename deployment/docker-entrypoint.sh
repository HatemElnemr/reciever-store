#!/bin/sh
set -eu

port="${PORT:-8080}"
case "$port" in
    ''|*[!0-9]*) echo "PORT must be a numeric port." >&2; exit 1 ;;
esac

sed -ri "s/^Listen [0-9]+$/Listen ${port}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${port}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p /data/storage /data/catalog

# Initialize a newly attached Railway volume once; later deployments retain uploads and data.
if [ ! -f /data/.opencart-volume-initialized ]; then
    cp -a /opt/opencart-storage-seed/. /data/storage/
    cp -a /var/www/html/image/catalog/. /data/catalog/
    touch /data/.opencart-volume-initialized
fi

# New dependency files from a later image should be added without replacing persisted files.
if [ ! -f /data/storage/vendor/autoload.php ]; then
    mkdir -p /data/storage/vendor
    cp -a /opt/opencart-storage-seed/vendor/. /data/storage/vendor/
fi

mkdir -p /data/storage/backup /data/storage/cache /data/storage/download \
    /data/storage/logs /data/storage/marketplace /data/storage/session \
    /data/storage/upload
chown -R www-data:www-data /data/storage /data/catalog

rm -rf /var/www/html/image/catalog
ln -s /data/catalog /var/www/html/image/catalog

exec apache2-foreground
