*This project has been created as part of the 42 curriculum by ekanaeva.*

# Inception

## Description

Inception is a system administration project from the 42 school curriculum. The goal
is to design and deploy a small but production-like infrastructure entirely using
**Docker** and **Docker Compose**, where each service runs in its own dedicated
container built from a custom `Dockerfile` — no pre-made images from Docker Hub are
allowed for the core services.

The stack is composed of three services communicating over a private Docker network:

- **NGINX** — the sole entry point, acting as a TLS reverse proxy (TLSv1.2/1.3 only)
- **WordPress + PHP-FPM** — the web application, served without a standalone web server
- **MariaDB** — the relational database backend

All containers are orchestrated by a single `docker-compose.yml` file and managed
through a `Makefile`. Sensitive credentials are handled via Docker secrets, while
non-sensitive configuration is stored in a `.env` file. Persistent data (database
files and WordPress uploads) is stored in Docker volumes bind-mounted to the host.

<img src="architecture.png" alt="Inception Architecture" width="50%">

### Design Choices

#### Virtual Machines vs Docker

| | Virtual Machines | Docker Containers |
|---|---|---|
| **Isolation** | Full hardware-level isolation via hypervisor | Process-level isolation via Linux namespaces and cgroups |
| **Boot time** | Minutes | Seconds |
| **Size** | GBs (full OS per VM) | MBs (shared host kernel) |
| **Portability** | Limited — tightly coupled to hypervisor | High — runs identically on any Docker host |
| **Use case** | Strong security boundaries, different OSes | Lightweight, reproducible service deployment |

Docker was chosen for this project because it allows each service to be isolated,
reproducible, and described entirely as code (Dockerfile + Compose), without the
overhead of running a full OS per service. The 42 subject itself mandates Docker,
and it is the industry-standard tool for this kind of infrastructure work.

---

#### Secrets vs Environment Variables

| | Environment Variables | Docker Secrets |
|---|---|---|
| **Visibility** | Visible to all processes in the container and in `docker inspect` output | Mounted as a file at `/run/secrets/<name>`, not exposed in environment |
| **Security** | Risk of leaking through logs, child processes, or introspection | Significantly harder to accidentally expose |
| **Scope** | Available to any process that inherits the environment | Explicitly granted per service in `docker-compose.yml` |
| **Best for** | Non-sensitive config (hostnames, usernames, paths) | Passwords, API keys, certificates |

In this project, environment variables (via `srcs/.env`) are used for configuration
like `DOMAIN_NAME`, `MYSQL_HOST`, and `WP_PATH`. Passwords (`db_password`,
`db_root_password`, `wp_admin_password`, `wp_user_password`) are stored as Docker
secrets in plain-text files under `secrets/` and mounted read-only inside containers.

---

#### Docker Network vs Host Network

| | Docker Bridge Network | Host Network |
|---|---|---|
| **Isolation** | Containers communicate on a private virtual network | Container shares the host's network stack directly |
| **Port control** | Only explicitly published ports are reachable from outside | All ports are immediately exposed on the host |
| **Security** | Services not exposed unless deliberately published | No isolation — any open port is reachable |
| **DNS** | Docker provides automatic DNS resolution by service name | No Docker DNS — must use `localhost` or host IPs |

This project uses a custom **bridge network** named `inception`. Only NGINX
publishes a port to the outside world (443/HTTPS). WordPress and MariaDB are
strictly internal — they are reachable by service name (`mariadb`, `wordpress`)
within the network but invisible from the host or the internet. This enforces
the principle of least exposure.

---

#### Docker Volumes vs Bind Mounts

| | Docker Named Volumes | Bind Mounts |
|---|---|---|
| **Location** | Managed by Docker under `/var/lib/docker/volumes/` | Explicitly mapped to a path on the host |
| **Portability** | Portable, no dependency on host filesystem layout | Tied to a specific host path |
| **Access from host** | Possible but indirect | Direct — standard filesystem access |
| **Use case** | Truly isolated data managed by Docker | Data that must be inspectable or backed up from the host |

This project uses **bind mounts** configured as named volumes in `docker-compose.yml`.
The data directories (`/home/<user_login>/data/wp` and `/home/<user_login>/data/db`)
are explicitly created on the host by the `Makefile`, giving direct access to
persistent data for inspection and backup, while still being declared as volumes
in Compose for clean lifecycle management.

---

## Instructions

### Prerequisites

- Linux machine or VM (Debian/Ubuntu recommended)
- Docker Engine ≥ 20.10 with the `docker compose` plugin
- `make`
- `sudo` rights

### 1. Clone the repository
```bash
git clone https://github.com/<user_login>/inception.git
cd inception
```

### 2. Configure the environment

Create `srcs/.env`:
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

### 3. Create the secret files
```bash
echo -n "YourDBPassword!"    > secrets/db_password.txt
echo -n "YourRootPassword!"  > secrets/db_root_password.txt
echo -n "YourAdminPassword!" > secrets/wp_admin_password.txt
echo -n "YourUserPassword!"  > secrets/wp_user_password.txt
```

### 4. Add the domain to `/etc/hosts`
```bash
echo "127.0.0.1 <user_login>.42.fr" | sudo tee -a /etc/hosts
```

### 5. Build and start the stack
```bash
make
```

The site will be available at `https://<user_login>.42.fr`.
The WordPress admin panel is at `https://<user_login>.42.fr/wp-admin`.

> The TLS certificate is generated automatically inside the NGINX container at
> startup. Your browser will show a security warning for the self-signed cert —
> this is expected. Accept the exception to proceed.

### Makefile targets

| Command      | Effect |
|--------------|--------|
| `make`       | Create data directories, build images, start the stack |
| `make clean` | Stop and remove containers and named volumes (data on disk preserved) |
| `make fclean`| Full wipe — removes containers, images, and all data on disk |
| `make re`    | `fclean` + `make` — complete rebuild from scratch |

### Stopping the project
```bash
make clean    # stop containers, keep data on disk
make fclean   # stop containers, delete everything including data
```

For more detailed instructions, refer to:
- [`USER_DOC.md`](USER_DOC.md) — for administrators managing the running stack
- [`DEV_DOC.md`](DEV_DOC.md) — for developers setting up or modifying the project

---

## Resources

### Docker & Infrastructure

- [Docker official documentation](https://docs.docker.com/)
- [Docker Compose reference](https://docs.docker.com/compose/compose-file/)
- [Docker secrets documentation](https://docs.docker.com/engine/swarm/secrets/)
- [Dockerfile best practices](https://docs.docker.com/develop/develop-images/dockerfile_best-practices/)
- [NGINX documentation](https://nginx.org/en/docs/)
- [NGINX as a reverse proxy](https://docs.nginx.com/nginx/admin-guide/web-server/reverse-proxy/)

### WordPress & MariaDB

- [WordPress CLI (WP-CLI) documentation](https://developer.wordpress.org/cli/commands/)
- [MariaDB documentation](https://mariadb.com/kb/en/documentation/)
- [PHP-FPM configuration guide](https://www.php.net/manual/en/install.fpm.configuration.php)

### TLS & Security

- [OpenSSL documentation](https://www.openssl.org/docs/)
- [TLS 1.2 vs TLS 1.3 — NGINX configuration](https://nginx.org/en/docs/http/ngx_http_ssl_module.html)

### Background reading

- [Containers vs Virtual Machines (Red Hat)](https://www.redhat.com/en/topics/containers/containers-vs-vms)
- [Docker networking overview](https://docs.docker.com/network/)
- [Understanding Docker volumes](https://docs.docker.com/storage/volumes/)
- [12-Factor App methodology](https://12factor.net/) — particularly factors III (Config) and IV (Backing services)

### AI usage

AI (Claude by Anthropic) was used during this project for the following tasks:

- **Documentation** — generating the structure and content of `README.md`,
  `USER_DOC.md`, and `DEV_DOC.md` based on project requirements and actual
  configuration values.
- **Debugging assistance** — helping interpret Docker error logs and identify
  misconfigurations in `docker-compose.yml` and Dockerfile entrypoint scripts.
- **Comparison writing** — drafting the VM vs Docker, Secrets vs Env Vars,
  and networking comparison tables in this README.

AI was **not** used to write Dockerfiles, entrypoint scripts, NGINX configuration,
or any other functional part of the project. All infrastructure code was written
and tested manually.