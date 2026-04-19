# 📚 LibraFine — Library Fine Calculator

A full-stack Library Fine Calculator with **date-based logic** and **daily automation**.

---

## Project Structure

```
library-fine-calculator/
├── index.html              ← Main HTML page
├── css/
│   └── style.css           ← Styles (dark scholarly theme)
├── js/
│   └── script.js           ← Frontend JS (fetch API, fine preview)
├── php/
│   ├── db.php              ← DB connection + fine calculation logic
│   ├── issue.php           ← Issue a book (POST)
│   ├── return.php          ← Return a book + calculate fine (POST)
│   ├── records.php         ← Fetch all records + dashboard stats (GET)
│   ├── lookup.php          ← Get books/members/issues for dropdowns (GET)
│   └── automation.php      ← Auto-update overdue status & recalc fines
└── sql/
    └── schema.sql          ← Database schema + sample data
```

---

## ⚙ Setup Instructions

### 1. Requirements
- PHP 7.4+ with MySQLi
- MySQL 5.7+ or MariaDB
- XAMPP / WAMP / LAMP

### 2. Database Setup
```sql
-- Open phpMyAdmin or MySQL CLI and run:
SOURCE /path/to/library-fine-calculator/sql/schema.sql;
```

### 3. Configure DB Credentials
Edit `php/db.php` and update:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');     // your username
define('DB_PASS', '');         // your password
```

### 4. Run the Project
Place the project folder in:
- XAMPP: `C:/xampp/htdocs/library-fine-calculator/`
- WAMP: `C:/wamp64/www/library-fine-calculator/`

Then open: `http://localhost/library-fine-calculator/`

---

## 📐 Fine Calculation Logic

| Period Overdue | Rate      |
|----------------|-----------|
| 1 – 7 days     | ₹2 / day  |
| 8 – 14 days    | ₹5 / day  |
| 15+ days       | ₹10 / day |

**Example**: 20 days overdue
- 7 days × ₹2 = ₹14
- 7 days × ₹5 = ₹35
- 6 days × ₹10 = ₹60
- **Total = ₹109**

---

## 🤖 Automation

### Via Browser
Go to the **Automation** tab and click **Run Now**.

### Via CRON Job (Daily at Midnight)
```bash
0 0 * * * php /var/www/html/library-fine-calculator/php/automation.php >> /var/log/library_cron.log 2>&1
```

The automation script:
1. Marks overdue books (due_date < today)
2. Recalculates `days_overdue` from today's date
3. Recomputes fine amounts using the tiered rate system
4. Logs output to `automation_log.txt`

---

## 🗂 Features

| Feature | Description |
|---|---|
| **Dashboard** | Stats overview + overdue books at a glance |
| **Issue Book** | Assign book to member with auto due date (+14 days) |
| **Return Book** | Live fine preview before processing |
| **Records** | Full table with filter + search |
| **Automation** | One-click or CRON-scheduled fine recalculation |

---

## 👩‍💻 Tech Stack

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3 (custom variables), Vanilla JS (Fetch API) |
| Backend | PHP 8 (PDO-ready, using MySQLi) |
| Database | MySQL |
| Fonts | Playfair Display, DM Mono, Lato (Google Fonts) |
