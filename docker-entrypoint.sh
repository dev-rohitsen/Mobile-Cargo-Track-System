#!/bin/sh
set -e

PORT="${PORT:-10000}"

sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Rewrite any Apache 301/302 Location headers (like mod_dir's /admin -> :10000/admin/) to HTTPS without port
cat << 'EOF' > /etc/apache2/conf-available/render-proxy.conf
UseCanonicalName Off
UseCanonicalPhysicalPort Off
<IfModule mod_headers.c>
    Header always edit Location ^http://([^:/]+)(:[0-9]+)?/(.*)$ https://$1/$3
</IfModule>
EOF
a2enconf render-proxy >/dev/null 2>&1 || true

exec apache2-foreground
