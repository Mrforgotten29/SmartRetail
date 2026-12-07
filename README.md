# SmartRetail – E-Commerce Web Application

SmartRetail is a personal full-stack web development project developed to demonstrate practical skills in PHP, MySQL, JavaScript, HTML5 and CSS3.

The application simulates the core functionality of an online retail store, allowing customers to browse products, manage accounts, add items to a shopping cart and complete checkout workflows.

## Features

- **Customer Management:** Customer registration, login and session management.
- **Product Catalogue:** Browse products and view product information.
- **Product Search:** Search for products within the catalogue.
- **Product Categories:** Organise products into categories.
- **Stock Management:** Maintain product stock information.
- **Shopping Cart:** Add, update and remove products from the cart.
- **Checkout:** Process checkout workflows and customer orders.
- **Order Processing:** Store order information and associated order items.
- **Order Confirmation:** Display confirmation following order processing.
- **Backend Functionality:** PHP-based application logic with MySQL database integration.
- **Security Measures:** Session management, CSRF protection and reusable helper functions.
- **API Endpoints:** JSON-based endpoints for application functionality.

## Technologies Used

| Technology | Purpose |
|---|---|
| PHP | Server-side application development |
| MySQL | Relational database management |
| PDO | Database connectivity and prepared statements |
| HTML5 | Web page structure |
| CSS3 | Styling and responsive layouts |
| JavaScript | Interactive front-end functionality |
| JSON | Structured data exchange and API responses |

## Project Structure

```text
SmartRetail/
│
├── includes/
│   ├── config.example.php
│   ├── helpers.php
│   └── sidebar.php
│
├── public/
│   ├── api/
│   ├── css/
│   ├── js/
│   └── PHP application pages
│
├── sql/
│   └── Database Schema Design (MySQL).sql
│
├── .gitignore
└── README.md
```

## Installation and Setup

Follow these steps to run SmartRetail in a local development environment.

### 1. Install the Required Software

Install a local PHP and MySQL development environment, such as [AMPPS](https://www.ampps.com/).

### 2. Clone the Repository

Clone the repository or download the project files from GitHub.

```bash
git clone https://github.com/Mrforgotten29/SmartRetail.git
```

### 3. Set Up the Database

- Start Apache and MySQL through your local development environment.
- Open phpMyAdmin.
- Create a new MySQL database.
- Import the SQL schema from the `sql/` directory.

### 4. Configure the Database Connection

Navigate to the `includes/` directory.

Create a copy of:

```text
config.example.php
```

Rename the copied file to:

```text
config.php
```

Update the database connection settings with your local database credentials.

**Important:** The actual `config.php` file contains private configuration details and should not be committed to GitHub.

### 5. Configure the Local Web Server

Place the project in your local web server's document directory and ensure the application is configured to serve its `public/` directory.

### 6. Open the Application

Start Apache and MySQL, then access the application through your local development server.

## Database Design

SmartRetail uses a MySQL relational database to store and manage application information.

The database includes the following main tables:

- **Customers:** Stores customer account information.
- **Categories:** Organises products into categories.
- **Products:** Stores product details, pricing and stock information.
- **Orders:** Stores customer order records.
- **Order Items:** Stores the products and quantities associated with individual orders.

The database schema and sample product records are included in the `sql/` directory.

## Security and Development Considerations

The application incorporates several development practices, including:

- PDO-based database connectivity.
- Prepared statements for database queries.
- Session-based customer authentication.
- CSRF protection for applicable form submissions.
- Reusable PHP helper functions.
- Separation of configuration and application logic.

These measures demonstrate practical awareness of common web application security considerations.

## Live Demo

**Live Application:** https://forgottendomain.ct.ws/

**GitHub Repository:** https://github.com/Mrforgotten29/SmartRetail

## Project Purpose

SmartRetail was developed as a personal portfolio project to demonstrate practical full-stack development skills, including backend programming, relational database design, application functionality, session management and front-end development.

The project provided an opportunity to apply programming concepts to a practical e-commerce scenario while developing problem-solving and debugging skills.

**Note:** SmartRetail is an educational demonstration project and is not intended for commercial use or processing real payments. Any payment functionality is for demonstration purposes only.

## Author

**Daiyaan September**

Systems Development Graduate | Aspiring Junior Data Analyst | IT & Software Development

GitHub: [Mrforgotten29](https://github.com/Mrforgotten29)
