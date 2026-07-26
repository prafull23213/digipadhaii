# Digipadhai

Online learning **marketplace** (Byju's-style) built with **HTML, CSS, JavaScript, PHP, and MySQL**.

Teachers publish paid/free courses. Students browse the catalog, preview free lessons, pay to enroll, then learn with materials, quizzes, and progress tracking.

## Marketplace features

- Public catalog with search, category, and free-only filters
- Course detail page: price, preview lessons, reviews, buy/enroll
- Demo checkout (eSewa / Khalti / wallet simulation) — then unlock enrollment
- 20% platform fee; teacher earnings dashboard
- Teacher & student self-registration (admin approves)
- Course pricing, category, level, publish/draft
- Free preview materials before purchase
- Lesson progress bar after enrollment
- Ratings & reviews from enrolled students
- Admin payments overview

## LMS features (still included)

- Roles: Admin, Teacher, Student
- Materials, assignments, announcements, MCQ quizzes, attendance
- Practice question papers by subject
- Protected downloads

## How to run (XAMPP)

1. Copy `digipadhai` into `C:\xampp\htdocs\`
2. Start **Apache** and **MySQL**
3. **New install:** `http://localhost/digipadhai/install.php`
4. **Existing DB:** `http://localhost/digipadhai/upgrade.php` (required for marketplace tables)
5. Open marketplace: `http://localhost/digipadhai/index.php`

## Demo accounts

| Role    | Email              | Password    |
|---------|--------------------|-------------|
| Admin   | admin@lms.test     | admin123    |
| Teacher | teacher@lms.test   | teacher123  |
| Student | student@lms.test   | student123  |

## Demo script

1. Open **Marketplace** (logged out) → browse courses by category  
2. Open **Web Development Basics** → try free preview lesson  
3. Login as **student** → Buy & enroll (demo payment) → Continue learning / mark progress  
4. Leave a **review** on the course page  
5. Login as **teacher** → set prices / publish → check **Earnings**  
6. Login as **admin** → approve new teacher/student → view **Payments**  

## Project structure

```
digipadhai/
  index.php              Public marketplace catalog
  course_detail.php      Course page + reviews + buy CTA
  student/checkout.php   Demo payment → enroll
  teacher/earnings.php   Teacher sales / earnings
  admin/payments.php     Platform payment ledger
  includes/marketplace.php  Price & fee helpers
  ...
```

## Important

- Payments are **demo only** (no live eSewa/Khalti keys). Ready to swap in real gateways later.
- After install/upgrade works, delete `install.php` (and optionally `upgrade.php`) in production.
