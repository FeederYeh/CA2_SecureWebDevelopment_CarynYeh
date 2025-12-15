# MOVIE BOOKING SYSTEM
# Secure Web Development Project

## Project Title and Overview
Project Title: Secure Movie Booking Web Application
Module: Secure Web Development
Technology Stack: PHP, MySQL (XAMPP), HTML, CSS, JavaScript, AJAX

This project is a web-based movie booking system developed as part of a Secure Web Development assignment. The application allows users to register, log in, view movies, select seats, and make bookings, while administrators can manage movies, approve admin requests, block seats, and view booking statistics.
The project was initially implemented in an intentionally vulnerable state, lacking fundamental security controls such as input validation, password hashing, role-based access control, and CSRF protection. The primary objective of this project was to identify these vulnerabilities and progressively apply secure design and implementation practices, resulting in a significantly hardened web application suitable for secure deployment.

---

## Features and Security Objectives
Core Functional Features
- User registration  login
- Seat-based booking system
- Admin dashboard for managing movies
- Admin approval workflow
- Seat blocking for maintenance
- Booking overview per movie

Security Objectives
- Prevent SQL Injection
- Secure authentication and authorization
- Enforce role-based access control
- Protect against CSRF attacks
- Ensure secure session handling
- Validate all user inputs
- Prevent seat tampering and unauthorized access
- Hide sensitive system errors

---

## Project Structure

/CA2_SecureWebDev
│
├── index.php              # Login & registration page
├── login_register.php     # Authentication and registration logic
├── userpage.php           # User booking interface
├── adminpage.php          # Admin dashboard
├── admin_ajax.php         # Secure AJAX handler for admin actions
├── booking.php            # Seat booking logic
├── logout.php             # Session termination
├── config.php             # Database configuration
├── style.css              # Application styling
└── README.txt             # Project documentation

Each file is logically separated to improve maintainability, readability, and security enforcement.

---

## Setup and Installation Instructions
1. Install XAMPP
2. Start Apache and MySQL
3. Create a MySQL database (e.g. user_db)
4. Import the provided SQL schema into phpMyAdmin
5. Update database credentials in config.php
6. Place the project folder in: C:\xampp\htdocs\
7. Access the application via: http://localhost/CA2_SecureWebDev

---

## Usage Guidelines
User
1. Register as a user
2. Log in with valid credentials
3. View available movies
4. Select seats and book tickets
5. View booking confirmation

Admin
1. Register as admin (pending approval)
2. Log in after approval
3. Add, edit, or delete movies
4. Block seats for maintenance
5. View booking counts per movie
6. Approve or reject admin requests

---

## Security Improvements Implemented
The following security controls were implemented to address the original vulnerabilities:
- Password Hashing: password_hash() and password_verify()
- SQL Injection Prevention: Prepared statements for all database queries
- Role-Based Access Control (RBAC): Admin-only access enforcement
- CSRF Protection: Token-based validation for sensitive POST actions
- Secure Session Management: Session regeneration and validation
- Input Validation & Sanitization: Server-side validation for all inputs
- Error Handling: Generic user-facing errors, no sensitive information exposed
- Admin Approval System: Prevents unauthorized privilege escalation
- Seat Booking Validation: Prevents seat manipulation and double booking
- Secure AJAX Handling: Role checks, validation, and CSRF protection

---

## Testing Process
Functional Testing
- Verified correct login/logout behavior
- Verified admin access restrictions
- Verified seat booking logic and blocking
- Verified admin approval workflow

Static Application Security Testing (SAST)
- Manual code review for:
- SQL Injection vectors
- Missing input validation
- Improper session handling
- Access control bypass attempts

Security Features Tested
1. Authentication Security
- Tested weak passwords
- Tested incorrect login attempts
2. Authorization Controls
- Attempted direct access to admin pages
3. CSRF Protection
- Tested POST requests without CSRF tokens

Findings
- All implemented security controls functioned as intended
- No SQL injection or unauthorized access was possible
- Minor non-security usability improvements identified

---

## Notes on Version Control
- Regular Git commits were made throughout development
- Commits reflect incremental security improvements
- README maintained to document security evolution

---

## Contributions and References

Author
Caryn Yeh Kailin

Contributions
This project was fully implemented and secured by the student.
All security features were designed, coded, and tested as part of the assignment.

References
- OWASP Top 10: https://owasp.org/www-project-top-ten/
- OWASP SAMM: https://owasp.org/www-project-samm/
- PHP Password Hashing: https://www.php.net/manual/en/function.password-hash.php
- PHP Prepared Statements: https://www.php.net/manual/en/mysqli.quickstart.prepared-statements.php

---

## License
This project is intended for academic and educational purposes only.
