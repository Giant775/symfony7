# kvaala_symfony

## Symfony Project Introduction

This project is a custom Symfony 7.3 application (PHP 8.2) built to power the backend of the Kvaala map subscription platform. It replaces the previous Next.js + Supabase setup with a secure, scalable, and maintainable PHP-based architecture.

The system integrates with Stan Store via Zapier webhooks to handle subscription events and provides:

 - Authentication via secure magic links (no passwords)
 - Authorization to control user access to specific map products
 - A full-featured admin panel to manage maps, categories, locations, and users
 - API endpoints to serve dynamic map data to the frontend, such as categories, markers, and feedback links
 - Database integration using Doctrine ORM and MariaDB (Zone.ee hosting)

The frontend map interface remains separate but communicates with this backend through secure RESTful APIs. All map-related content (categories, icons, markers, metadata) is fetched from the backend database, ensuring centralized control and better security.

## Setup

### Environment
 - PHP (8.2.12)
 - MariaDB (10.4.32)

```bash
$ php --version
PHP 8.2.12 (cli) (built: Oct 24 2023 21:15:15) (ZTS Visual C++ 2019 x64)
Copyright (c) The PHP Group
Zend Engine v4.2.12, Copyright (c) Zend Technologies
```

```bash
$ composer -V
Composer version 2.8.10 2025-07-10 19:08:33
PHP version 8.2.12 ()
Run the "diagnose" command to get more detailed diagnostics output.
```

```bash
$ symfony -V
Symfony CLI version 5.12.0 (c) 2021-2025 Fabien Potencier (2025-06-16T09:40:30Z - stable)
```

### Install Dependencies

To run a Symfony 7.3 project successfully, need to install and enable the following PHP modules: `bz2`, `ldap`, `curl`, `fileinfo`, `gd`, `gettext`, `intl`, `mbstring`, `exif`, `mysqli`, `pdo_mysql`, `pdo_sqlite`, `imagick`, `apcu`, `sockets`, `sodium`, `openssl`, and `ftp`. These extensions are essential for core functionality, database support, image handling, encryption, and performance optimization.

```bash
$ composer install
```

### Create database and migrate tables

This project uses a MariaDB database named `kvaala`, which must be created with UTF-8 character encoding:

```sql
CREATE DATABASE kvaala CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
$ php bin/console make:migration
$ php bin/console doctrine:migrations:migrate
```

### Run

```bash
$ symfony serve:start

[OK] Web server listening
      The Web server is using PHP CGI 8.2.12
      http://127.0.0.1:8000

```


