# FairSplit

FairSplit is a PHP and MySQL web application for managing shared trip expenses. It helps small groups create trips, invite participants, record expenses, support equal or custom splits, and calculate who should pay whom to settle balances quickly.

## Why This Project Stands Out

- Solves a real collaboration problem with a complete end-to-end user flow
- Includes authentication, trip management, expense tracking, and settlement logic
- Uses relational database design to model users, trips, participants, transactions, and split records
- Supports practical features like invite links and password reset by email
- Shows full-stack thinking across frontend, backend, and database layers

## Features

- User registration and login
- Forgot-password flow with OTP email delivery
- Create trips with unique shareable trip codes
- Join trips using an invite code
- Invite existing users to a trip by email
- Add expenses to a trip
- Split expenses equally or with custom participant amounts
- Generate settlement results showing who pays whom
- View participant-level expense reports

## Tech Stack

- PHP
- MySQL
- HTML
- CSS
- JavaScript
- PHPMailer
- XAMPP for local development

## Project Structure

```text
auth/                 Authentication and password reset pages
assets/               CSS, images, and JavaScript
config/               Database connection and login checks
pages/                Core trip, dashboard, and settlement pages
python_api/           Python helper script
sql/                  Database schema
starting html pages/  Landing and informational pages
```

## Database Design

The app uses a normalized schema with these main tables:

- `users`: stores account information
- `trips`: stores trip metadata and ownership
- `trip_participants`: maps users to trips
- `transactions`: stores expense entries
- `transaction_splits`: stores per-user split allocations

This structure makes it easy to support both equal and custom sharing logic while keeping settlement calculations traceable.

## Local Setup

### 1. Clone the repository

```bash
git clone <your-repo-url>
cd web-project1
```

### 2. Move the project into your XAMPP `htdocs` folder

Example path on Windows:

```text
C:\xampp\htdocs\web-project1
```

### 3. Create the database

Import `sql/database.sql` into MySQL using phpMyAdmin or the MySQL CLI.

### 4. Configure environment variables

Copy `.env.example` and set these values in your local environment or Apache configuration:

```env
DB_HOST=localhost
DB_USER=root
DB_PASSWORD=
DB_NAME=trip_calculator
SMTP_USERNAME=your-email@example.com
SMTP_PASSWORD=your-app-password
SMTP_FROM_EMAIL=your-email@example.com
SMTP_FROM_NAME=FairSplit
```

Note: the application reads values with `getenv(...)`, so variables should be available to PHP at runtime.

### 5. Start Apache and MySQL in XAMPP

Then open:

```text
http://localhost/web-project1/
```

## Core Workflow

1. Register or log in.
2. Create a trip and get a unique trip code.
3. Invite friends or let them join with the code.
4. Add expenses with equal or custom splits.
5. Open the result page to see optimized settlements.

## What I'd Improve Next

- Move all secrets and app settings to a dedicated environment loader
- Add validation and authorization checks around trip access
- Add automated tests for settlement calculations
- Improve UI consistency and responsiveness across pages
- Add transaction edit and delete flows

## Recruiter Notes

This project demonstrates:

- Full-stack application development using PHP and MySQL
- Practical authentication and session handling
- Real-world data modeling for collaborative workflows
- Business logic implementation for fair expense settlement
- Product thinking around usability, invitation flows, and password recovery

## License

This project is licensed under the MIT License. See `LICENSE`.
