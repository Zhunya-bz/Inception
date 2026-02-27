FROM debian:bookworm

RUN apt-get update
RUN apt-get install -y php php-fpm php-mysql curl sendmail 

EXPOSE 9000

COPY ./conf/www.conf /etc/php/8.2/fpm/pool.d/www.conf
COPY ./tools/* /var/www/

# WORDPRESS CONFIGURATION
RUN mkdir -p /run/php
RUN mkdir -p /var/www/html
RUN curl -O https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
RUN chmod +x wp-cli.phar
RUN mv wp-cli.phar /usr/local/bin/wp

RUN chmod +x /var/www/start.sh

CMD ["/var/www/start.sh"]
