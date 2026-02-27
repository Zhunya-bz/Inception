FROM debian:bookworm

RUN apt-get update
RUN apt-get install -y mariadb-server

COPY ./conf/50-server.cnf /etc/mysql/mariadb.conf.d/
COPY ./tools/* /tmp/

RUN chmod +x /tmp/start.sh

EXPOSE 3306

CMD ["/tmp/start.sh"]
