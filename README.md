# AuthFlow — PHP Login & Registration System

A clean, professional user authentication system built with PHP, MySQL, and vanilla CSS/JS.

## Features
- User Registration with validation
- Secure Login with session management
- Password hashing with bcrypt (`password_hash`)
- Password strength indicator
- Show/hide password toggle
- Protected dashboard (redirects if not logged in)
- Logout with full session destroy
- Responsive dark UI

## Tech Stack
- PHP 7.4+
- MySQL
- HTML5 / CSS3 / Vanilla JS
- No frameworks, no dependencies

## File Structure
```
auth-system/
├── config.php       # DB connection
├── index.php        # Login + Register page
├── dashboard.php    # Welcome page (protected)
├── logout.php       # Session destroy + redirect
└── database.sql     # DB setup script
```

## Setup

1. Start XAMPP (Apache + MySQL)
2. Open phpMyAdmin → run `database.sql`
3. Edit `config.php` with your DB credentials
4. Place the folder in `htdocs/auth-system`
5. Visit `http://localhost/auth-system`

## Screenshots
_(Add screenshots here)_

## Author
Vignesh V — BCA Final Year Project
