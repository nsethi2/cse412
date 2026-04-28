# CSE 412 – Group 19 – Phase 03
## Library Study Room Reservation System

---

## Technology Stack

| Layer      | Technology                      |
|------------|---------------------------------|
| Front-End  | HTML, CSS (custom), PHP views   |
| Back-End   | PHP 8.x (procedural)            |
| Database   | PostgreSQL 14+                  |
| DB Driver  | PHP `pg_*` native functions     |
| Server     | Apache 2 or PHP built-in server |

---

## Prerequisites

- PHP 8.0+ with the `pgsql` extension enabled
- PostgreSQL 14+
- PHP's built-in dev server (make sure it is in path)

---

## Setup Instructions

### Step 1 – Create the PostgreSQL Database (this can also be done in pgadmin)

Open a terminal and run:

```bash
psql -U postgres
```

Inside psql:

```sql
CREATE DATABASE library_reservation;
\q
```

### Step 2 – Run the Setup SQL (onle run this ONCE to populate initial data)

```bash
psql -U postgres -d library_reservation -f database_setup.sql
```

This creates all 6 tables and inserts the sample data (branches, rooms, amenities, 5 demo users, 3 sample reservations).

### Step 3 – Configure the Database Connection

Open `includes/db.php` and update:

```php
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'library_reservation');
define('DB_USER', 'postgres');       // ← your PostgreSQL username
define('DB_PASS', 'yourpassword');   // ← your PostgreSQL password
```


### Step 4 – PHP Built-in Dev Server 

```bash
cd library_reservation/
php -S localhost:8000
```

Visit: `http://localhost:8000`

---

## Demo Credentials

| Role    | Email                   | Password    |
|---------|-------------------------|-------------|
| Student | jsmith99@asu.edu        | password123 |
| Staff   | treed_staff@asu.edu     | password123 |

---

## Application Pages

| URL                            | Purpose                                  |
|--------------------------------|------------------------------------------|
| `/index.php`                   | Home page with live stats                |
| `/register.php`                | Register a new user account (CREATE)     |
| `/login.php`                   | Login                                    |
| `/logout.php`                  | Logout                                   |
| `/pages/search.php`            | Search available rooms (READ)            |
| `/pages/book.php`              | Make a reservation (CREATE)              |
| `/pages/my_reservations.php`   | View & cancel own reservations (READ/UPDATE) |
| `/pages/edit_reservation.php`  | Edit an existing reservation (UPDATE)    |
| `/admin/dashboard.php`         | Staff dashboard – all rooms & bookings   |
| `/admin/add_room.php`          | Add a new study room (CREATE)            |
| `/admin/edit_room.php`         | Edit room details/amenities (UPDATE)     |
| `/admin/manage_users.php`      | View, change roles, delete users (READ/UPDATE/DELETE) |

---

## CRUD Coverage

| Operation | Where                                                              |
|-----------|--------------------------------------------------------------------|
| Create    | Register user, Book a room, Add room (staff)                       |
| Read      | Room search results, My reservations, Admin dashboard & user list  |
| Update    | Edit reservation, Edit room, Toggle room status, Change user role  |
| Delete    | Cancel reservation (status UPDATE), Delete user (staff, hard DELETE) |

---

## File Structure

```
library_reservation/
├── index.php                   Home page
├── login.php                   User login
├── logout.php                  Session destroy
├── register.php                New user registration
├── database_setup.sql          Full DB schema + seed data
├── README.md                   This file
├── includes/
│   ├── db.php                  Database connection (pg_connect)
│   ├── auth.php                Session helpers
│   ├── header.php              Shared HTML nav header
│   └── footer.php              Shared HTML footer
├── pages/
│   ├── search.php              Room availability search
│   ├── book.php                Reservation creation
│   ├── my_reservations.php     User's booking list + cancel
│   └── edit_reservation.php    Modify an existing booking
└── admin/
    ├── dashboard.php           Staff: all rooms + all reservations
    ├── add_room.php            Staff: create a room
    ├── edit_room.php           Staff: update room + amenities
    └── manage_users.php        Staff: view/update/delete users
```
