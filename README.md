# AutoTrack: Vehicle Maintenance and Service Tracker

WS101 Final Project | Web Systems and Technologies | BSIT | Holy Cross of Davao College

## Team Members

- [Your Full Name]
- [Teammate Name, if any]

## Description

AutoTrack is a PHP and MySQL web application that helps repair shops record vehicles and track every service done on them, such as oil changes, tire rotations, and brake work. It shows service history, upcoming due dates, and exports reports as CSV.

## Features

- Registration, login, and logout with hashed passwords
- Two user roles: Admin and Staff
- Vehicle management (add, view, edit, delete) with image upload
- Service records with a JOIN view of vehicle, service type, and mechanic
- Service types management (admin only)
- Search and filter, delete confirmation, and a "due within 30 days" dashboard
- CSV export of service records
- Server-side validation with friendly error messages
- Activity log and error log files

## Technologies

- PHP 8 (plain PHP, no frameworks)
- MySQL with PDO
- HTML and CSS

## Setup Instructions (Fresh XAMPP Install)

1. Install XAMPP and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the project folder `vehicleprojectws101` into `C:\xampp\htdocs\`.
3. Open `http://localhost/phpmyadmin`.
4. Click **New**, create a database named `autotrack`, then select it.
5. Click the **Import** tab, choose `database/project.sql` from the project folder, and click **Go**.
6. Check `config/database.php`. The defaults match a standard XAMPP install (host `localhost`, user `root`, empty password). Change them only if yours differ.
7. If you use a different folder name, change `BASE_URL` in `config/database.php` to match.
8. Open `http://localhost/vehicleprojectws101/` in your browser.

## Default Test Accounts

| Role  | Username | Password  |
|-------|----------|-----------|
| Admin | admin    | Admin@123 |
| Staff | staff1   | Staff@123 |

New accounts created through the Register page are Staff accounts.

## Project Structure

    config/        Database connection
    includes/      Header, footer, functions, authentication, shared forms
    pages/         Login, register, dashboard, and the vehicles, services,
                   and service_types modules
    assets/        CSS
    uploads/       Vehicle images
    logs/          error.log and activity.log
    database/      project.sql (exported database with sample data)