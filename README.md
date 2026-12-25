# Expert Barber Shop

A booking and queue management website for Expert Barber Shop in Figa, Addis Ababa. Built as the BAIS 3331 course project at Addis Ababa University.

## Features

**Customers**
- Register, log in and book one or more services with a chosen or any available barber
- See only free times, then view, change or cancel bookings
- English and Amharic public pages and booking form

**Barbers**
- Daily appointment list and waiting line
- Record walk-ins and update each visit’s status

**Owner**
- Manage services, barbers, bookings, blocked times and shop settings
- Dashboard with revenue and barber reports

**Everyone**
- Live queue with an estimated waiting time

## Built with

HTML, CSS, Bootstrap 5, JavaScript, PHP (PDO) and MySQL, running on WAMP.

## Installation

1. Install WAMP, start it and wait for the green icon.
2. Put the project in `C:\wamp64\www\barber`.
3. Open phpMyAdmin and import `sql/expert_barber_shop_2.sql`.
4. Then import `sql/02_updates.sql` (once only).
5. Open <http://localhost/barber/>.

The database settings are in `config/db.php` (default user `root` with an empty password).

## Test accounts

| Role     | Phone      | Password     |
|----------|------------|--------------|
| Owner    | 0980453293 | Owner@123    |
| Barber   | 0911000001 | Barber@123   |
| Customer | 0911234567 | Customer@123 |

These are for local testing only. Change them before putting the site online.

## Project structure

```
barber/
├── assets/      styles and images
├── barber/      barber pages
├── config/      database connection
├── customer/    customer dashboard
├── includes/    login, booking rules, header and footer
├── lang/        English and Amharic text
├── owner/       owner pages
└── sql/         database scripts
```

## Security

- Passwords are hashed with `password_hash()`
- Database queries with user input use prepared statements
- Forms are protected with CSRF tokens
- Role checks on the server and automatic session timeout

## Team

| Member              | Area                                 |
|---------------------|--------------------------------------|
| Kenawak Michael     | Group leader, core system and booking |
| Isak Adem           | Public pages                         |
| Kidus Abebe         | Services and barbers                 |
| Mekuanint Getachew  | Queue and barber dashboard           |
| Mengistu Bezabih    | Booking management and settings      |
| Meron Tariku        | Reports, testing and documentation   |
