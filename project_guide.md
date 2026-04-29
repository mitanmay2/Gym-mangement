# GymForge — Full-Stack Gym Management System

## 📁 Project Files (13 total)

### Backend (PHP + MySQL)
| File | Purpose |
|---|---|
| `config.php` | PDO database connection, helper functions |
| `setup_database.php` | Creates database & all 5 tables (run once) |
| `login.php` | Admin auth with PHP sessions |
| `add_member.php` | Add member with auto-expiry & auto-payment |
| `get_members.php` | Fetch members + dashboard stats |
| `delete_member.php` | Delete with cascade |
| `attendance.php` | Mark daily + bulk + history + percentage |
| `payment.php` | Record & fetch payments |
| `workout.php` | Assign & view weekly schedules |
| `export.php` | CSV export (members/payments/attendance) |

### Frontend
| File | Purpose |
|---|---|
| `index.html` | Login screen + 5-tab app (Dashboard, Members, Attendance, Payments, Workouts) |
| `style.css` | Dark gym theme + light mode, glassmorphism, responsive |
| `script.js` | All frontend logic, API calls, Chart.js, auth flow |

---

## 🚀 Setup Instructions

### 1. Start XAMPP/WAMP
- Start **Apache** and **MySQL** services

### 2. Place Project
Copy the `project` folder to your web server root:
- **XAMPP**: `C:\xampp\htdocs\project\`
- **WAMP**: `C:\wamp64\www\project\`

### 3. Auto-Setup Database
Open the app in your browser — it automatically calls `setup_database.php` on first load.

Or manually visit: `http://localhost/project/setup_database.php`

This creates:
- Database: `gym_management`
- Tables: `members`, `attendance`, `workouts`, `payments`, `admins`
- Default admin account

### 4. Login
Visit: **http://localhost/project/**

> [!IMPORTANT]
> Default credentials: **admin** / **admin123**

---

## 🗄️ Database Schema

```
gym_management
├── members (id, name, age, phone, plan, join_date, expiry_date, created_at)
├── attendance (id, member_id FK, date, status, created_at)
├── workouts (id, member_id FK, day, workout_plan, created_at)
├── payments (id, member_id FK, amount, payment_date, note, created_at)
└── admins (id, username, password, created_at)
```

---

## ✅ Features Checklist

| Feature | Status |
|---|---|
| Admin login (PHP sessions) | ✅ |
| Member CRUD with validation | ✅ |
| Auto-calculate expiry (Monthly/Quarterly/Yearly) | ✅ |
| Highlight expired members | ✅ |
| Search & filter members | ✅ |
| Mark daily attendance (bulk) | ✅ |
| Attendance history & percentage | ✅ |
| Record payments | ✅ |
| Payment history | ✅ |
| Workout planner (weekly schedule) | ✅ |
| Dashboard (stats + charts) | ✅ |
| Chart.js (doughnut + bar) | ✅ |
| Smart insights | ✅ |
| Expiry alert notifications | ✅ |
| Export CSV (members/payments/attendance) | ✅ |
| Dark/Light mode toggle | ✅ |
| Responsive design | ✅ |
| Prepared statements (SQL injection safe) | ✅ |
| localStorage theme persistence | ✅ |

---

## 🔒 Security

- All DB queries use **PDO prepared statements**
- Passwords hashed with `password_hash()` / `password_verify()`
- PHP sessions for authentication
- Input validation on both frontend and backend
