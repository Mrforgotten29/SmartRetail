# SmartRetail – E-Commerce Web Application

SmartRetail is a personal full-stack web development project built to demonstrate my skills in PHP, MySQL, JavaScript, HTML and CSS.

The application explores the functionality of an online retail store, including customer accounts, product browsing, shopping cart management and checkout workflows.

## Features

- Customer registration and login
- Product catalogue and product search
- Product categories and stock management
- Shopping cart functionality
- Checkout and order processing
- Order confirmation
- PHP backend with MySQL database integration
- Reusable PHP helper functions
- Session management and CSRF protection

## Technologies Used

- PHP
- MySQL
- HTML5
- CSS3
- JavaScript
- PDO
- JSON / API endpoints

## Project Structure

```text
SmartRetail/
├── includes/
│   ├── config.example.php
│   ├── helpers.php
│   └── sidebar.php
├── public/
│   ├── api/
│   ├── css/
│   ├── js/
│   └── PHP application pages
├── sql/
│   └── Database Schema Design (MySQL).sql
├── .gitignore
└── README.md
```

## Installation and Setup

1. Install a local PHP and MySQL environment such as AMPPS.
2. Clone or download this repository.
3. Create a MySQL database using the supplied SQL schema.
4. Copy `includes/config.example.php` to `includes/config.php`.
5. Update the database connection settings in your local configuration file.
6. Place the project in your local web server directory.
7. Open the application through your local server.

## Database

The MySQL database includes the following tables:

- Customers
- Categories
- Products
- Orders
- Order Items

The database schema and sample product records are included in the `sql` directory.

## Project Purpose

This project was developed as part of my personal IT development portfolio to demonstrate practical programming, database design, backend development and problem-solving skills.

**Note:** This is an educational demonstration project and is not intended for commercial use or real payment processing.

## Author

Developed as a personal portfolio project.
