#!/bin/sh
set -eu
if [ ! -s .env.local ]; then
    php -r 'echo "APP_SECRET=".bin2hex(random_bytes(32)).PHP_EOL;' > .env.local
fi
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console app:seed-demo
exec php -d upload_max_filesize=5M -d post_max_size=25M -S 0.0.0.0:8000 -t public
