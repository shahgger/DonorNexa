[README.md](https://github.com/user-attachments/files/35968716/README.md)
# DonorNexa# 🩸 DonorNexa

**Connecting Donors. Bridging Lives. Saving Hope.**

A smart emergency blood-donor coordination portal built with plain **PHP 8** and **MySQL**: no framework, no Composer.
Verified hospitals broadcast blood requests, eligible donors are ranked and notified, and donor privacy is protected until a donor accepts.

> Web Engineering Complex Engineering Problem (CEP) · 7th semester, Batch 23SW
> Department of Software Engineering, MUET Jamshoro · Submitted to Dr. Din Muhammad

| Member | Roll No. |
| --- | --- |
| Mahad Shah Rashdi | 23SW162 |
| Risal Kalwar | 23SW145 |
| Abdullah Khan | 23SW142 |

📄 **Full project report:** [docs/DonorNexa_CEP_Report.pdf](docs/DonorNexa_CEP_Report.pdf)

---

## The problem

Hospitals in Pakistan still find blood donors through phone calls and WhatsApp groups. The same donors are contacted again and again, ineligible donors are called, phone numbers are posted publicly, and several donors rush for one unit while another patient waits. DonorNexa replaces this with a secure, role-based portal.

## Features

**Guest**
- Live statistics refreshed by AJAX every 30 seconds
- Public Active Emergencies board with countdown timers (blood group, city and urgency only; no personal data)
- Live donor search with masked phone numbers
- ABO/Rh blood compatibility chart
- Donor and hospital registration with validation

**Donor**
- Availability toggle, profile and photo upload
- Automatic 90-day cooldown with an "eligible again on" date
- Accept or decline matched requests
- Donation history and Bronze, Silver and Gold badges

**Hospital**
- Registration with a licence PDF (admin verification required)
- Broadcast blood requests (blood group, units, urgency, deadline)
- Ranked list of matched donors; phone revealed only after the donor accepts
- Complete donations (inventory updates automatically) and cancel requests

**Administrator**
- Dashboard with live stats and Chart.js charts (demand vs supply, requests per week)
- Verify or reject hospitals after reviewing their licence
- Block or unblock users; correct a wrongly recorded donation date (with an audited reason)
- Searchable, paginated user list and audit log
- CSV export of requests, donors and audit logs

## How it works

- **Smart matching:** each eligible, compatible donor gets a score out of 100: exact blood group 40 (compatible 20), same city 30, recency up to 20, reliability up to 10. The top 10 are notified. Critical requests search nationwide.
- **No over-allocation:** accepting a request runs in a database transaction with `SELECT … FOR UPDATE`, so two donors can never fill the same unit.
- **Privacy:** phone numbers are masked (`0300-***4567`) until the donor accepts, and every reveal is audited.
- **Medical safety:** eligibility (age 18–60, weight 50 kg or more, 90-day cooldown) is enforced by the database view `v_eligible_donors`.
- **Automation in the database:** a trigger updates the donor's cooldown and the hospital's inventory when a donation is recorded.
- **Anti-misuse:** at most 3 open Critical requests per hospital; cancelling lowers the hospital's trust score.

## Tech stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8, layered OOP (controllers, services, repositories, models), PSR-4 autoloading |
| Database | MySQL / MariaDB with PDO: 11 tables in 3NF, 1 view, 1 trigger, transactions, indexes |
| Frontend | HTML5, hand-written CSS3 (Grid, Flexbox, custom properties), vanilla JavaScript (Fetch API) |
| Charts | Chart.js |
| Server | Apache via XAMPP |

## Getting started

**Requirements:** XAMPP with PHP 8.0 or later.

1. Copy this folder to `C:\xampp\htdocs\DonorNexa`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **http://localhost/DonorNexa/**.
   The database `donornexa` is created and filled with sample data automatically on the first visit.

If your MySQL root user has a password, set it in `config/app.php`.
To reset the data, run `DROP DATABASE IF EXISTS donornexa;` in phpMyAdmin and reload the site.

### Test accounts

All passwords: **`Password@123`**

| Role | Email |
| --- | --- |
| Administrator | `admin@donornexa.com` |
| Hospital (verified) | `contact@akuh.edu.pk` · `bloodbank@skm.org.pk` · `emergency@pims.gov.pk` |
| Hospital (pending) | `admin@hfh.punjab.gov.pk` |
| Donor | `usman.khan@gmail.com` (O−) · `ayesha.f@gmail.com` (A+) · `aliraza_sw@gmail.com` (B+) · `hamza.tariq@gmail.com` (AB+) |

## Project structure

```
DonorNexa/
├── index.php, login.php, register.php, ...   one PHP file per page
├── donor_dashboard.php, hospital_*.php, admin_*.php
├── api/          JSON endpoints (stats, emergencies, donor search)
├── assets/       css/style.css, js/app.js
├── includes/     bootstrap.php (autoloader, session, helpers, error handler)
├── config/       app.php (settings, database credentials)
├── src/
│   ├── Controllers/   handle requests, role checks, CSRF
│   ├── Services/      business rules (auth, matching, compatibility, audit)
│   ├── Repositories/  SQL with prepared statements and transactions
│   ├── Models/        one object per database row
│   ├── Contracts/     FindableByIdInterface
│   ├── Traits/        MasksPhoneNumber
│   ├── Exceptions/    custom exceptions
│   └── Config/        Database (PDO Singleton), SqlRunner
├── templates/    layout, partials, pages for each role
├── sql/          schema.sql, seed.sql
├── uploads/      donor photos, hospital licences
└── docs/         project report (PDF)
```

## Security

- PDO prepared statements everywhere (SQL injection)
- Output escaping with `htmlspecialchars` (XSS)
- CSRF token on every form
- bcrypt password hashing
- Session regeneration at login; HttpOnly and SameSite cookies
- Role-based access control on every protected page
- Upload checks by real MIME type, with random file names
- Internal folders blocked from the browser with `.htaccess`
- Full audit trail of every important action

## Known limitations

- No SMS or e-mail notifications; donors see requests when they log in.
- "Remember me" is not yet used to restore a login.
- Admin settings are saved but matching still uses the fixed 90-day cooldown and 3-Critical limit.
- Matching uses city, not distance.

---

Built for academic purposes at MUET Jamshoro. Parts of the code and documentation were drafted with the help of an AI assistant (Claude, Anthropic) and reviewed and tested by the team.
