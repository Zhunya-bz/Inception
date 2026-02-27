#!/bin/bash
mkdir -p /run/mysqld
chown -R mysql:mysql /run/mysqld

MYSQL_PASSWORD=$(cat /run/secrets/db_password)
MYSQL_ROOT_PASSWORD=$(cat /run/secrets/db_root_password)

if [ ! -d "/var/lib/mysql/$MYSQL_DATABASE" ]; then
  mariadb-install-db 
  mariadbd --user=mysql --bootstrap <<-EOF
		USE mysql;
		FLUSH PRIVILEGES ;
		GRANT ALL ON *.* TO 'root'@'%' identified by '$MYSQL_ROOT_PASSWORD' WITH GRANT OPTION ;
		SET PASSWORD FOR 'root'@'%' = PASSWORD('$MYSQL_ROOT_PASSWORD');
		FLUSH PRIVILEGES ;
		CREATE DATABASE $MYSQL_DATABASE;
		CREATE USER '$MYSQL_USER'@'%' IDENTIFIED BY '$MYSQL_PASSWORD';
		GRANT ALL ON $MYSQL_DATABASE.* TO '$MYSQL_USER'@'%';
		FLUSH PRIVILEGES ;
		EOF
fi

exec mariadbd --user=mysql