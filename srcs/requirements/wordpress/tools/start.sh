#!/bin/bash
echo "Wordpress: downloading ...";
cd /var/www/html
wp core download --allow-root

WP_ADMIN_PASSWORD=$(cat /run/secrets/wp_admin_password)
WP_USER_PASSWORD=$(cat /run/secrets/wp_user_password)
MYSQL_PASSWORD=$(cat /run/secrets/db_password)

# замена текста в конфиге на переменные среды
sed -i -e "s/\${MYSQL_DATABASE}/${MYSQL_DATABASE}/g" /var/www/wp-config.php
sed -i -e "s/\${MYSQL_USER}/${MYSQL_USER}/g" /var/www/wp-config.php
sed -i -e "s/\${MYSQL_PASSWORD}/${MYSQL_PASSWORD}/g" /var/www/wp-config.php
sed -i -e "s/\${MYSQL_HOST}/${MYSQL_HOST}/g" /var/www/wp-config.php

mv /var/www/wp-config.php /var/www/html/wp-config.php
chown -R www-data:www-data /var/www/*
chmod -R 755 /var/www/*
# создаем администратора
wp core install --url="$DOMAIN_NAME" --title="ecole 42" --admin_user="$WP_ADMIN" --admin_password="$WP_ADMIN_PASSWORD" --admin_email="$WP_ADMIN_EMAIL" --path="$WP_PATH" --allow-root

# создаем еще пользователя
wp user create "$WP_USER" "$WP_USER_EMAIL" --role=author --user_pass="$WP_USER_PASSWORD" --allow-root --path="$WP_PATH"

wp option update comments_notify 0 --allow-root
wp option update moderation_notify 0 --allow-root

# тема для wordpress
# wp theme install inspiro --activate --allow-root
echo "Wordpress: start in the foreground ...";
/usr/sbin/php-fpm8.2 -F
