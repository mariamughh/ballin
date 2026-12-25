
# Irregular Income Management System

## Project Overview

Irregular Income Management System is a web-based
application designed for workers with irregular income.

The system helps workers manage their earnings,
divide their income into different financial boxes,
track bills, and record payments to helpers.

It also allows lenders to review workers' income
history and administrators to manage user accounts.

## Technologies Used

- HTML
- CSS
- JavaScript
- PHP
- MySQL
- XAMPP
- PDO
- Git and GitHub

## Project Setup

1. Install XAMPP.
2. Start Apache and MySQL.
3. Copy the project folder into the htdocs directory.
4. Open phpMyAdmin.
5. Create a database named irregular_income.
6. Import database/schema.sql.
7. Configure includes/db.php.
8. Open the project in your browser.

## Main Features

- User Registration and Login
- Role-Based Access Control
- Admin User Management
- Bills Management
- Wage Payments
- Financial Box Tracking
- Security and CSRF Protection

## Security

- Password hashing using password_hash().
- Password verification using password_verify().
- Prepared SQL statements using PDO.
- CSRF protection for forms.
- Role-based access control.
- Session regeneration after login.
