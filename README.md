# HelpMe PDO version

## What changed
This version uses:
- PHP
- PDO
- MySQL / MariaDB
- phpMyAdmin import
- session login
- role-based access:
  - admin
  - employee
  - client

## Setup steps

### 1) Start your local server
Use XAMPP / WAMP / Laragon or PHP built-in server.

Example:
```bash
php -S localhost:8000
```

### 2) Create the database
Open phpMyAdmin and import `database.sql`.

Or run the SQL manually:
- create database `helpme_db`
- import all tables and seeds

### 3) Edit `config.php`
Set your database credentials if needed:
- host
- port
- db name
- db user
- db password

Default values are:
- user: `root`
- password: empty

### 4) Open the site
- `index.php` = public home
- `login.php` = login page
- `register.php` = client registration
- `admin.php` = admin dashboard
- `employee.php` = employee dashboard
- `client.php` = client dashboard

## Demo accounts
- Admin: `admin@helpme.local` / `admin123`
- Employé: `employee@helpme.local` / `emp123`
- Client: `client@helpme.local` / `client123`

## Main features
- search professionals
- filter by category / availability / price
- book a reservation
- admin add / edit / delete professionals
- employee view schedule
- client view own reservations
- chatbot with Mistral API or fallback mode

## phpMyAdmin
If you use phpMyAdmin:
1. Open phpMyAdmin
2. Create database `helpme_db`
3. Import `database.sql`
4. Update `config.php` if your MySQL credentials are different

## Notes
- If Mistral is not configured, the chatbot still replies with fallback answers.
- The site is designed to work without JSON storage.
