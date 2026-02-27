all:
	mkdir -p /home/$(USER)/data/wp
	mkdir -p /home/$(USER)/data/db
	docker compose -f srcs/docker-compose.yml up --build
clean:
	docker compose -f srcs/docker-compose.yml down -v
fclean: clean
	sudo rm -rf /home/$(USER)/data
	docker compose -f srcs/docker-compose.yml down --rmi all -v
re:	fclean all
	
