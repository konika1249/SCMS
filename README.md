# Student Course Management System (SCMS)

## Project Information:

**Project Title:** Student Course Management System (SCMS)

**Course Project:** Software Development

**Project Type:** Web-Based Application

**Developed By:** Group Project

## Team Members:

| SL | Name              | GitHub Username   | Student ID |

| 1 | Sahida Akter Konika | [@konika1249]    | 41240202385 |
| 2 | Aishy126           | [@Aishy126]        | 41240202384 |

**GitHub Repository:** https://github.com/konika1249/SCMS

A web application built with **PHP** and **MySQL** for managing departments, sections, courses, teachers, students and course enrollments.

Students request to enroll in (or drop) courses, and the **admin approves or rejects every request**. Teachers give grades to their approved students. Each role has its own dashboard.

## Features:

### Admin

- Dashboard with live statistics, an enrollment status chart and a students-by-department chart
- Manage departments, sections, students, teachers, courses and section courses (add, edit, delete)
- Approve or reject enrollment requests
- Approve or reject course drop requests
- Search and pagination on the students list

### Teacher

- View assigned courses and sections
- See approved students of each course and give grades
- See which students have requested to drop a course

### Student

- View profile, department and section
- Request enrollment in courses offered to their own section
- Request to drop an approved course (not possible once a grade is given)
- View enrollment status and grades, and see the GPA

### General

- Role-based login (admin, teacher, student) and registration
- Passwords stored as hashes (`password_hash` / `password_verify`)
- All database queries use PDO prepared statements

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP (PDO) |
| Database | MySQL / MariaDB |
| Frontend | HTML, CSS, Bootstrap 5, Bootstrap Icons |
| Local server | XAMPP (Apache + MySQL) |

## Enrollment workflow

Every row in `enrollments` has a `status`:

| Status | Meaning |
|---|---|
| `pending` | Student requested to enroll, waiting for admin |
| `approved` | Admin approved. The student appears in the teacher's list and can be graded |
| `rejected` | Admin rejected. The student may request again |
| `drop_requested` | Student asked to drop an approved course, waiting for admin |
| `dropped` | Admin approved the drop. The student may request again |

```text
pending --approve--> approved --student drops--> drop_requested --approve drop--> dropped
   |                    ^                              |
   +--reject--> rejected |                              +--reject drop-----------+
                         +--------------------------------------------------------+
```

A student can only drop an approved course that has **no grade yet**, so a bad grade cannot be removed by dropping.

## Database design

Main tables:

| Table | Purpose |
|---|---|
| `users` | Login information: username, email, password hash, role, name |
| `departments` | Departments |
| `sections` | Sections of a department (for example CSE-A, 2026) |
| `students` | Student profile, linked to one `users` row and one section |
| `teachers` | Teacher profile, linked to one `users` row and one department |
| `courses` | Courses and their credits |
| `section_courses` | Which course is offered to which section, taught by which teacher |
| `enrollments` | A student's enrollment in a section course, with status and grade |

Relationships:

- `users` 1 : 1 `students`, and `users` 1 : 1 `teachers`
- `departments` 1 : N `sections`, and `departments` 1 : N `teachers`
- `sections` 1 : N `students`, and `sections` 1 : N `section_courses`
- `courses` 1 : N `section_courses`, and `teachers` 1 : N `section_courses`
- `students` 1 : N `enrollments`, and `section_courses` 1 : N `enrollments`
- `sections` and `courses` are many-to-many through `section_courses`
- `students` and `section_courses` are many-to-many through `enrollments`

Constraints and rules:

- Primary keys, foreign keys with `ON DELETE` rules (`CASCADE` or `RESTRICT`), and `UNIQUE` keys
- `CHECK` constraints on `role`, `credits` (1 to 6), `enrollment_year`, `grade` and `status`
- A trigger, `trg_enrollment_same_section`, blocks an insert when a student enrolls in a course of a different section

The full schema, trigger and data are in `database/scms.sql`.

## Project structure

```text
scms/
|-- config/
|   |-- db.example.php        Database connection template
|-- database/
|   |-- scms.sql              Schema, trigger and sample data
|-- includes/                 Shared header, footer and authentication helpers
|-- images/                   Login page background images
|-- departments/              Admin: manage departments
|-- sections/                  Admin: manage sections
|-- students/                  Admin: manage students
|-- teachers/                  Admin: manage teachers
|-- courses/                   Admin: manage courses
|-- section_courses/           Admin: assign courses and teachers to sections
|-- enrollments/               Admin: manage enrollments
|-- login.php  logout.php  register.php
|-- dashboard.php              Admin dashboard (redirects students and teachers)
|-- approve_enrollments.php    Approve or reject enrollment and drop requests
|-- student_dashboard.php      Student dashboard
|-- teacher_dashboard.php      Teacher dashboard
```

## Getting started

### Requirements

- [XAMPP](https://www.apachefriends.org/) (Apache and MySQL)
- A web browser

### Installation

1. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Clone or download this repository into `C:\xampp\htdocs\scms`.
3. Open `http://localhost/phpmyadmin`, create a database named `scms`, then open the **Import** tab and import `database/scms.sql`.
4. Copy `config/db.example.php` to `config/db.php` and set your database name, user and password (the XAMPP default is user `root` with an empty password).
5. Open `http://localhost/scms/login.php` in your browser.

## Demo accounts

These accounts come from the sample data and are for **local testing only**.

| Role | Username | Password |
|---|---|---|
| Admin | *(add your admin username here)* | *(add password here)* |
| Teacher | `teacher01` | `123456` |
| Student | `student001` | `123456` |

## Screenshots

Add screenshots to a `docs/screenshots/` folder and link them here, for example:

```text
![Login page](docs/screenshots/login.png)
![Admin dashboard](docs/screenshots/admin-dashboard.png)
![Student dashboard](docs/screenshots/student-dashboard.png)
![Teacher dashboard](docs/screenshots/teacher-dashboard.png)
![ER diagram](docs/er-diagram.png)
```

## Team

This project was developed collaboratively by two team members. Responsibilities were divided into two major parts, and both members contributed to the development of the complete SCMS application.

### Team Member 1 – Sahida Akter Konika

**GitHub:** [@konika1249](https://github.com/konika1249)

**Main Contributions:

Developed the Student, Teacher and Enrollment Management modules.

**Folders contributed:**

- `students/`
- `teachers/`
- `enrollments/`
- `includes/`
- `images/`

**Individual files contributed:**

- `index.php`
- `login.php`
- `logout.php`
- `register.php`
- `student_dashboard.php`

**Main responsibilities:**

- Developed the Student Management Module.
- Developed the Teacher Management Module.
- Developed the Enrollment Management Module.
- Implemented student dashboard functionality.
- Worked on shared includes and authentication-related files.
- Added project images and supporting resources.

### Team Member 2 – Aishy126

**GitHub:** [@Aishy126](https://github.com/Aishy126)

**Main Contributions:

Developed the Admin Dashboard, Course Management and Academic Management modules.

**Folders contributed:**

- `config/`
- `courses/`
- `departments/`
- `sections/`
- `section_courses/`

**Individual files contributed:**

- `dashboard.php`
- `teacher_dashboard.php`
- `approve_enrollments.php`
- `scms.sql`

**Main responsibilities:**

- Developed the Admin Dashboard.
- Developed the Course Management Module.
- Developed the Department Management Module.
- Developed the Section Management Module.
- Developed the Section-Course Assignment Module.
- Implemented enrollment approval and rejection functionality.
- Worked on the Teacher Dashboard.
- Prepared the database configuration example.
- Prepared the database schema, trigger and SQL script.

### Team Collaboration

Both members worked together to develop the complete Student Course Management System.

GitHub was used for source code management, collaboration, version control, branches and pull requests.

The contributions are based on the repository's commit history and merged pull request.

**GitHub Repository:** https://github.com/konika1249/SCMS

## Future improvements

- Pagination and search on all admin lists
- CSRF tokens and POST-based delete actions
- Password change and password reset pages
- An `UPDATE` trigger so a section course cannot be changed to another section after enrollment
- Attendance, semesters and class routine
