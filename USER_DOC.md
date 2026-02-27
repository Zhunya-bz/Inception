# Inception — User Documentation

Welcome to the Inception project. This document is intended for end users and
administrators who need to understand, run, and maintain the infrastructure stack
without necessarily knowing the technical implementation details.

---

## 1. What Services Are Provided?

The Inception stack runs three core services, each in its own Docker container,
all communicating through a private internal network:

| Service       | Description |
|---------------|-------------|
| **NGINX**     | The entry point of the stack. Acts as a reverse proxy and TLS terminator. All web traffic arrives here first and is forwarded to the appropriate service. |
| **WordPress** | The main website and content management platform. It serves the web application and its pages to visitors. |
| **MariaDB**   | The relational database server. It stores all WordPress data (posts, users, settings, etc.). |

> **Note:** NGINX is the **only** service exposed to the outside world (port 443/HTTPS).
> WordPress and MariaDB are internal only and cannot be reached directly from outside.

---

## 2. Starting and Stopping the Project

All operations are managed through the `Makefile` at the root of the project.

### Start the project
```bash
make
```

This automatically creates the required data directories on the host and builds
the Docker images before starting all containers.

### Stop the project and remove containers (keep data)
```bash
make clean
```

Stops and removes all running containers and their volumes, but the data
directories on the host (`/home/ekanaeva/data/`) are **preserved**. Your
database and WordPress files remain intact on disk.

### Full wipe — remove everything including data
```bash
make fclean
```

Runs `clean`, then **permanently deletes** the host data directories
(`/home/ekanaeva/data/`) and removes all built Docker images.
Use with caution — this cannot be undone.

### Full rebuild from scratch
```bash
make re
```

Equivalent to `make fclean` followed by `make all`. Wipes everything and
rebuilds the entire stack from zero. Use this after major configuration changes.

---

## 3. Accessing the Website and the Administration Panel

### Website (public frontend)

Open your browser and navigate to:
```
https://<your-login>.42.fr
```

> **Important:** The site uses a **self-signed TLS certificate**, so your browser
> will show a security warning. This is expected behaviour — accept the exception
> to continue.

### WordPress Administration Panel
```
https://<your-login>.42.fr/wp-admin
```

Log in with the `manager` account (see Section 4 for credentials).

---

## 4. Locating and Managing Credentials

### Environment file

Located at `srcs/.env`. Contains all non-sensitive configuration:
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

### Secret files (passwords)

Passwords are stored as plain-text secret files under `srcs/requirements/secrets/`.
They are injected into containers via Docker secrets and are never exposed in
the environment file.

| File                    | Contains                                    |
|-------------------------|---------------------------------------------|
| `db_password.txt`       | Password for the  database user             |
| `db_root_password.txt`  | Root password for MariaDB                   |
| `wp_admin_password.txt` | Password for the WordPress admin            |
| `wp_user_password.txt`  | Password for the WordPress user             |

> **Security notice:** These files must **never** be committed to a public
> repository. They must be listed in `.gitignore`.

---

## 5. Checking That Services Are Running Correctly

### Check container status
```bash
docker ps
```

You should see three containers listed — nginx, wordpress, mariadb — each with
`Up` in the `STATUS` column.

### View container logs
```bash
docker logs nginx
docker logs wordpress
docker logs mariadb
```

Look for `ERROR` or `FATAL` messages. A healthy startup ends with each service
reporting that it is ready.

### Quick health checklist

| Check                  | How to verify                                           |
|------------------------|---------------------------------------------------------|
| NGINX reachable        | `https://<your-login>.42.fr` loads in the browser       |
| WordPress running      | Homepage displays without errors                        |
| Database connected     | WordPress content loads (requires a live DB)            |
| Admin panel accessible | Login at `https://<your-login>.42.fr/wp-admin` succeeds |

### Restart a specific container
```bash
docker restart nginx
docker restart wordpress
docker restart mariadb
```

---

## 6. Data Persistence

Persistent data lives in two directories on the host machine:

| Path                        | Contents                                       |
|-----------------------------|------------------------------------------------|
| `/home/ekanaeva/data/wp`    | WordPress core files, themes, plugins, uploads |
| `/home/ekanaeva/data/db`    | MariaDB database files                         |

These directories are created automatically by `make all` and survive
`make clean`. They are only removed when you run `make fclean` or `make re`.

---

*For technical setup and developer workflow, refer to `DEV_DOC.md`.*