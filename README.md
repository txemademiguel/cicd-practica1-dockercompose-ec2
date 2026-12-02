# 🚀 CI/CD con Docker Compose y GitHub Actions en AWS EC2

Repositorio oficial para la práctica de despliegue continuo de una arquitectura web multicontenedor utilizando **Docker Compose**, **GitHub Actions (Self-Hosted Runner)** y una instancia **Amazon EC2** (AWS Academy Learner Lab / 2º DAW).

---

## 📐 Arquitectura del Sistema

La solución despliega un stack desacoplado de 4 servicios sobre una red privada virtual de tipo `bridge` (`red_practica`):

```
                        ┌─────────────────────────────────────────┐
                        │            Usuario / Navegador          │
                        └────────────────────┬────────────────────┘
                                             │
                       ┌─────────────────────┴─────────────────────┐
                       │                                           │
                Puerto :8080                                Puerto :8081
                       │                                           │
                       ▼                                           ▼
┌────────────────────────────────────────────┐   ┌───────────────────────────────────┐
│  web_nginx (Nginx Alpine)                  │   │  phpmyadmin (phpMyAdmin)          │
│  Servidor Web Frontal / Reverse Proxy      │   │  Administración Gráfica BBDD      │
└──────────────────────┬─────────────────────┘   └─────────────────┬─────────────────┘
                       │ FastCGI (:9000)                           │
                       ▼                                           │
┌────────────────────────────────────────────┐                     │
│  php_app (PHP 8.3-FPM + PDO MySQL)         │                     │
│  Procesamiento backend y filtros dinámicos │                     │
└──────────────────────┬─────────────────────┘                     │
                       │                                           │
                       │               Red Interna                 │
                       └───────────────────┬───────────────────────┘
                                           │
                                           ▼
                       ┌───────────────────────────────────────────┐
                       │  db_mysql (MySQL 8.0)                     │
                       │  Puerto interno :3306                     │
                       │  Volumen nombrado: datos_mysql            │
                       │  Secretos: /run/secrets/db_*              │
                       └───────────────────────────────────────────┘
```

### 🛠️ Componentes y Tecnologías

1. **`web_nginx`**: Servidor Nginx (`nginx:alpine`) que escucha en el puerto host `8080`, sirve archivos estáticos y redirige peticiones PHP al backend mediante FastCGI.
2. **`php_app`**: Imagen personalizada basada en `php:8.3-fpm-alpine` con la extensión `pdo_mysql` compilada. Procesa la lógica de negocio y filtros GET.
3. **`db_mysql`**: Servidor de base de datos MySQL 8.0. Incorpora comprobaciones periódicas de salud (`healthcheck`) y carga segura de contraseñas mediante **Docker Secrets**.
4. **`phpmyadmin`**: Interfaz web expuesta en el puerto `8081` conectada directamente a la base de datos MySQL dentro de la red privada.

---

## 📂 Estructura del Repositorio

```text
cicd-practica1-dockercompose-ec2/
├── .github/
│   └── workflows/
│       └── deploy.yml          # Workflow de CI/CD para GitHub Actions
├── mysql/
│   └── init.sql            # Script SQL de inicialización de la BBDD
├── nginx/
│   └── default.conf        # Configuración del virtualhost de Nginx
├── php/
│   ├── Dockerfile          # Construcción de la imagen personalizada PHP 8.3-FPM
│   └── src/
│       └── index.php       # Aplicación PHP con filtros GET y enlace dinámico
├── secrets/
│   ├── db_password.txt     # Credencial del usuario estándar de BBDD
│   └── db_root_password.txt# Credencial de administración de BBDD
├── compose.yaml            # Archivo de orquestación de Docker Compose V2
└── README.md               # Documentación del proyecto
```

---

## 🚀 Guía de Despliegue en AWS EC2

### 1. Requisitos Previos en AWS

1. Crear una instancia **Amazon EC2** con **Ubuntu 24.04 LTS** o **22.04 LTS** en AWS Academy Learner Lab (tipo `t3.small` recomendado).
2. Configurar el **Grupo de Seguridad (Security Group)** añadiendo las siguientes reglas de entrada (*Inbound Rules*):
   * **SSH (22)**: Acceso por consola.
   * **Custom TCP (8080)**: Acceso a la aplicación web principal.
   * **Custom TCP (8081)**: Acceso a phpMyAdmin.

---

### 2. Aprovisionamiento de la Instancia EC2

Conéctate por SSH a tu instancia y ejecuta los siguientes comandos para preparar el entorno Docker:

```bash
# 1. Actualizar e instalar Docker Engine y Docker Compose V2
sudo apt update && sudo apt install -y docker.io docker-compose-v2 git

# 2. Habilitar e iniciar el servicio Docker
sudo systemctl enable --now docker

# 3. Asignar el usuario ubuntu al grupo docker (evita requerir 'sudo')
sudo usermod -aG docker ubuntu
newgrp docker
```

---

### 3. Configurar el Self-Hosted Runner de GitHub Actions

1. En tu repositorio de GitHub, ve a **Settings > Actions > Runners > New self-hosted runner**.
2. Selecciona la plataforma **Linux (x64)**.
3. Ejecuta los comandos generados en la consola de tu máquina EC2:

```bash
# Crear directorio y descargar la aplicación del runner
mkdir actions-runner && cd actions-runner
curl -o actions-runner-linux-x64-2.320.0.tar.gz -L URL_DESCARGA_GITHUB_RUNNER
tar xzf ./actions-runner-linux-x64-2.320.0.tar.gz

# Registrar el ejecutor con el token de tu repositorio
./config.sh --url https://github.com/txemademiguel/cicd-practica1-dockercompose-ec2 --token TU_RUNNER_TOKEN

# Instalar e iniciar el ejecutor como servicio permanente de systemd
sudo ./svc.sh install ubuntu
sudo ./svc.sh start
```

---

## ⚙️ Uso de Docker Compose en Local / Servidor

### Iniciar el Stack Completo

Para construir las imágenes personalizadas y arrancar todos los servicios en segundo plano:

```bash
docker compose up -d --build
```

### Comprobar el Estado de los Servicios

```bash
docker compose ps
```

*Todos los servicios deben mostrar estado `Up` o `Up (healthy)`.*

### Ver Registros en Tiempo Real

```bash
docker compose logs -f
```

### Detener el Stack Preservando los Datos

```bash
docker compose down
```

### Detener y Limpiar Volúmenes y Redes

```bash
docker compose down -v
```

---

## 🔄 Pipeline de Integración y Entrega Continua (CI/CD)

El archivo `.github/workflows/deploy.yml` automatiza el despliegue en la EC2 tras cada commit en la rama `main`:

```yaml
name: CD - Despliegue Práctica 2 en AWS EC2

on:
  push:
    branches:
      - main
  workflow_dispatch:

jobs:
  deploy:
    name: Desplegar Stack Multicontenedor
    runs-on: self-hosted  # Se ejecuta directamente en la instancia EC2

    steps:
      - name: Descargar código fuente del repositorio
        uses: actions/checkout@v4

      - name: Reconstruir y desplegar contenedores
        run: |
          docker compose down
          docker compose up -d --build --remove-orphans

      - name: Limpieza de imágenes obsoletas
        run: |
          docker image prune -f

      - name: Comprobar estado final de los servicios
        run: |
          docker compose ps
```

---

## 🧪 Verificación y Pruebas

Una vez desplegada la aplicación, accede desde tu navegador web utilizando la **IP pública de tu máquina EC2**:

1. **Aplicación Web Principal (Catálogo de Productos y Filtros):**
   `http://<IP_PUBLICA_EC2>:8080`
2. **Administrador de Base de Datos (phpMyAdmin):**
   `http://<IP_PUBLICA_EC2>:8081`
   * **Servidor**: `db_mysql`
   * **Usuario**: `usuario_daw` (o `root`)
   * **Contraseña**: La configurada en `secrets/db_password.txt` (o `secrets/db_root_password.txt`).

---

## 🛡️ Licencia y Autoría

* **Autor**: Txema De Miguel
* **Asignatura**: Despliegue de Aplicaciones Web (2º DAW)
* **Licencia**: MIT License
