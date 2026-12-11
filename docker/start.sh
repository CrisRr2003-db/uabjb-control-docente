#!/bin/sh
set -e

PORT_TO_USE=${PORT:-80}
sed -i "s/listen 80;/listen ${PORT_TO_USE};/g" /etc/nginx/http.d/default.conf

php artisan config:clear
php artisan route:clear
php artisan view:clear

php artisan migrate --force

php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

Illuminate\Support\Facades\DB::table("users")->updateOrInsert(
    ["email" => "admin@uabjb.edu.bo"],
    [
        "name" => "Administrador",
        "password" => password_hash("12345678", PASSWORD_BCRYPT),
        "role" => "administrador",
        "created_at" => now(),
        "updated_at" => now()
    ]
);

Illuminate\Support\Facades\DB::table("users")
    ->where("email", "!=", "admin@uabjb.edu.bo")
    ->update(["role" => "docente"]);

if (Illuminate\Support\Facades\DB::table("zonas")->count() === 0) {
    Illuminate\Support\Facades\DB::table("zonas")->insert([
        "nombre" => "Campus UABJB - Ingeniería de Sistemas",
        "poligono" => "[[-14.824589452387528,-64.89001615610053],[-14.823407073934824,-64.88688279164455],[-14.826643041719478,-64.88533757081696],[-14.828095062822054,-64.88705448284763],[-14.828012090450047,-64.8895225438917]]",
        "created_at" => now(),
        "updated_at" => now()
    ]);
}
'

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

php-fpm -D
exec nginx -g "daemon off;"