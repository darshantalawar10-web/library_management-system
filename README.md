# Library Management System

A PHP and MySQL web application for managing library activities. The supplied source files include administrator and member workflows, book issue/return operations, fines, analytics, QR-code workflows, recommendations, and gamification features.

> **Project status:** This repository contains the PHP source files and a supplementary SQL script for the gamification/PWA tables. The ZIP supplied for preparation did not include a complete database export or the base schema for the core library tables. You will need the original `library_db` database (or its complete SQL export) to run the whole application.

## Technology stack

- PHP
- MySQL / MariaDB
- HTML, CSS and JavaScript (used by the PHP pages)
- XAMPP for local development
- QR-code scanning support (`jsQR.min.js`)
- Progressive Web App support files (`manifest.json`, `manifest.php`, `service-worker.js`, `pwa-installer.js`)

## Features represented in the source

- User login, registration and logout
- Administrator and member dashboards
- Book and member management
- Book browsing and recommendations
- Book issue and return workflows
- Fine management
- Analytics dashboard
- QR-code generation, scanning and related actions
- Gamification engine, badges, points and leaderboard
- PWA manifest, service worker and push-subscription handling

Feature availability and behavior depend on the matching database schema and local configuration.

## Run locally with XAMPP

1. Install XAMPP and start **Apache** and **MySQL**.
2. Copy this repository folder into XAMPP's `htdocs` directory. For example: `C:\xampp\htdocs\library`.
3. Create or restore a MySQL database named `library_db` using the **complete original database export** for this project.
4. Copy `config.example.php` to `config.php`.
5. Edit `config.php` with your local MySQL host, username, password and database name. The `config.php` file is intentionally ignored by Git.
6. If your base database already contains the `members` table and its referenced columns, import `gamification.sql` through phpMyAdmin to add the supplementary gamification and push-subscription tables.
7. Open `http://localhost/library/login.php` in your browser. If Apache uses a non-default port, include that port in the URL (for example, `http://localhost:81/library/login.php`).

## Database notes

- `gamification.sql` is **not** a complete database backup. It creates supplementary tables (`badges`, `user_badges`, `points_history`, and `push_subscriptions`) and adds gamification columns to `members`.
- The SQL script expects a pre-existing `members` table with a `member_id` primary/unique key.
- Do not publish real member records, passwords, personal information, or production database credentials.

## Configuration

The application PHP files include `config.php`. Create it locally from `config.example.php`; do not commit the local file. Update the database values for your own XAMPP installation.

## Repository contents

The repository keeps the PHP application files, supporting JavaScript/PWA assets, the supplementary SQL script, and this documentation. Local configuration, the nested duplicate QR ZIP, and an ambiguous CSV/test artifact from the supplied archive are not included.

## Academic project

This project was prepared as an academic DBMS/web application portfolio repository. Update this README with your name, institution, screenshots, and any additional setup details you can verify before sharing it publicly.
