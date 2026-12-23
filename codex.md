# COMPLETE PROFESSIONAL LIBRARY MANAGEMENT SYSTEM DEVELOPMENT PROMPT

Act as a Senior Full-Stack Web Developer, UI/UX Designer, and Database Architect.

Your task is to design and develop a complete, professional, modern, and fully functional **Library Management System (LMS)** for a School, College, or University Library.

The system must have a premium dashboard design, responsive interface, secure authentication, and a properly connected database.

## 1. PROJECT TECHNOLOGY

Use the following technologies:

- HTML5 – Website Structure
- CSS3 – Modern Styling and Responsive Design
- JavaScript – Frontend Functionality
- PHP 8+ – Backend Development
- MySQL – Database Management
- Bootstrap 5 or custom CSS – UI Components
- Font Awesome – Icons

Use separate files for HTML/PHP, CSS, JavaScript, and database configuration.

## 2. DESIGN REQUIREMENTS

Create a modern professional admin dashboard.

Design style:
- Modern and premium UI
- Clean and minimal layout
- Professional typography
- White and dark navy color combination
- Soft shadows and rounded cards
- Beautiful icons
- Smooth hover effects and transitions
- Responsive design for desktop, tablet, and mobile
- Professional sidebar navigation
- Top navigation bar with profile and notifications

The interface must look like professional commercial management software.

## 3. AUTHENTICATION SYSTEM

Create a complete authentication system:

- Admin Login
- Staff Login
- Secure Logout
- Password Hashing
- Session Management
- Role-Based Access Control
- Change Password
- Forgot Password (if email configuration is available)

Do not allow unauthorized users to access dashboard pages.

## 4. ADMIN DASHBOARD

Create an interactive dashboard displaying:

- Total Books
- Available Books
- Issued Books
- Total Members
- Overdue Books
- Total Categories
- Total Fines
- Recent Activities

Add:
- Monthly book issue statistics
- Book return statistics
- Charts and graphs
- Recent issued books table
- Recent registered members
- Overdue book alerts

All dashboard statistics must come from the actual database.

## 5. BOOK MANAGEMENT

Create a complete book management module.

Features:
- Add New Book
- Edit Book
- Delete Book
- View Book Details
- Search Books
- Filter by Category
- Filter by Author
- Upload Book Cover Image
- ISBN Number
- Book Title
- Author Name
- Publisher
- Publication Year
- Category
- Quantity
- Available Copies
- Shelf or Rack Number
- Book Description

Add pagination and form validation.

## 6. CATEGORY MANAGEMENT

Features:
- Add Category
- Edit Category
- Delete Category
- View Categories
- Search Categories
- Display Number of Books in Each Category

Prevent deletion of categories that are still assigned to books unless those books are reassigned.

## 7. MEMBER MANAGEMENT

Create a member management system.

Member information:
- Member ID
- Full Name
- Email Address
- Phone Number
- Address
- Gender (optional)
- Registration Date
- Member Type
- Profile Picture (optional)
- Account Status

Features:
- Add Member
- Edit Member
- Delete or Deactivate Member
- View Member Profile
- Search Members
- View Borrowing History

## 8. BOOK ISSUE MANAGEMENT

Create a complete book borrowing system.

Features:
- Select Member
- Select Book
- Issue Date
- Due Date
- Issue Book
- View Issued Books
- Search Issued Records
- Issue History

Rules:
- A book cannot be issued if no copies are available.
- Issuing a book must decrease available copies by one.
- Every issue must be linked to an existing member.
- Prevent invalid or duplicate active issue records where applicable.
- Use database transactions to prevent inconsistent stock updates.

## 9. BOOK RETURN MANAGEMENT

Features:
- Return Book
- Return Date
- Calculate Late Days
- Update Available Copies
- Display Return History
- Search Returned Books

When a book is returned, automatically update its availability.

## 10. FINE MANAGEMENT

Create an automatic fine calculation system.

Example:
- Fine per late day: configurable amount.
- Calculate total late days.
- Calculate total fine.
- Display unpaid fines.
- Mark fines as Paid or Unpaid.
- View fine payment history.

Do not calculate fines for books returned on or before their due date.

## 11. SEARCH AND FILTER SYSTEM

Create a global search system.

Users should be able to search:
- Book Title
- ISBN
- Author
- Member Name
- Member ID
- Category

Add sorting, filtering, and pagination.

## 12. REPORTS AND ANALYTICS

Create a professional reporting module.

Reports:
- Total Books Report
- Available Books Report
- Issued Books Report
- Returned Books Report
- Overdue Books Report
- Members Report
- Fine Collection Report
- Monthly Activity Report

Allow users to:
- Filter reports by date
- Print reports
- Export reports to PDF
- Export reports to CSV

## 13. USER MANAGEMENT

Create role-based user management.

Roles:
- Super Admin
- Librarian
- Staff

Permissions:
- Super Admin: Full system access.
- Librarian: Manage books, members, issues, returns, and reports.
- Staff: Access only authorized operations.

## 14. NOTIFICATION SYSTEM

Create notifications for:
- Overdue Books
- Upcoming Due Dates
- New Members
- Low Book Stock
- Unpaid Fines

Display notifications in the dashboard.

## 15. DATABASE DESIGN

Create a normalized MySQL database named:

library_management_system

Required tables:

1. users
2. members
3. books
4. categories
5. book_issues
6. book_returns
7. fines
8. notifications
9. activity_logs
10. settings

Create proper:
- Primary Keys
- Foreign Keys
- Unique Constraints
- Indexes
- Relationships
- Timestamps

Use appropriate data types and database constraints.

Provide a complete SQL file named database.sql that creates the database and all tables.

Include sample data for testing and a secure initial administrator account setup.

## 16. SECURITY REQUIREMENTS

Implement:
- Password hashing using PHP password_hash()
- Password verification using password_verify()
- Prepared SQL statements using PDO or MySQLi
- CSRF protection
- Input validation
- Output escaping
- Secure session handling
- Role-based authorization
- File upload validation
- Protection against SQL injection and XSS
- Safe error handling

Never store plain-text passwords.

## 17. USER INTERFACE PAGES

Create the following pages:

1. Login Page
2. Dashboard
3. Books List
4. Add Book
5. Edit Book
6. Book Details
7. Categories
8. Members List
9. Add Member
10. Member Details
11. Issue Book
12. Issued Books
13. Return Book
14. Returned Books
15. Fine Management
16. Reports
17. User Management
18. Notifications
19. Settings
20. Profile Page

Every page must have a consistent design and working navigation.

## 18. PROJECT FOLDER STRUCTURE

Organize the project professionally:

library-management-system/
│
├── config/
│   └── database.php
│
├── includes/
│   ├── header.php
│   ├── sidebar.php
│   ├── navbar.php
│   └── footer.php
│
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── script.js
│   ├── images/
│   └── uploads/
│
├── auth/
│   ├── login.php
│   ├── logout.php
│   └── change-password.php
│
├── books/
├── categories/
├── members/
├── issues/
├── returns/
├── fines/
├── reports/
├── users/
├── notifications/
├── settings/
│
├── index.php
├── dashboard.php
├── profile.php
├── database.sql
└── README.md

You may improve the structure if needed, but keep it organized and maintainable.

## 19. FUNCTIONAL REQUIREMENTS

IMPORTANT:

- Every button must work.
- Every form must submit correctly.
- Every page must connect to the database where required.
- Add, Edit, Delete, View, Search, and Filter must work.
- Dashboard statistics must update dynamically.
- Book quantities must update automatically.
- Book issue and return operations must work correctly.
- Authentication must be functional.
- Do not use fake dashboard statistics.
- Do not use static sample data as a replacement for database functionality.
- Show success and error messages.
- Add confirmation before deleting records.

## 20. TESTING REQUIREMENTS

Test all major operations:

1. Admin Login and Logout.
2. Add, Edit, and Delete Books.
3. Add and Manage Members.
4. Issue Books.
5. Return Books.
6. Calculate Fines.
7. Search and Filter.
8. Generate Reports.
9. User Permissions.
10. Database Relationships.

Fix all errors before completing the project.

## 21. FINAL DELIVERY

Deliver the complete working project with:

- All source code files.
- Complete MySQL database.sql file.
- Professional responsive UI.
- Working backend.
- Secure authentication.
- All functional modules.
- README.md installation guide.
- Default administrator setup instructions.
- XAMPP installation instructions.
- Testing instructions.
- Deployment instructions.

The project must be ready to run locally using XAMPP and MySQL.

## 22. DEVELOPMENT INSTRUCTIONS

Follow these instructions carefully:

1. First analyze the complete project requirements.
2. Design the database schema.
3. Create the complete project folder structure.
4. Develop the frontend interface.
5. Develop the backend functionality.
6. Connect all modules to MySQL.
7. Test all functionalities.
8. Fix errors and security issues.
9. Prepare the final project files.

Do not stop after creating the dashboard design.

Do not provide incomplete code or placeholder functions.

Build the actual working Library Management System.

If a requirement is too large, implement it in organized phases while preserving the same architecture and database design.

**FINAL GOAL:** Deliver a complete, secure, professional, responsive, database-driven Library Management System suitable for real-world use in a school, college, or university.