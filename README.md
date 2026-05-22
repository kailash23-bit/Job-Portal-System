# JobPulse — Modern Job Portal System

JobPulse is a premium, responsive Job Portal application built with PHP, MySQL, HTML5, CSS3, and JavaScript. It features an elegant dark mode user interface, role-based dashboards, comprehensive search/filtering, and automatic database setup.

## Features

- **Three Distinct User Roles**:
  - **Job Seeker**: Build profile, upload resumes (PDF), search for jobs, filter by job type/location, track application statuses.
  - **Employer**: Post jobs, edit/close/reopen job listings, view applicants, download resumes, review cover letters, accept or reject candidates.
  - **Admin**: Monitor platform statistics, view recent activity, manage users (delete), manage job postings (delete/close).
- **Premium UI Design**: Glassmorphism cards, purple-to-indigo vibrant gradients, custom form elements, interactive stat counters, responsive mobile navigation, and modern typography.
- **Robust Security**:
  - Secure parameterized queries (prepared statements) to prevent SQL injection.
  - XSS protection via HTML sanitization.
  - CSRF protection capabilities.
  - Password hashing via bcrypt (`password_hash`).
  - Strict file-upload validation (PDF only, max 2MB) with safe renaming.

## Directory Structure

```text
job-portal/
├── index.php              — Landing page (hero search, featured jobs, stats)
├── login.php              — Login page & authentication
├── register.php           — Registration page (role selector)
├── dashboard.php          — Dynamic role-based dashboard router
├── logout.php             — Session destruction
├── css/
│   └── style.css          — Custom styles (dark theme, variables, responsiveness)
├── js/
│   └── script.js          — Frontend validation, counters, responsive nav toggle
├── includes/
│   ├── db.php             — Database connection & automatic table creation
│   ├── functions.php      — Core helper functions (auth checks, sanitize, flash messages)
│   ├── header.php         — Reusable header navigation
│   └── footer.php         — Reusable footer
├── user/
│   ├── profile.php        — Profile management and resume upload
│   ├── jobs.php           — Searchable/filterable job board & detailed job view
│   └── apply.php          — Application submission with cover letter
├── employer/
│   ├── post-job.php       — Job listing management (add, edit, list)
│   └── applicants.php     — Candidate evaluation table & status updates
├── admin/
│   └── dashboard.php      — Site-wide metrics and user/job management
└── uploads/
    └── resumes/           — Directory for stored resumes
```

## How to Set Up and Run

1. **Prerequisites**: Ensure you have a local server environment running PHP (v8.0+) and MySQL (e.g., XAMPP, WAMP, or Local by Flywheel).
2. **Move Code**: Place the project folder into your server's root directory (e.g., `C:\xampp\htdocs\job-portal\`).
3. **Database Auto-Setup**: Ensure your MySQL server is running (default settings: `host: localhost`, `user: root`, `password: `).
4. **Open Browser**: Navigate to:
   - `http://localhost/job-portal/` (or your configured local URL)
   - On the very first load, `includes/db.php` will automatically create the database `job_portal` and all 4 tables.
5. **Seeded Admin Account**:
   - **Email**: `admin@jobportal.com`
   - **Password**: `admin123`
