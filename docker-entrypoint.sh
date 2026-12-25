#!/bin/bash
set -e

# Railway dynamically injects $PORT
PORT="${PORT:-80}"
echo "Listen ${PORT}" > /etc/apache2/ports.conf

# Remove any conflicting MPMs
rm -f /etc/apache2/mods-enabled/mpm_event.load /etc/apache2/mods-enabled/mpm_event.conf /etc/apache2/mods-enabled/mpm_worker.load /etc/apache2/mods-enabled/mpm_worker.conf
a2enmod mpm_prefork 2>/dev/null || true

# Ensure permissions for writable
mkdir -p /var/www/html/writable/cache /var/www/html/writable/session /var/www/html/writable/logs
chown -R www-data:www-data /var/www/html/writable
chmod -R 775 /var/www/html/writable

# Ensure upload directory for product photos is writable
mkdir -p /var/www/html/public/uploads/barang
chown -R www-data:www-data /var/www/html/public/uploads
chmod -R 775 /var/www/html/public/uploads

# Automated database setup & migration to MySQL if configured
if [ -n "$DB_HOST" ] || [ -n "$MYSQLHOST" ]; then
    echo "=========================================================="
    echo "MySQL database detected. Running automated migration..."
    echo "=========================================================="
    php /var/www/html/scripts/migrate_sqlite_to_mysql.php || true
    
    echo "=========================================================="
    echo "Importing STO Header & Detail from CSV files..."
    echo "=========================================================="
    php /var/www/html/scripts/import_book1_dtl.csv.php || true

    echo "=========================================================="
    echo "Updating STO Number Format to STO + YYMM + Sequence..."
    echo "=========================================================="
    php /var/www/html/scripts/update_sto_format.php || true
fi

exec apache2-foreground
