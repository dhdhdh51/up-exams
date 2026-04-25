# UP Exams – Mock Test Platform

**Version:** 1.0.0  
**Stack:** PHP 8.1+ · MySQL/MariaDB · Bootstrap 5.3 · Vanilla JS

---

## Quick Start

### 1. Upload Files
Upload all files to your cPanel `public_html` directory (or a subdirectory like `/public_html/up-exams/`).

### 2. Create MySQL Database
In cPanel → MySQL Databases → create a database and user, grant all privileges.

### 3. Run the Installer
Navigate to `https://yourdomain.com/install.php` and follow the 3-step wizard.

### 4. Delete the Installer
```bash
rm install.php
```

### 5. Set Correct Permissions
```bash
chmod 755 uploads/
chmod 755 uploads/csv/
chmod 755 uploads/avatars/
chmod 644 config.php
```

---

## Manual Installation (without installer)

### 1. Edit config.php
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_db_name');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_pass');
define('APP_URL', 'https://yourdomain.com');
```

### 2. Import Database
```bash
mysql -u your_db_user -p your_db_name < schema.sql
```

### 3. Set Admin Password
Update the admin password hash in the `users` table:
```sql
UPDATE users SET password='NEW_BCRYPT_HASH' WHERE role='admin' LIMIT 1;
```
Generate hash with PHP:
```php
echo password_hash('YourPassword', PASSWORD_BCRYPT, ['cost' => 12]);
```

Default admin: `admin@upexams.in` / `Admin@1234`  
**Change this immediately after first login.**

---

## Google OAuth Setup

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project → Enable **Google Identity** API
3. Go to **Credentials** → Create **OAuth 2.0 Client ID** → Web Application
4. Set Authorized redirect URI:
   ```
   https://yourdomain.com/api/auth.php?action=google_callback
   ```
5. Copy the **Client ID** and update `config.php`:
   ```php
   define('GOOGLE_CLIENT_ID', 'your_client_id.apps.googleusercontent.com');
   ```
6. Also update in **Admin Panel → Settings → Google OAuth**

---

## SMTP Configuration (Gmail)

1. Enable 2-Factor Authentication on your Gmail account
2. Go to [Google App Passwords](https://myaccount.google.com/apppasswords)
3. Generate an app password for "Mail"
4. Update `config.php`:
   ```php
   define('SMTP_HOST', 'smtp.gmail.com');
   define('SMTP_PORT', 587);
   define('SMTP_SECURE', 'tls');
   define('SMTP_USER', 'your@gmail.com');
   define('SMTP_PASS', 'your_16_char_app_password');
   ```
5. Or configure via **Admin Panel → Settings → SMTP**

---

## CSV Question Import Format

| Column | Required | Description |
|--------|----------|-------------|
| `question_en` | Yes | Question in English |
| `question_hi` | No | Question in Hindi |
| `option_a` | Yes | Option A |
| `option_b` | Yes | Option B |
| `option_c` | Yes | Option C |
| `option_d` | Yes | Option D |
| `correct` | Yes | Correct option: **1** (A), **2** (B), **3** (C), **4** (D) |
| `explanation` | No | Answer explanation |
| `difficulty` | No | `easy` / `medium` / `hard` |
| `topic` | No | Topic name (must match DB) |
| `tags` | No | Comma-separated tags |

**Download sample:** [sample_questions.csv](sample_questions.csv)

Upload via **Admin Panel → CSV Upload**

---

## Admin Panel

URL: `https://yourdomain.com/admin/`

| Section | Purpose |
|---------|---------|
| Dashboard | Overview stats, charts |
| Questions | Add/edit/delete questions |
| Tests | Create and manage mock tests |
| Users | Manage student accounts |
| CSV Upload | Bulk import questions |
| Reports | Analytics & performance data |
| Settings | SMTP, OAuth, General config |

---

## Folder Structure

```
up-exams/
├── admin/              Admin panel
├── api/                AJAX/API endpoints
├── assets/
│   ├── css/            Stylesheets (style.css, exam.css, admin.css)
│   ├── js/             JavaScript (app.js, exam.js, admin.js)
│   └── images/         Static images
├── includes/           Core PHP (db, auth, functions, mailer, csrf)
├── uploads/
│   ├── avatars/        User profile images
│   └── csv/            Uploaded CSV files
├── config.php          Main configuration
├── schema.sql          Database schema
├── install.php         Web installer (delete after use)
├── index.php           Landing page
├── login.php           Login
├── register.php        Registration
├── dashboard.php       Student dashboard
├── exams.php           Test listing
├── test.php            Test engine
├── result.php          Result & analysis
├── leaderboard.php     Leaderboard
├── profile.php         User profile
├── bookmarks.php       Saved questions
├── notes.php           Study notes
├── daily-quiz.php      Daily question
└── .htaccess           Apache config
```

---

## Adding 200+ Tests (Recommended Workflow)

1. **Prepare CSVs** — one per topic, 50–100 questions each
2. **Upload via Admin Panel** → CSV Upload
3. **Create tests** → Admin → Tests → Create Test (auto-assigns questions)
4. The system auto-detects duplicates using SHA-256 hashing

---

## Security Checklist (Production)

- [ ] Delete `install.php`
- [ ] Set `DEBUG_MODE` to `false` in `config.php`
- [ ] Enable HTTPS and update `APP_URL`
- [ ] Uncomment HTTPS redirect in `.htaccess`
- [ ] Change default admin password
- [ ] Set strong `SECRET_KEY` in `config.php`
- [ ] Restrict `uploads/` directory PHP execution (done via `.htaccess`)
- [ ] Regular database backups

---

## Features Summary

| Feature | Status |
|---------|--------|
| Email/Password auth | ✅ |
| Google OAuth login | ✅ |
| Email verification | ✅ |
| Password reset | ✅ |
| Role system (Admin/Student) | ✅ |
| 200+ Mock Tests per exam | ✅ (structure ready) |
| Bilingual questions (Hi/En) | ✅ |
| Timer-based tests | ✅ |
| Auto-submit on timeout | ✅ |
| Negative marking | ✅ |
| Save & Resume test | ✅ |
| Question palette | ✅ |
| Instant result generation | ✅ |
| Score, rank, percentile | ✅ |
| Topic-wise analysis | ✅ |
| Attempt history | ✅ |
| Leaderboard | ✅ |
| Bookmarks | ✅ |
| Notes system | ✅ |
| Daily quiz | ✅ |
| CSV bulk import | ✅ |
| Duplicate detection | ✅ |
| Dark mode | ✅ |
| Mobile-first design | ✅ |
| SEO optimized | ✅ |
| Payment structure (future) | ✅ |
| Admin analytics | ✅ |
| CSRF protection | ✅ |
| SQL injection prevention | ✅ |
| XSS protection | ✅ |

---

## License
Proprietary — All rights reserved. Built for UP aspirants.
