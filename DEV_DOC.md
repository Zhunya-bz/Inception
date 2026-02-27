# Inception — Developer Documentation

This document describes how to set up, build, and manage the Inception project
from a developer perspective. It covers prerequisites, configuration, the build
pipeline, container management, and data persistence.

---

## 1. Project Overview

Inception is a system administration exercise from the 42 school curriculum.
The goal is to build a small but production-like infrastructure using Docker and
Docker Compose, where every service runs in a **custom-built** image.

### Stack summary
```
Host machine (Linux / VM)
└── Docker network: inception
    ├── nginx       ← TLS reverse proxy (port 443 exposed)
    ├── wordpress   ← PHP-FPM application (internal)
    └── mariadb     ← Database server (internal, hostname: mariadb)
```

### Project structure
```
inception/
├── Makefile
├── secrets/
│   ├── db_password.txt
│   ├── db_root_password.txt
│   ├── wp_admin_password.txt
│   └── wp_user_password.txt
└── srcs/
    ├── docker-compose.yml
    ├── .env
    └── requirements/
        ├── mariadb/
        │   ├── conf/
        │   ├── tools/
        │   ├── Dockerfile
        │   └── .dockerignore
        ├── nginx/
        │   ├── conf/
        │   ├── tools/
        │   ├── Dockerfile
        │   └── .dockerignore
        └── wordpress/
            ├── conf/
            ├── tools/
            ├── Dockerfile
            └── .dockerignore
```

> **Note:** The `secrets/` directory sits at the project root, alongside the
> `Makefile` and `srcs/`, not inside `srcs/requirements/` as one might expect.
> Keep this in mind when referencing secret paths in `docker-compose.yml`.

---

## 2. Prerequisites

### System requirements

- A Linux machine or virtual machine (Debian/Ubuntu recommended)
- **Docker Engine** ≥ 20.10
- **Docker Compose** ≥ 2.x (`docker compose` plugin)
- **make**
- `sudo` rights (required by `make fclean` to remove host data directories)

> No need to generate a TLS certificate manually — the NGINX container handles
> certificate generation automatically at startup via its entrypoint script.

### Install Docker (Debian/Ubuntu)
```bash
sudo apt update && sudo apt install -y ca-certificates curl gnupg
curl -fsSL https://download.docker.com/linux/debian/gpg \
  | sudo gpg --dearmor -o /etc/apt/keyrings/docker.gpg
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.gpg] \
  https://download.docker.com/linux/debian $(. /etc/os-release && echo $VERSION_CODENAME) stable" \
  | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null
sudo apt update && sudo apt install -y docker-ce docker-ce-cli containerd.io docker-compose-plugin
sudo usermod -aG docker $USER  # log out and back in to apply
```

### Domain name resolution
```bash
echo "127.0.0.1 <user_login>.42.fr" | sudo tee -a /etc/hosts
```

---

## 3. Environment Configuration

### 3.1 The `.env` file

Create `srcs/.env` with the following content, replacing each value to match
your setup:
```dotenv
DOMAIN_NAME=<user_login>.42.fr

# MYSQL SETUP
MYSQL_USER=<db_user>
MYSQL_DATABASE=<db_name>
MYSQL_HOST=mariadb

# WP VARIABLES
WP_ADMIN=<wp_admin_username>
WP_ADMIN_EMAIL=<wp_admin_email>
WP_PATH=/var/www/html
WP_USER=<wp_username>
WP_USER_EMAIL=<wp_user_email>
```

`MYSQL_HOST=mariadb` matches the service name in `docker-compose.yml`, which
Docker resolves automatically on the internal network. Do not change this value.

`WP_PATH=/var/www/html` is the path **inside** the WordPress container where
the application files are served from. It is used by the WordPress entrypoint
script to run `wp-cli` commands.

### 3.2 Secret files

The `secrets/` directory at the project root must contain the following files,
each holding a single password with no trailing newline:
```bash
echo -n "YourDBPassword!"    > secrets/db_password.txt
echo -n "YourRootPassword!"  > secrets/db_root_password.txt
echo -n "YourAdminPassword!" > secrets/wp_admin_password.txt
echo -n "YourUserPassword!"  > secrets/wp_user_password.txt
```

These four secrets map to the following roles:

| File                    | Used by              | Role                                   |
|-------------------------|----------------------|----------------------------------------|
| `db_password.txt`       | WordPress + MariaDB  | Password for the WordPress DB user     |
| `db_root_password.txt`  | MariaDB              | MariaDB root account password          |
| `wp_admin_password.txt` | WordPress            | Password for the WordPress admin account |
| `wp_user_password.txt`  | WordPress            | Password for the WordPress regular user  |

They are declared in `docker-compose.yml` under the top-level `secrets:` key
and mounted read-only inside each container at `/run/secrets/<name>`.

> Add the following to `.gitignore` to avoid committing sensitive files:
> ```
> secrets/
> srcs/.env
> ```

---

## 4. Makefile Reference
```makefile
all:
    mkdir -p /home/$(USER)/data/wp
    mkdir -p /home/$(USER)/data/db
    docker compose -f srcs/docker-compose.yml up --build

clean:
    docker compose -f srcs/docker-compose.yml down -v

fclean: clean
    sudo rm -rf /home/$(USER)/data
    docker compose -f srcs/docker-compose.yml down --rmi all -v

re: fclean all
```

### Target breakdown

| Target              | What it does |
|---------------------|--------------|
| `make` / `make all` | Creates `/home/<user_login>/data/wp` and `/home/<user_login>/data/db` on the host, then builds all images and starts the stack. |
| `make clean`        | Runs `docker compose down -v` — stops and removes all containers and named volumes. Host data directories are **untouched**. |
| `make fclean`       | Runs `clean`, then deletes all host data directories with `sudo rm -rf`, and removes all built images with `--rmi all`. |
| `make re`           | Runs `fclean` then `all` — full teardown and cold rebuild from scratch. |

### Important behaviours to know

`make all` uses `--build`, which forces Docker to rebuild images on every run,
ensuring any changes to Dockerfiles or configuration are always picked up.

`make clean` passes `-v` to `docker compose down`, removing **named volumes**
declared in `docker-compose.yml`. Because volumes are bind-mounted from
`/home/<user_login>/data/`, the actual files on disk are preserved — only the
Docker volume references are dropped.

`make fclean` is the only target that deletes data on disk. It requires `sudo`
because container processes may have written files as root.

`make re` is a guaranteed clean slate. Use it after changing Dockerfiles,
entrypoint scripts, the `.env` file, or secret values.

---

## 5. Building and Launching the Project

### First launch
```bash
make
```

Docker Compose will build a custom image for each service, create the `inception`
bridge network, mount the host directories as volumes, and start `mariadb` first,
then `wordpress`, then `nginx` (respecting `depends_on`). The NGINX container
will generate its self-signed TLS certificate automatically during startup.

### Verify the stack is up
```bash
docker compose -f srcs/docker-compose.yml ps
```

All three services should show `running`.

---

## 6. Container and Volume Management

### Useful Docker commands
```bash
# Open a shell inside a container
docker exec -it nginx     bash
docker exec -it wordpress bash
docker exec -it mariadb   bash

# Follow logs for a single service
docker logs -f wordpress

# Inspect a container's full configuration
docker inspect <container-name>

# Check real-time resource usage
docker stats
```

### Network inspection
```bash
docker network ls
docker network inspect network_project
```

### Volume inspection
```bash
docker volume ls
docker volume inspect db
docker volume inspect wp
```

### MariaDB console access
```bash
docker exec -it mariadb bash
# Inside the container — as the WordPress user:
mariadb -u <db_user> -p <db_name>
# Enter the password from secrets/db_password.txt

# Or as root:
mariadb -u root -p
# Enter the password from secrets/db_root_password.txt
```

---

## 7. Data Storage and Persistence

### Host paths

| Data      | Host path                          | Mounted into container at |
|-----------|------------------------------------|---------------------------|
| WordPress | `/home/<user_login>/data/wp`       | `/var/www/html`           |
| MariaDB   | `/home/<user_login>/data/db`       | `/var/lib/mysql`          |

Both are declared as bind-mount volumes in `docker-compose.yml`:
```yaml
volumes:
  wordpress:
    driver: local
    driver_opts:
      type: none
      o: bind
      device: /home/${USER}/data/wp
  mariadb:
    driver: local
    driver_opts:
      type: none
      o: bind
      device: /home/${USER}/data/db
```

### Persistence matrix

| Command       | Containers | Images    | Named volumes | Host data dirs               |
|---------------|:----------:|:---------:|:-------------:|:----------------------------:|
| `make clean`  | ✗ removed  | ✓ kept    | ✗ removed     | ✓ **kept on disk**           |
| `make fclean` | ✗ removed  | ✗ removed | ✗ removed     | ✗ **deleted (`sudo rm -rf`)** |
| `make re`     | rebuilt    | rebuilt   | recreated     | ✗ deleted then recreated     |

> After `make fclean` or `make re`, WordPress and the database are fully
> reinitialised on the next `make all`. Container entrypoint scripts handle
> this automatically using the values from `.env` and the secret files.

---

*For end-user instructions on accessing and managing the running stack, refer to `USER_DOC.md`.*