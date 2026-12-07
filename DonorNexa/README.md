# DonorNexa: Connecting Donors. Bridging Lives. Saving Hope.
> **A Smart Emergency Blood-Donor Coordination Portal using PHP & MySQL**  
> Department of Software Engineering — Web Engineering Complex Engineering Problem (CEP)

---

## 1. Project Overview & Problem Statement
Every year in Pakistan, patients suffer critical complications or lose their lives because blood of the right group cannot be arranged in time. Current ad-hoc methods rely on panic phone calls, WhatsApp groups, and public social media posts. This traditional approach suffers from:
1. **Donor Fatigue**: Contacting the same kind-hearted donors repeatedly.
2. **Medical Ineligibility**: Calling donors who recently donated or fail biological criteria (weight < 50 kg, age < 18 or > 60).
3. **Severe Privacy Breaches**: Unsolicited public dissemination of personal mobile numbers.
4. **Uncoordinated Allocation**: Multiple donors rushing for one patient while an adjacent hospital faces a fatal shortage.

**DonorNexa** solves this crisis through a secure, role-based, database-driven portal balancing **emergency speed against verification**, **donor privacy against hospital need**, and **urgency against donor fairness**.

---

## 2. Technology Stack
- **Backend Language**: PHP 8.2+ (Layered, Object-Oriented Architecture with PSR-4 Autoloading and PDO)
- **Database**: MySQL / MariaDB (Strict 3NF, Foreign Keys, ENUM/CHECK constraints, Indexes, Views, Triggers, Transactions)
- **Server Environment**: XAMPP (Apache + MySQL) — every page is its own `.php` file, no URL rewriting or router needed
- **Frontend**: Semantic HTML5, Mobile-First Custom CSS3 (Flexbox/Grid, CSS Variables), Vanilla JavaScript (Fetch API, DOM events, Debounced Search, Real-Time Countdown Timers)
- **Data Visualization**: Chart.js for real-time epidemiological and blood demand/supply analytics
- **Security Protocols**: OWASP Top-10 compliance, bcrypt password hashing, CSRF tokens on state-changing requests, XSS escaping, Session Fixation defense, and immutable audit trails.

---

## 3. Directory Structure (individual pages)
Every screen is a separate PHP page in the project root. Each page loads
`includes/bootstrap.php` and then calls one method of a controller class.
Forms post back to the same page; a hidden `form_action` field tells the page which action to run.

```
DonorNexa/                      <- copy this folder into C:\xampp\htdocs\
├── index.php                   # Home: live stats, emergencies board, donor search
├── compatibility.php           # ABO/Rh compatibility matrix
├── login.php                   # GET form / POST sign-in
├── register.php                # Donor + Hospital registration (hidden field register_as)
├── logout.php
├── donor_dashboard.php         # form_action: toggle_availability | respond_match | update_profile
├── hospital_dashboard.php      # form_action: create_request
├── hospital_request.php?id=N   # form_action: complete_donation | cancel_request
├── admin_dashboard.php         # Analytics + Chart.js
├── admin_hospitals.php         # form_action: verify_hospital
├── admin_users.php             # form_action: toggle_user_status
├── admin_audit_logs.php
├── admin_settings.php
├── admin_export.php?type=requests|donors|audit   # CSV download
├── api/
│   ├── stats.php               # JSON live counters (polled every 30 s)
│   ├── emergencies.php         # JSON active emergencies
│   └── donors.php              # JSON debounced donor search
├── assets/
│   ├── css/style.css           # "Clinical Ledger" design (Flexbox/Grid, media queries)
│   └── js/app.js               # Countdown timers, fetch polling, debounce, modals, tabs
├── uploads/
│   ├── photos/                 # Donor photos (JPG/PNG, max 2 MB, MIME checked)
│   └── licenses/               # Hospital licence PDFs (max 5 MB, MIME checked)
├── includes/
│   └── bootstrap.php           # Autoloader, config, session, url() helper, error handler
├── config/app.php              # Timezone Asia/Karachi, session security, DB credentials
├── src/
│   ├── Autoloader.php          # PSR-4 autoloader (App\ -> src/)
│   ├── Config/Database.php     # Singleton PDO connection (auto-creates & seeds DB)
│   ├── Contracts/FindableByIdInterface.php   # Interface implemented by all repositories
│   ├── Traits/MasksPhoneNumber.php           # Trait used by the Donor model
│   ├── Controllers/            # Base, Home, Auth, Donor, Hospital, Admin, Api
│   ├── Exceptions/             # Database, Validation, Auth, Concurrency
│   ├── Models/                 # User, Donor, Hospital, BloodRequest, RequestMatch, Donation, City, AuditLog
│   ├── Repositories/           # User, Donor, Hospital, Request, Audit
│   └── Services/               # BloodCompatibility, Matching, Auth, Audit
├── templates/                  # layout.php, partials/, home, auth/, donor/, hospital/, admin/, errors/
├── sql/schema.sql, sql/seed.sql
├── logs/error.log
└── setup_db.php                # Command-line database installer
```

`src/`, `config/`, `includes/`, `templates/`, `sql/` and `logs/` each contain an `.htaccess`
with `Require all denied`, so they cannot be opened from the browser.

### How links work in any folder
`includes/bootstrap.php` detects the project folder from `$_SERVER['SCRIPT_NAME']` and stores it in
`BASE_URL`. Templates and controllers build every link with `url('page.php')`, so the same code works at
`http://localhost/DonorNexa/`, `http://localhost/anything-else/` or `http://localhost:8000/`.

---

## 4. Setup & Installation (XAMPP)
1. Copy the `DonorNexa` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **`http://localhost/DonorNexa/`** in your browser.
   The database `donornexa` is created and seeded automatically on the first visit.
4. *(Optional)* To reset the database at any time, open Command Prompt in the folder and run:
   ```bash
   C:\xampp\php\php.exe setup_db.php
   ```
   (Drop the `donornexa` database in phpMyAdmin first if you want a completely fresh copy.)

If your MySQL root user has a password, set it in `config/app.php` → `'db' => ['password' => ...]`.

**Optional — PHP built-in server:** `C:\xampp\php\php.exe -S localhost:8000` from inside the folder also works
(note: no `-t public` any more, the pages are in the root).

---

## 5. Seed Test Credentials
All seeded users share the standardized test password: **`Password@123`**

| Role | Name / Facility | Email | Password | Notable Attributes |
| :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | DonorNexa Mission Control | `admin@donornexa.com` | `Password@123` | Full administrative control, hospital licensing, user ban, CSV exports |
| **Hospital** | Aga Khan University Hospital | `contact@akuh.edu.pk` | `Password@123` | Verified status, Trust Score: 98, Karachi |
| **Hospital** | Shaukat Khanum Cancer Hospital | `bloodbank@skm.org.pk` | `Password@123` | Verified status, Trust Score: 100, Lahore |
| **Hospital** | PIMS Hospital Islamabad | `emergency@pims.gov.pk` | `Password@123` | Verified status, Trust Score: 95, Islamabad |
| **Hospital** | Holy Family Hospital | `admin@hfh.punjab.gov.pk` | `Password@123` | **Pending verification** queue test account |
| **Donor (Universal)** | Muhammad Usman Khan | `usman.khan@gmail.com` | `Password@123` | Blood Group: **O-**, Eligible, Karachi |
| **Donor** | Ayesha Fatima | `ayesha.f@gmail.com` | `Password@123` | Blood Group: **A+**, Karachi, 3 completed donations |
| **Donor** | Ali Raza | `aliraza_sw@gmail.com` | `Password@123` | Blood Group: **B+**, Lahore |
| **Donor** | Hamza Tariq | `hamza.tariq@gmail.com` | `Password@123` | Blood Group: **AB+** (Universal recipient), Islamabad |

---

## 6. Business Logic & Core Engine Implementation

### 1. Data-Driven Blood Compatibility (ABO / Rh)
- Defined in `App\Services\BloodCompatibilityService`:
  - **O- (Universal Donor)**: Can donate to O-, O+, A-, A+, B-, B+, AB-, AB+.
  - **AB+ (Universal Recipient)**: Can receive red blood cells from all 8 blood groups.
  - Data-driven lookup arrays prevent brittle if/else chains.

### 2. Algorithmic Multi-Factor Ranking Engine
- Defined in `App\Services\MatchingService::calculateScore()`:
  $$\text{Score} = \text{Match Bonus} + \text{City Bonus} + \text{Cooldown Recency} + \text{Reliability Factor}$$
  - **Exact Blood Group**: $+40$ points (Compatible non-exact: $+20$ points)
  - **Same City**: $+30$ points
  - **Cooldown Recency**: $+15$ for first-time donors; up to $+20$ points based on days elapsed past the 90-day cooldown.
  - **Historic Response Factor**: Up to $+10$ points based on acceptance ratio.
  - **Critical Urgency Widening**: On `Critical` requests, the candidate search pool automatically widens across all compatible blood groups.

### 3. Concurrency Safety (`SELECT ... FOR UPDATE`)
- Defined in `App\Repositories\RequestRepository::acceptMatchConcurrently()`:
  - When two or more matched donors simultaneously click **Accept**, units must never be over-allocated.
  - Uses an explicit PDO database transaction:
    ```sql
    SELECT * FROM request_matches WHERE id = :id FOR UPDATE;
    SELECT * FROM blood_requests WHERE id = :req_id FOR UPDATE;
    ```
  - Verifies `current_accepted < units_needed`. If the quota is already fulfilled, it safely rolls back and returns an informative notification.

### 4. Privacy Control & Contact Reveal Auditing
- In `templates/hospital/request_detail.php`:
  - Donor phone numbers are masked (`0300-***4567`) by default.
  - Contact is only revealed once the donor explicitly accepts the match.
  - Whenever a hospital accesses revealed contact details, an audit record (`REVEAL_DONOR_CONTACT`) is logged with user ID, target donor ID, IP address, and timestamp.

### 5. Anti-Misuse Policies
- In `App\Repositories\RequestRepository::create()`:
  - Hospitals are restricted to a maximum of **3 open Critical requests** simultaneously.
  - Repeated cancellations lower the hospital's public Trust Score by 5 points.

### 6. Auto-Expiry Mechanism
- In `App\Repositories\RequestRepository::autoExpirePastRequests()`:
  - Requests past their `required_by` timestamp are marked as `'expired'`.
  - Unresponded donor matches are automatically closed as `'no_response'`.

---

## 7. Mandatory Concept Coverage Matrix

| Concept | Implementation in DonorNexa | File / Class / Location |
| :--- | :--- | :--- |
| **Variables, Types, Arrays, Loops** | Compatibility map, score weights, statistics aggregations | `src/Services/BloodCompatibilityService.php`, `MatchingService.php` |
| **OOP, Interfaces, Namespaces** | PSR-4 structure, Encapsulation, Models, Repositories, Controllers | `src/Autoloader.php`, `src/Models/`, `src/Controllers/` |
| **Superglobals (`$_GET`, `$_POST`, `$_FILES`)** | Search filtering, multipart upload of photos & PDF licences | `src/Controllers/AuthController.php`, `DonorController.php` |
| **Sessions & Cookies** | Session fixation defense (`session_regenerate_id`), Flash messages, Remember-me token | `src/Services/AuthService.php`, `src/Controllers/BaseController.php` |
| **Templating & Individual Pages** | Master `layout.php`, modular partials, one PHP file per page | `*.php` pages, `includes/bootstrap.php`, `templates/layout.php`, `templates/partials/` |
| **File Handling & MIME Verification** | Profile JPG/PNG upload & Licence PDF checking via `finfo` | `src/Controllers/AuthController.php`, `DonorController.php` |
| **Date & Time Functions** | Timezone `Asia/Karachi`, 90-day cooldown, Countdown timer math | `config/app.php`, `src/Models/Donor.php`, `assets/js/app.js` |
| **Regular Expressions & `filter_var`** | CNIC format `^\d{5}-\d{7}-\d{1}$`, Mobile `^03\d{2}-\d{7}$`, email validation | `src/Services/AuthService.php`, `src/Controllers/AuthController.php` |
| **Custom Exceptions & Error Handling** | `DatabaseException`, `ValidationException`, `ConcurrencyException`, 401/403/404/500 templates | `src/Exceptions/`, `templates/errors/error.php` |
| **MySQL with PDO & Transactions** | Prepared statements across all queries, `SELECT ... FOR UPDATE` | `src/Config/Database.php`, `src/Repositories/RequestRepository.php` |
| **Joins, Aggregates, GROUP BY** | Weekly request trends, Demand vs Supply analytics, multi-table joins | `src/Repositories/AuditRepository.php`, `src/Repositories/DonorRepository.php` |
| **Database View** | `v_eligible_donors` (Enforcing age 18-60, weight >= 50kg, cooldown >= 90 days) | `sql/schema.sql` (Line 160) |
| **Database Trigger** | `trg_after_donation_insert` (Auto-updates donor `last_donation_date` & replenishes inventory) | `sql/schema.sql` (Line 185) |
| **HTML5 Semantic Markup & ARIA** | `<header>`, `<nav>`, `<main>`, `<section>`, `<article>`, `<footer>`, ARIA labels | `templates/layout.php`, `templates/partials/`, `templates/home.php` |
| **CSS3 Flexbox, Grid & Media Queries** | 100% responsive mobile-first UI with the "Clinical Ledger" theme | `assets/css/style.css` |
| **JavaScript Fetch/AJAX & Debounce** | Real-time countdowns, live stats polling, 350ms debounced donor search | `assets/js/app.js`, `api/` |
| **Security & OWASP Top-10** | `password_hash`, `htmlspecialchars`, CSRF token validation, role-based guards | `src/Services/AuthService.php`, `src/Controllers/BaseController.php` |
| **Pagination, Sorting & CSV Export** | User directory pagination, audit log filtering, dynamic CSV streaming | `src/Controllers/AdminController.php` |

---

## 8. Five Complex JOIN & Aggregate SQL Queries (Demonstration)

1. **Eligible Donors with Dynamic Age & Days Since Last Donation**:
   ```sql
   SELECT d.id, u.name, d.blood_group, TIMESTAMPDIFF(YEAR, d.dob, CURDATE()) AS age,
          c.city_name, DATEDIFF(CURDATE(), d.last_donation_date) AS days_elapsed
   FROM donors d
   JOIN users u ON d.user_id = u.id
   JOIN cities c ON d.city_id = c.id
   WHERE u.status = 'active' AND d.is_available = 1
     AND (d.last_donation_date IS NULL OR DATEDIFF(CURDATE(), d.last_donation_date) >= 90);
   ```

2. **Hospital Request Fulfillment Rate by Urgency Priority**:
   ```sql
   SELECT br.urgency, COUNT(*) AS total_requests,
          SUM(br.units_needed) AS total_needed,
          SUM(br.units_fulfilled) AS total_fulfilled,
          ROUND((SUM(br.units_fulfilled) / SUM(br.units_needed)) * 100, 1) AS fulfillment_percentage
   FROM blood_requests br
   GROUP BY br.urgency
   ORDER BY FIELD(br.urgency, 'Critical', 'Urgent', 'Normal');
   ```

3. **Weekly Broadcast Volume Trend**:
   ```sql
   SELECT DATE_FORMAT(created_at, '%Y-W%u') AS year_week,
          COUNT(*) AS requests_broadcasted,
          SUM(units_needed) AS total_units_requested
   FROM blood_requests
   GROUP BY year_week
   ORDER BY year_week DESC
   LIMIT 8;
   ```

4. **Blood Group Demand vs. Inventory Stock (Epidemiological Balance)**:
   ```sql
   SELECT bg.blood_group,
          COALESCE(SUM(br.units_needed), 0) AS total_demanded,
          COALESCE((SELECT SUM(bi.units_available) FROM blood_inventory bi WHERE bi.blood_group = bg.blood_group), 0) AS current_stock
   FROM (SELECT 'A+' AS blood_group UNION SELECT 'A-' UNION SELECT 'B+' UNION SELECT 'B-' UNION SELECT 'AB+' UNION SELECT 'AB-' UNION SELECT 'O+' UNION SELECT 'O-') bg
   LEFT JOIN blood_requests br ON bg.blood_group = br.blood_group
   GROUP BY bg.blood_group;
   ```

5. **Donor Response Rate & Reliability Ranking Factor**:
   ```sql
   SELECT d.id, u.name, d.blood_group,
          COUNT(rm.id) AS total_notifications,
          SUM(CASE WHEN rm.status = 'accepted' THEN 1 ELSE 0 END) AS accepted_count,
          ROUND(SUM(CASE WHEN rm.status = 'accepted' THEN 1 ELSE 0 END) / COUNT(rm.id) * 100, 1) AS response_rate_percentage
   FROM donors d
   JOIN users u ON d.user_id = u.id
   JOIN request_matches rm ON d.id = rm.donor_id
   GROUP BY d.id
   ORDER BY response_rate_percentage DESC;
   ```

---

## 9. Academic Integrity Notice
Designed and implemented for the **Department of Software Engineering, Web Engineering Semester Project**. All architectural components, database schemas, transactional safeguards, and code interfaces are engineered from first principles according to modern software engineering standards.
