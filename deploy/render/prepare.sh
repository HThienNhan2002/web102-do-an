#!/bin/sh
# Build only. This fresh fixture is created in an isolated layer, never on the developer's machine.
set -eu
cd /srv/boxing/CODE/boxing-shop
export APP_ENV=testing APP_DEBUG=false DB_CONNECTION=sqlite LOG_CHANNEL=stderr
export DB_DATABASE="$PWD/storage/boxing/demo.sqlite"
export CACHE_STORE=array SESSION_DRIVER=array QUEUE_CONNECTION=sync
export COMPOSER_ALLOW_SUPERUSER=1
APP_KEY=$(php -r 'echo "base64:", base64_encode(random_bytes(32));')
export APP_KEY
mkdir -p bootstrap/cache database/factories storage/app/private storage/app/public storage/boxing \
    storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
test ! -f .env
test ! -e "$DB_DATABASE"
touch "$DB_DATABASE"
composer dump-autoload --no-dev --no-plugins --no-scripts --optimize --no-interaction
composer check-platform-reqs --no-dev
php artisan package:discover --no-interaction
php artisan migrate --force --no-interaction
php artisan db:seed --class=DuLieuMauSeeder --force --no-interaction
# Only the container's Blade copy gets a demo notice. No changes to the local project.
file=resources/views/cua-hang/khung.blade.php
grep -q '<body>' "$file"
sed -i 's@<body>@<body><div role="note" style="background:#191b20;color:white;text-align:center;padding:8px 12px;font:14px/1.45 Arial,sans-serif">Bản dùng thử. Chỉ nhập thông tin giả lập. Cửa hàng không giao hàng hoặc thu tiền thật.</div>@' "$file"
php artisan view:cache
php -r '
$db = new PDO("sqlite:" . getenv("DB_DATABASE"));
foreach (["san_phams"=>4, "users"=>2, "danh_mucs"=>2, "don_hangs"=>0] as $table=>$n) {
    if ((int)$db->query("SELECT COUNT(*) FROM ".$table)->fetchColumn() !== $n) {
        throw new RuntimeException("Unexpected demo data in ".$table);
    }
}
foreach ($db->query("SELECT hinh_anh FROM san_phams") as $row) {
    if (!is_file("storage/app/public/".$row["hinh_anh"])) {
        throw new RuntimeException("Missing demo image");
    }
}
'
echo "Boxing Shop: 4 products, 2 categories, 2 demo users and no orders."
