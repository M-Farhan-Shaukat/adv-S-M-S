# School Management System (SMS) — Project Overview

> A multi-tenant school management platform built on Laravel 12.
> One installation serves many schools, each reached through its own URL slug
> (`/{school-slug}/...`), with four separate user experiences:
> **Super Admin**, **School Staff Console (Principal/Manager/Staff)**,
> **Teacher Portal**, **Parent Portal**, and **Student Portal**.

---

## 1. Project at a Glance

| Item | Detail |
|---|---|
| **Project name** | Adv-S-M-S (Advanced School Management System) |
| **Repository** | `https://github.com/M-Farhan-Shaukat/adv-S-M-S.git` |
| **Framework** | Laravel 12 (PHP 8.2+) |
| **Architecture** | Monolithic MVC, Blade server-rendered UI, multi-tenant by `school_id` |
| **Frontend** | Blade templates + Bootstrap 5.3 (CDN) + Bootstrap Icons + Vite/Tailwind 4 (installed but barely used) |
| **Auth** | Laravel session auth + Spatie Laravel Permission + custom per-school roles |
| **Database** | MySQL (`DB_CONNECTION=mysql`, database `auth` in the local `.env`) |
| **Queue / Cache / Session** | Database drivers |
| **Mail** | SMTP |
| **AI** | Groq / Google Gemini / local Ollama + Tesseract OCR (for scanned book pages) |
| **Size** | 35 controllers, 40 models, 32 migrations, 193 routes, 100 Blade views, ~8.8k PHP LOC + ~14.5k Blade LOC |
| **Tests** | Only Laravel's default example tests (`tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`) |

### What the system does

- Super admin registers schools and creates the principal account, which is emailed automatically.
- Each school separately manages sessions, classes, sections, subjects, students, teachers, staff, attendance, payroll, fees, exams, results, complaints, meetings, inventory and financial reports.
- AI reads photographed book pages (OCR) and generates MCQ/short/long questions, from which randomized exam papers are created and printed.
- Teachers, parents and students log in to dedicated portals for their own data only.

---

## 2. Technology Stack

### Backend
- **Laravel 12** (`laravel/framework ^12.0`)
- **PHP ^8.2**
- **spatie/laravel-permission ^7.2** — roles, permissions and `@can` gates
- **thiagoalessio/tesseract_ocr ^2.13** — local OCR wrapper (requires the `tesseract` binary and language packs)
- **laravel/tinker** — REPL
- Dev: PHPUnit 11, Laravel Pint, Pail, Sail, Collision, Faker, Mockery

### Frontend
- **Blade** templates, **Bootstrap 5.3.3** + **Bootstrap Icons 1.11** via CDN
- **Vite 7**, **Tailwind CSS 4**, **Axios** (present in `package.json`, but the UI is custom CSS inside layouts)
- No SPA framework (despite the folder name "vue js lecture")

### Supporting
- Laravel scheduler + queue for fee-voucher emails
- Laravel Mail (SMTP) for credentials, password resets and fee vouchers
- HTTP client (`Illuminate\Support\Facades\Http`) for AI providers
- GD extension for image preprocessing (Urdu/Arabic OCR)

---

## 3. Installation & Running

```bash
# 1. Install PHP dependencies
composer install

# 2. Environment
cp .env.example .env        # or use the existing .env
php artisan key:generate

# 3. Configure MySQL database and mail/AI keys in .env, then:
php artisan migrate --seed

# 4. Frontend build (optional; layouts use CDN Bootstrap)
npm install && npm run build

# 5. Run the app
php artisan serve
# → http://127.0.0.1:8000

# 6. (For fee-voucher automation)
php artisan queue:work
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

Useful composer scripts:

| Script | Effect |
|---|---|
| `composer setup` | install, copy env, key, migrate, npm install/build |
| `composer dev` | concurrently runs `serve`, `queue:listen`, `pail`, `vite` |
| `composer test` | config clear + `php artisan test` |

### OCR / AI prerequisites

- `tesseract` installed on the server (`tesseract --version`).
- Language data: `eng`, `urd`, `ara` (`tesseract --list-langs`).
- One AI provider:
  - **Groq** (`GROQ_API_KEY`, `GROQ_MODEL=llama-3.1-8b-instant`) — recommended/fastest
  - **Ollama** (`OLLAMA_HOST=http://localhost:11434`, `OLLAMA_MODEL=llama3.2:1b`) — offline fallback
  - **Gemini** (`GEMINI_API_KEY`, `GEMINI_MODEL=gemini-1.5-flash`) — optional
- Provider auto-selection: if a non-placeholder `GROQ_API_KEY` exists → Groq; otherwise `AI_PROVIDER` (default `ollama`). If AI fails, the service returns placeholder "demo questions" so the flow never hard-crashes.

---

## 4. Seeded Accounts (from `DatabaseSeeder`)

| Role | Email | Password | Login URL |
|---|---|---|---|
| Super Admin | `admin@sms.com` | `Admin@123` | `/admin/login` |
| Principal | `principal@abcschool.com` | `Principal@123` | `/admin/login` |
| Teacher | `sara@abcschool.com` | `Teacher@123` | `/login` |
| Teacher | `ali@abcschool.com` | `Teacher@123` | `/login` |
| Staff | `staff@abcschool.com` | `Staff@123` | `/login` |
| Student | `hamza@student.com` | `Student@123` | `/login` |
| Student | `fatima@student.com` | `Student@123` | `/login` |
| Parent | `imran@parent.com` | `Parent@123` | `/login` |
| Parent | `sana@parent.com` | `Parent@123` | `/login` |

Seeded demo school: **ABC School**, slug `abc-school`, URL `http://127.0.0.1:8000/abc-school/dashboard`.
It contains session `2025-2026`, Grades 1–5 with sections A/B, class-wise subjects, fee types/structures,
teachers, one staff member, two students and two linked parents, plus one subject assignment.

> The root `README.md` is outdated and describes an older "Custom Auth System" with different credentials; this document supersedes it.

---

## 5. Directory Map

```
app/
├── Console/Commands/SendFeeVouchers.php   # scheduled fee mailer
├── helpers.php                            # school() helper
├── Http/
│   ├── Controllers/
│   │   ├── Admin/                         # super-admin + principal user/school management
│   │   ├── School/                        # school console modules
│   │   ├── Portal/                        # teacher / parent / student portals
│   │   ├── User/                          # normal user auth, dashboard, profile
│   │   ├── StudentController.php          # legacy JSON API
│   │   ├── FeeStructureController.php     # legacy JSON API
│   │   ├── FeeVoucherController.php       # legacy JSON API
│   │   ├── PaymentController.php          # legacy JSON API
│   │   └── RedirectController.php         # role-based /home redirect
│   └── Middleware/                        # tenancy, role and school binding
├── Mail/                                  # WelcomeCredentialsMail, FeeVoucherMail
├── Models/                                # 40 Eloquent models + Scopes/SchoolScope
├── Providers/AppServiceProvider.php       # principal gate bypass
├── Services/                              # AIQuestionService, CredentialService, StudentService
└── Traits/BelongsToSchool.php             # auto school_id + global scope

routes/
├── web.php                                # aggregates all route files
├── admin/                                 # admin auth, dashboard, schools, users
├── user/                                  # user auth, dashboard, profile
├── school/                                # all school-console modules
├── portal/                                # teacher, parent, student portals
├── api.php                                # legacy unauthenticated JSON API
└── console.php                            # scheduler (fees:send-vouchers daily 08:00)

resources/views/
├── admin/                                 # super-admin & principal screens
├── school/                                # school console (one folder per module)
├── portal/                                # portals + shared portal layout
├── user/                                  # user auth/dashboard/profile
└── emails/                                # credentials, reset, fee voucher, etc.

database/
├── migrations/                            # 32 migrations (schema below)
└── seeders/                               # roles, permissions, demo school/users
```

---

## 6. Request Lifecycle & Multi-Tenancy

### 6.1 Global middleware (`bootstrap/app.php`)

Two middleware are **appended globally** to every request:

1. **`SetSchoolForTesting`** — if no school is bound in the container, binds `School::first()`.
2. **`BindPrincipalSchool`** — if the authenticated user is a principal (and not an admin), binds that user's school.

Aliases registered:

| Alias | Class | Used by routes? |
|---|---|---|
| `identify.school` | `IdentifySchool` | Yes — every school/portal route |
| `role` | `CheckRole` | Yes — `role:admin`, `role:admin,principal`, portal roles |
| `permission` | `CheckPermission` | **No** |
| `admin.auth` | `AdminAuth` | **No** (auth + role used instead) |
| `user.auth` | `UserAuth` | **No** |
| `guest.custom` | `RedirectIfAuthenticatedCustom` | **No** |

### 6.2 School resolution

`IdentifySchool` middleware:

1. Reads the `{school}` route segment.
2. Looks it up as `schools.slug` (`firstOrFail` → 404 if missing).
3. Rejects access to inactive schools (super admin bypasses).
4. Binds the model into the container: `app()->instance('school', $school)`.

The global helper `school()` in `app/helpers.php` returns the bound school (or `null`).

### 6.3 Automatic tenant stamping

Trait `App\Traits\BelongsToSchool` is used by most models. On `creating`:

1. If `school_id` is empty and a school is bound → set it.
2. Else, if the model relates to a session (`school_session_id`) → copy the session's school.

It also attaches the global `SchoolScope`, which adds `where('school_id', school()->id)` to every query when a school is bound. This is how per-school data isolation is enforced at the ORM level.

Models using the trait are therefore automatically tenant-scoped. Models **without** the trait (e.g. `FeeVoucherItem`, `ExamPaperQuestion`, `MeetingParticipant`, `SchoolCustomRolePermission`) rely on parent relationships for isolation.

### 6.4 Route groups

| Prefix | Middleware | Purpose |
|---|---|---|
| `/` | — | user login page |
| `/admin/*` | `auth` + `role:admin` or `role:admin,principal` | super admin & shared dashboard |
| `/{school}/*` | `identify.school`, `auth` | school console (all modules) |
| `/{school}/teacher-portal/*` | `identify.school`, `auth`, `role:teacher` | teacher portal |
| `/{school}/parent/*` | `identify.school`, `auth`, `role:parent` | parent portal |
| `/{school}/student/*` | `identify.school`, `auth`, `role:student` | student portal |
| `/user/*` | `auth` | normal user dashboard/profile |
| `/api/*` | **none** | legacy JSON API |

---

## 7. Roles & Access Control

### 7.1 Base roles (Spatie)

`admin`, `principal`, `teacher`, `staff`, `student`, `parent`.

- **admin** — global system owner, no `school_id`, sees everything, all permissions.
- **principal** — belongs to one school; effectively all permissions inside that school.
- **teacher / staff / student / parent** — school-bound, permission-limited.

`AppServiceProvider` registers `Gate::before`: a **principal passes every gate check**.
`User::hasPermission()` also short-circuits `admin` and `principal` to `true`.

### 7.2 Permissions

`PermissionSeeder` creates ~70 permission names grouped as:
student, teacher, staff, class/section, subject, attendance, payroll, fees, exams, reports,
inventory, expense, communication, complaint, meeting, settings.

`RolePermissionSeeder` maps them:

| Role | Permissions |
|---|---|
| admin | all |
| principal | all |
| teacher | view student, mark/view student attendance, enter marks, view exam/result/teacher attendance |
| staff | view student/teacher, mark/view teacher attendance, collect/view fee, create/view expense |
| student | view result, request recheck, view student attendance |
| parent | view result, view fee, create complaint, view meeting |

### 7.3 Per-school custom roles

`SchoolCustomRole` + `SchoolCustomRolePermission` + `school_custom_role_users` pivot allow a principal to define
arbitrary job titles (e.g. "Vice Principal", "Accountant"), attach any subset of Spatie permission names, and assign
users. Assignment also gives the user the base Spatie `staff` role.

`User::hasPermissionTo()` is overridden: it first tries Spatie, then falls back to
`hasCustomRolePermission()` (custom role permissions). `User::primaryRole()` and `hasSchoolRole()` provide
case-insensitive helpers.

### 7.4 Login routing

`AuthController@login` (`/login`) blocks `admin`, `principal`, `manager`; then:

| Role | Redirect |
|---|---|
| parent | `/{school}/parent/dashboard` |
| student | `/{school}/student/dashboard` |
| teacher | `/{school}/teacher-portal/dashboard` |
| staff | `/{school}/dashboard` |
| other | `/user/dashboard` |

`AdminLoginController@login` (`/admin/login`) allows `admin`, `principal`, `manager`, `staff`; principal → school dashboard, admin → `/admin/dashboard`.

Both logins reject inactive users and inactive schools (super admin exempt).
`/home` (`RedirectController`) performs a similar role-based redirect.

---

## 8. Functional Modules

### 8.1 Public, Authentication & User Account

| Feature | Route(s) | Controller / Logic |
|---|---|---|
| Landing login page | `GET /` | returns `user.auth.login` |
| User login | `GET/POST /login` | `User\Auth\AuthController` |
| User logout | `POST /logout` | session invalidate |
| Registration | — | Commented out in `routes/user/userAuth.web.php`; `store()` exists but is unreachable |
| Email verification | `GET /email/verify/{token}` | matches `users.email_verification_token`, marks verified |
| Forgot password | `GET/POST /forgot-password` | `ResetPasswordController@send` — writes to `password_resets`, emails link |
| Reset password | `GET /reset-password/{token}`, `POST /reset-password` | token check + 60-minute expiry |
| Role redirect | `GET /home` | `RedirectController@home` |
| User dashboard | `GET /user/dashboard` | `User\DashboardController` |
| User profile | `GET/PUT/POST /user/profile` | name/email/CNIC + optional password change (JSON response) |

Notes:
- Password resets use the custom `password_resets` table, **not** Laravel's `password_reset_tokens`.
- The verification email view exists (`emails/verify-email.blade.php`) but verification tokens are not generated anywhere in the current flow.

---

### 8.2 Super Admin Console (`/admin`)

| Module | Route(s) | Behaviour |
|---|---|---|
| Login | `GET/POST /admin/login`, `POST /admin/logout` | admin/principal/manager/staff only |
| Dashboard | `GET /admin/dashboard` | **admin:** total/active schools, students, teachers, staff, users, roles distribution, school list with counts; **principal:** their school's KPIs, 6-month income/expense chart, complaints, meetings, today's attendance, recent payments/users |
| Schools list | `GET /admin/schools` | schools that have a principal, with class/session/user counts (paginated 20) |
| Create school | `GET/POST /admin/schools/create` | creates school + principal user, generates password, emails credentials |
| Edit/update school | `GET /admin/schools/{school}/edit`, `PUT` | name, contact, address, fee-voucher day |
| Toggle school | `PATCH /admin/schools/{school}/toggle` | active ↔ inactive |
| Delete school | `DELETE /admin/schools/{school}` | soft delete |
| Users list | `GET /admin/users` | admin sees everyone; principal sees own school (students excluded) |
| Create user | `GET/POST /admin/users/create`, `/store` | role assignment (system or school custom role), password email |
| Edit/update user | `GET /admin/users/{user}/edit`, `PUT` | only admin may change school; principal restricted to own school |
| Toggle status | `PATCH /admin/users/{user}/status` | active ↔ inactive |
| View/delete user | `GET /admin/users/{user}`, `DELETE` | cannot delete self |
| School users | `GET /admin/schools/{school}/users` | admin-only per-school user list |

The dashboard also contains routes `GET /admin/statistics`, `GET /admin/roles`, `GET /admin/settings`.
These are currently broken/dead (see §14).

---

### 8.3 School Dashboard & Configuration (`/{school}`)

Reached by principals, managers and staff (and any authenticated user with the URL — see §14).

#### Dashboard
`GET /{school}/dashboard` — `SchoolDashboardController`:
students, active teachers, active staff, unpaid/partial fee vouchers, current-month income and expenses,
open complaints, 5 recent payments and 5 recent complaints.

#### School Users
`/{school}/users` — full user CRUD scoped to the school (delegates to `Admin\UserController`,
which switches layout/route prefix based on role). Credentials are emailed on creation.

#### Custom Roles
`GET/POST /{school}/custom-roles`, `GET /{school}/custom-roles/{role}/edit`, `PUT`, `DELETE`,
`POST /{school}/custom-roles/{role}/assign-user`, `DELETE .../{role}/remove-user/{user}`:
create/edit a role with a subset of permissions, assign/remove school users.
Uniqueness enforced per `(school_id, slug)`.

#### Academic Sessions
`GET/POST /{school}/sessions`, `GET .../{session}/edit`, `PUT`, `PATCH .../toggle`, `DELETE`:
name, start/end dates, status (`active`, `inactive`, `exam`, `completed`).
`School::activeSession()` / `currentSession()` provide the "current" session used by attendance, fees,
payroll, exams and promotions.

#### Classes & Sections
`GET/POST /{school}/classes`, `PUT/DELETE .../{class}`;
`GET/POST /{school}/classes/{class}/sections`, `PATCH/DELETE .../sections/{section}`:
each class belongs to a session; sections (A, B, …) belong to a class.

#### Subjects & Teacher Assignments
- `GET/POST /{school}/subjects`, `GET .../{subject}/edit`, `PUT`, `DELETE`
  (duplicate subject name in the same class prevented).
- `GET /{school}/subjects/by-class` — AJAX subjects for a class.
- `GET /{school}/subjects/assignments` — list assignments, optional class filter.
- `POST /{school}/subjects/assign` — assigns a subject + teacher to a class + section + session
  (`updateOrCreate`, so re-assigning replaces the teacher).

#### Students
Routes: index (search/class/status filters), create, store, show, edit, update, destroy,
toggle-status, promote, set-monitor.

- **Admission (`store`)** in one DB transaction:
  1. Optionally create a student `User` with `student` role + random password.
  2. Create `Student` record (roll number, guardian info, etc.).
  3. Create current `StudentEnrollment` (session/class/section, `is_current = true`).
  4. Optionally create a parent `User` with `parent` role.
  5. Link parent via `students.parent_user_id`.
  6. Email credentials to student and parent.
- **Promote** — marks all previous enrollments `is_current = false`, creates a new current enrollment.
- **Set class monitor** — clears the flag for all other current enrolments in the section, sets this one.
- **Toggle status** — active/inactive.
- **Delete** — soft delete.

#### Teachers
`GET/POST /{school}/teachers`, edit/update/delete, toggle-status.
Creation optionally creates a linked `User` with `teacher` role, generates a password and emails
credentials plus the teacher-portal URL. Teacher profile stores salary, required daily minutes,
qualification, joining date, address, photo.

#### Attendance

**Teacher attendance** (`/{school}/attendance/teachers`):
- Check-in — creates/updates today's record (`present`, check-in time).
- Check-out — computes `working_minutes` from check-in to now.
- Mark absent — sets `absent`, 0 minutes.
- View any date, with records keyed by teacher.

**Student attendance** (`/{school}/attendance/students`):
- Choose section + date to load students currently enrolled in that section.
- Bulk save per student: `present`, `absent`, `leave`, `late`.
- Unique per `(student_id, date)`.

#### Teacher Payroll
`GET /{school}/payroll`, `POST /{school}/payroll/generate`, `GET .../{payroll}`.

Generation for a month/year (skips teachers already generated):
```
total_minutes     = sum of working_minutes in that month
working_days      = count of "present" attendance rows
required_minutes  = working_days × teacher.daily_required_minutes
short_minutes     = max(0, required_minutes − total_minutes)
monthly_minutes   = 26 × daily_required_minutes
per_minute        = teacher.salary ÷ monthly_minutes
gross_salary      = total_minutes × per_minute
deduction         = short_minutes × per_minute
net_salary        = max(0, gross_salary − deduction)
```

#### Staff & Staff Salaries
- Staff CRUD (`designation`, salary, joining date, active).
- `GET /{school}/staff/salaries` — monthly list.
- `POST /{school}/staff/salaries/generate` — creates one salary row per active staff
  (basic = staff salary, allowances = 0, deductions = 0, net = salary), skips existing.
- `POST /{school}/staff/salaries/{salary}/paid` — marks paid with today's date.

#### Fee Management

| Step | Route | Behaviour |
|---|---|---|
| Fee types | `GET/POST /{school}/fees/types` | e.g. Tuition, Admission, Exam, Transport |
| Fee structures | `GET/POST /{school}/fees/structures`, `DELETE .../{structure}` | amount per class + fee type |
| Vouchers | `GET /{school}/fees/vouchers` | filter by status/month/year |
| Generate | `POST /{school}/fees/vouchers/generate` | for active students (optionally one class) with a current enrollment in the active session; skips duplicates per `(student, session, month, year)`; creates voucher + one item per class fee structure and computes total |
| Send | `POST /{school}/fees/vouchers/send` | emails every non-paid voucher for that month/year to the **student's** email |
| Voucher detail | `GET /{school}/fees/vouchers/{voucher}` | items + payments |
| Payments | `GET /{school}/fees/payments` | date-range filter |
| Collect | `POST /{school}/fees/payments` | validates amount ≤ remaining; creates `Payment` (cash/bank/jazzcash/easypaisa); recalculates `paid_amount` and status (`unpaid`/`partial`/`paid`) |

#### Examinations & Results
- `GET/POST /{school}/exams`, create form — exam name, type (`quiz`, `mid_term`, `final_term`, `annual`, `other`),
  class, date range; attached to the active session.
- `GET/POST /{school}/exams/{exam}/schedules` — subject, section, date/time, total/passing marks, room.
- `GET /{school}/exams/schedules/{schedule}/marks` — entry sheet for students in that section.
- `POST .../marks` — upsert obtained marks, absent flag, remarks.
- `POST .../publish` — sets `is_published = true` for the whole schedule (visible to students/parents).
- Grade accessor on `StudentMark`: A+ ≥ 90 %, A ≥ 80 %, B ≥ 70 %, C ≥ 60 %, D ≥ 50 %, else F.

#### Complaints
`GET/POST /{school}/complaints`, `POST .../{complaint}/resolve`, `POST .../{complaint}/status`.
Types: academic, behavioral, facility, staff, other. Statuses: pending, in_progress, resolved, rejected.
Resolving stores resolution, resolver and timestamp.

#### Meetings
`GET /{school}/meetings`, create form, `POST` (title, date/time, duration, venue, type, participants),
`POST .../{meeting}/status` (scheduled/completed/cancelled).
Types: parent_teacher, staff, general, emergency. Participants stored with status `invited` by default.

#### Inventory
`GET/POST /{school}/inventory`, `POST /{school}/inventory/transaction`,
`GET/POST /{school}/inventory/categories`.
- Items: name, code, category, quantity, minimum quantity, unit price, unit.
- Stock status auto-derived (`available` / `low_stock` / `out_of_stock`).
- Transactions: `in` (increment), `out` (decrement), `adjustment` (set exact quantity); records user and date.

#### AI Question Bank & Paper Generator

| Step | Route | Behaviour |
|---|---|---|
| Bank list | `GET /{school}/question-bank` | counts of MCQ/short/long per bank |
| Create | `GET /{school}/question-bank/create` | class, subject, title, chapter, difficulty, language, counts, image upload (1–10) |
| OCR + generate | `POST /{school}/question-bank/process-image` | stores images on `public` disk, Tesseract OCR (`eng`/`urd`/`ara`, RTL preprocessing), AI prompt built from extracted text; results held in session |
| Review | `GET /{school}/question-bank/review` | edit generated questions before saving |
| Save | `POST /{school}/question-bank/save-questions` | creates `QuestionBank` + `Question` rows (approved) |
| View/delete bank | `GET/DELETE /{school}/question-bank/{bank}` | |
| Papers list | `GET /{school}/question-bank/papers/list` | |
| Generate form | `GET /{school}/question-bank/papers/generate` | filter by class → subject → banks |
| Preview | `POST /{school}/question-bank/papers/preview` | random selection from one or more banks, marks computed |
| Save paper | `POST /{school}/question-bank/papers/save` | `ExamPaper` + ordered `ExamPaperQuestion` rows |
| Print | `GET /{school}/question-bank/papers/{paper}/print` | printable paper grouped into MCQ / short / long |

AI details (`AIQuestionService`):
- Strict prompt: questions only from supplied text, exact counts, JSON-only output.
- Markdown fences, trailing commas and broken JSON are repaired; individual JSON objects are extracted
  as a last resort (important for Urdu/Arabic text).
- Falls back to demo questions if the provider fails.

#### Reports
`GET /{school}/reports/income`, `/expense`, `/income-vs-expense`, `/payroll`.
Date range from `period` (`weekly`, `monthly`, `biannual`, `annual`) or explicit `from`/`to`.
- Income — payments with voucher/student, total and monthly grouping.
- Expense — expenses with category, total and per-category grouping.
- Income vs expense — totals, profit and monthly breakdown loop.
- Payroll — teacher payrolls + staff salaries for a month, with totals.

> There is **no expense CRUD UI/route**; `expenses` must be populated directly or by future code.

---

### 8.4 Teacher Portal (`/{school}/teacher-portal`)

Role-gated by `role:teacher`. The teacher profile is resolved by `teachers.user_id`, with an email fallback.

| Page | Route | Content |
|---|---|---|
| Dashboard | `/dashboard` | today's attendance, assigned subjects, latest payroll, count of exam schedules with no marks, next 5 exams |
| My Attendance | `/attendance` | monthly list + present/absent/leave/total-minutes stats |
| My Payroll | `/payroll` | payroll history (12/page) |
| My Subjects | `/subjects` | assignments with class, section, session |
| Exam Schedule | `/exam-schedule` | upcoming schedules for assigned sections |
| Enter Marks | `/marks/{schedule}/enter`, `POST .../save` | only if the teacher is assigned to that section + subject |
| Parent Remarks | `/remarks`, `POST /remarks/{remark}/respond` | remarks for subjects the teacher teaches; teacher response saved |

Shared: `GET/PUT /{school}/change-password` (current password verification + confirmed new password).

---

### 8.5 Parent Portal (`/{school}/parent`)

Role-gated by `role:parent`. Children are resolved via `students.parent_user_id = auth id`.
Every student-specific request is validated to ensure the child belongs to the parent.

| Page | Route | Content |
|---|---|---|
| Dashboard | `/dashboard` | children, pending fee count, next 3 parent-teacher meetings |
| Results | `/results?student_id=` | published marks only |
| Fees | `/fees?student_id=` | vouchers with items and payments (10/page) |
| Exam schedule | `/exam-schedule?student_id=` | upcoming schedules for the child's current section |
| Complaints | `/complaints`, `POST /complaints` | own complaints + submit |
| Meetings | `/meetings` | meetings where invited or type `parent_teacher` |
| Submit remark | `POST /remarks` | remark on a subject for their own child |

---

### 8.6 Student Portal (`/{school}/student`)

Role-gated by `role:student`. Student profile resolved via `students.user_id`.

| Page | Route | Content |
|---|---|---|
| Dashboard | `/dashboard` | pending fees, 5 latest published marks |
| Results | `/results` | published marks + existing recheck status |
| Request recheck | `POST /recheck` | one request per mark, reason ≥ 20 chars |
| Exam schedule | `/exam-schedule` | upcoming schedules for current section |
| Attendance | `/attendance` | 30/page history + present/absent/leave totals |
| Fees | `/fees` | own vouchers, items and payments |

---

### 8.7 Background Jobs, Mail & Scheduling

**Scheduler** (`routes/console.php`):
```php
Schedule::command('fees:send-vouchers')->dailyAt('08:00');
```

**`fees:send-vouchers`**:
- For each active school where `fee_voucher_day == today`:
- Bind that school, select current-month/current-year vouchers with status ≠ `paid`,
- Queue `FeeVoucherMail` to each student with an email.

**Mailables**
| Mailable | View | Used by |
|---|---|---|
| `WelcomeCredentialsMail` | `emails/welcome_credentials` | `CredentialService::sendCredentials` — schools, users, students, parents, teachers |
| `FeeVoucherMail` | `emails/fee_voucher` | voucher send route + scheduled command |

`CredentialService` generates a readable 10-character password (`Str::password`, no symbols) and
logs (instead of throwing) on mail failure.

Other email views exist (`reset-password`, `verify-email`, `final_form_pdf`) for related flows.

---

### 8.8 Legacy JSON API (`/api`)

No authentication, no school header and no versioning. These are earlier prototypes, not used by the Blade UI.

| Method | Endpoint | Controller |
|---|---|---|
| GET | `/api/students` | `StudentController@index` (paginated 10, optional `search`) |
| GET | `/api/students/{id}` | full student + enrolment relations |
| POST | `/api/students` | create student + current enrollment in a transaction |
| POST | `/api/students/{id}/promote` | deactivate old enrollment, create new |
| POST | `/api/students/bulk-promote` | promote all current students of a class |
| GET/POST | `/api/fee-structures` | list (optional class filter) / create |
| POST | `/api/fee-vouchers/generate` | create voucher from class fee structures |
| POST | `/api/payments` | record payment and update voucher status |

`StudentService` (create/all) exists but is not used by these controllers.

---

## 9. Database Schema

32 migrations. All tables use InnoDB-style FK constraints; most main tables use soft deletes.

### 9.1 Authentication, Permissions & Infrastructure

| Table | Key columns |
|---|---|
| `users` | id, school_id (FK, nullable), name, email (unique), email_verification_token, email_verified_at, age, phone, cnic, postal_code, password, is_active, remember_token, timestamps, softDeletes |
| `password_reset_tokens` | email (PK), token, created_at |
| `password_resets` | email, token, created_at (used by the custom reset flow) |
| `sessions` | id (PK), user_id, ip_address, user_agent, payload, last_activity |
| `cache`, `cache_locks` | Laravel cache tables |
| `jobs`, `job_batches`, `failed_jobs` | queue infrastructure |
| `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions` | Spatie permission tables (with soft deletes) |

### 9.2 Tenancy & Academic Structure

| Table | Key columns |
|---|---|
| `schools` | name, slug (unique), email, phone, address, is_active, fee_voucher_day, sms_api_key, logo, description, timestamps, softDeletes |
| `school_sessions` | school_id, name, start_date, end_date, status (`upcoming` default; active/inactive/exam/completed in UI) |
| `school_classes` | school_session_id, school_id, name, code |
| `sections` | school_class_id, school_id, name |
| `subjects` | school_id, school_class_id (nullable), name |
| `subject_assignments` | school_id, school_session_id, school_class_id, section_id, subject_id, teacher_id |

### 9.3 Students

| Table | Key columns |
|---|---|
| `students` | school_id, user_id, parent_user_id, name, email, phone, dob, gender, is_active, roll_number, address, guardian_name, guardian_phone, photo |
| `student_enrollments` | student_id, school_id, school_session_id, school_class_id, section_id, is_current, is_class_monitor |
| `student_attendances` | school_id, student_id, school_session_id, section_id, date, status (`present/absent/leave/late`), remarks; unique `(student_id, date)` |

### 9.4 Teachers & Staff

| Table | Key columns |
|---|---|
| `teachers` | school_id, user_id, name, email, phone, salary, daily_required_minutes, is_active, address, qualification, photo, joining_date |
| `teacher_attendances` | teacher_id, school_id, school_session_id, date, check_in, check_out, working_minutes, status (`present/absent/leave`); unique `(teacher_id, date)` |
| `teacher_payrolls` | teacher_id, school_id, school_session_id, month, year, total_minutes, gross_salary, deduction, net_salary, required_minutes, short_minutes; unique `(teacher, month, year)` |
| `staff` | school_id, user_id, name, email, phone, designation, salary, joining_date, is_active |
| `staff_salaries` | school_id, staff_id, month, year, basic_salary, allowances, deductions, net_salary, status (`pending/paid`), paid_date, notes; unique `(staff, month, year)` |

### 9.5 Fees & Payments

| Table | Key columns |
|---|---|
| `fee_types` | name, school_id; unique `(name, school_id)` |
| `fee_structures` | school_id, school_class_id, name, fee_type_id, amount; unique `(class, fee_type, school)` |
| `fee_vouchers` | school_id, student_id, school_session_id, school_class_id, month, year, total_amount, paid_amount, due_date, status (`unpaid/partial/paid`); unique `(student, session, month, year)` |
| `fee_voucher_items` | fee_voucher_id, title, total_amount (renamed from `amount`) |
| `payments` | fee_voucher_id, school_id, amount, method, transaction_id, paid_at |

### 9.6 Expenses

| Table | Key columns |
|---|---|
| `expense_categories` | name, school_id |
| `expenses` | school_id, title, amount, date, description, expense_category_id |

### 9.7 Exams & Results

| Table | Key columns |
|---|---|
| `exams` | school_id, school_session_id, school_class_id, name, type (`quiz/mid_term/final_term/annual/other`), start_date, end_date, status (`scheduled/ongoing/completed/cancelled`), description |
| `exam_schedules` | school_id, exam_id, subject_id, section_id, exam_date, start_time, end_time, total_marks, passing_marks, room |
| `student_marks` | school_id, exam_schedule_id, student_id, obtained_marks, is_absent, remarks, is_published; unique `(schedule, student)` |
| `recheck_requests` | school_id, student_id, student_marks_id, reason, status (`pending/approved/rejected/completed`), admin_remarks, revised_marks |

### 9.8 Communication

| Table | Key columns |
|---|---|
| `complaints` | school_id, user_id, subject, description, type, status, resolution, resolved_by, resolved_at |
| `meeting_schedules` | school_id, scheduled_by, title, description, meeting_date, duration_minutes, venue, type, status |
| `meeting_participants` | meeting_schedule_id, user_id, status (`invited/confirmed/declined/attended`) |
| `course_remarks` | school_id, subject_id, student_id, user_id (parent), remark, type (`positive/negative/suggestion/query`), teacher_response |

### 9.9 Inventory

| Table | Key columns |
|---|---|
| `inventory_categories` | school_id, name, description |
| `inventory_items` | school_id, inventory_category_id, name, code, description, quantity, min_quantity, unit_price, unit, status (`available/low_stock/out_of_stock`) |
| `inventory_transactions` | school_id, inventory_item_id, user_id, type (`in/out/adjustment`), quantity, unit_price, notes, transaction_date |

### 9.10 AI Question Bank & Papers

| Table | Key columns |
|---|---|
| `question_banks` | school_id, subject_id, school_class_id, created_by, title, chapter, difficulty (`easy/medium/hard`), language (english/urdu/arabic), source_image, extracted_text |
| `questions` | school_id, question_bank_id, type (`mcq/short/long`), question_text, option_a–d, correct_answer, answer_hint, marks, difficulty, is_approved |
| `exam_papers` | school_id, subject_id, school_class_id, created_by, title, language, total_marks, duration_minutes, mcq/short/long counts and marks, exam_date, instructions |
| `exam_paper_questions` | exam_paper_id, question_id, order, marks (pivot, no timestamps) |

### 9.11 Per-School Custom Roles

| Table | Key columns |
|---|---|
| `school_custom_roles` | school_id, name, slug, description; unique `(school_id, slug)` |
| `school_custom_role_permissions` | school_custom_role_id, permission; unique `(role, permission)` |
| `school_custom_role_users` | school_custom_role_id, user_id; unique `(role, user)` |

---

## 10. Models & Key Relationships

| Model | Notable relationships / behaviour |
|---|---|
| `User` | school, Spatie roles/permissions, student, teacher, staffMember, complaints, meetings, schoolCustomRoles; `hasPermissionTo()` merges Spatie + custom roles; soft deletes |
| `School` | sessions, classes, sections, students, teachers, staff, subjects, fee types/structures/vouchers, payments, expenses, users, exams, complaints, meetings, inventory; `activeSession()`, `currentSession()` |
| `SchoolSession` | school, classes, enrollments, exams, payrolls, attendances |
| `SchoolClass` | session, sections, enrollments, fee structures, subject assignments, exams, fee vouchers |
| `Section` | class, enrollments, assignments, exam schedules, attendances, students (hasManyThrough) |
| `Subject` | class, assignments, exam schedules, remarks, teachers (belongsToMany) |
| `SubjectAssignment` | session, class, section, subject, teacher (+ aliases `class`, `session2`) |
| `Student` | school, user, parentUser, enrollments, vouchers, marks, attendances, recheckRequests, `currentEnrollment()` |
| `StudentEnrollment` | student, school, session, class, section (+ aliases) |
| `StudentAttendance` | student, section |
| `Teacher` | school, user, assignments, attendances, payrolls, subjects (belongsToMany), `latestPayroll()` |
| `TeacherAttendance` | teacher, school, session |
| `TeacherPayroll` | teacher, school, session |
| `Staff` / `StaffSalary` | user / salaries / staff |
| `FeeType`, `FeeStructure` | structures / class, fee type (with aliases) |
| `FeeVoucher` | student, school, session, class, items, payments; `remaining` accessor |
| `FeeVoucherItem` | voucher |
| `Payment` | feeVoucher (alias `voucher`), school |
| `Expense`, `ExpenseCategory` | category / expenses |
| `Exam`, `ExamSchedule`, `StudentMark`, `RecheckRequest` | sessions/classes/schedules/marks; `grade` accessor |
| `Complaint` | user, resolver |
| `MeetingSchedule`, `MeetingParticipant` | organizer, participants / meeting, user |
| `CourseRemark` | subject, student, user |
| `InventoryItem`, `InventoryCategory`, `InventoryTransaction` | category, transactions; `updateStatus()` |
| `QuestionBank`, `Question`, `ExamPaper`, `ExamPaperQuestion` | bank questions / paper questions ordered by pivot; `mcqs()`, `shorts()`, `longs()` |
| `SchoolCustomRole`, `SchoolCustomRolePermission` | permissions, users; `permissionList()`, `syncPermissionList()` |
| `Role` | Custom, non-Spatie legacy role model (not used by the permission system) |

---

## 11. Core Workflows End-to-End

### 11.1 Creating a school
```
Super Admin → /admin/schools/create
  → School row created
  → Principal User created with random password + `principal` role
  → WelcomeCredentialsMail emailed
  → Principal logs in at /admin/login → redirected to /{school}/dashboard
```

### 11.2 Student admission & first login
```
Principal → /{school}/students/create
  → (optional) Student user + role student
  → Student row + current enrollment
  → (optional) Parent user + role parent, linked via parent_user_id
  → Credentials emailed to student and parent
  → Student logs in at /login → /{school}/student/dashboard
  → Parent logs in at /login → /{school}/parent/dashboard
```

### 11.3 Monthly fee cycle
```
Fee structures per class (once)
  → Generate vouchers for month/year (active students with current enrollment)
  → Send vouchers by email (manual or scheduled on school's fee_voucher_day at 08:00)
  → Accountant collects payment (cash/bank/JazzCash/EasyPaisa)
  → Voucher status auto-updates unpaid → partial → paid
  → Parent/student views voucher + payments in portal
  → Income report and dashboard reflect payments
```

### 11.4 Teacher attendance → payroll
```
Principal/Staff marks check-in / check-out (or absent)
  → teacher_attendances accumulates working_minutes
  → Generate payroll for month/year
  → gross = minutes × per-minute rate; shortfall deducted
  → Teacher views payslip history in teacher portal
  → Payroll report aggregates teacher payrolls + staff salaries
```

### 11.5 Exam → result → recheck
```
Create exam (session + class)
  → Add schedule per subject/section (date, time, total/passing marks)
  → Principal enters marks OR assigned teacher enters marks
  → Publish schedule → is_published = true
  → Student/Parent sees result (grade computed)
  → Student requests recheck (one per mark)
  → (No approval UI yet for recheck requests)
```

### 11.6 AI paper generation
```
Upload 1–10 photos of book pages
  → Tesseract OCR extracts text (English/Urdu/Arabic)
  → AI provider generates exact numbers of MCQ/short/long questions as JSON
  → Principal reviews/edits in the browser
  → Save into a question bank
  → Generate paper: choose class → subject → one or more banks + counts/marks
  → Random selection preview → save paper → print
```

---

## 12. Configuration Reference

| Area | Keys |
|---|---|
| App | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_URL` |
| Database | `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` |
| Drivers | `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database` |
| Mail | `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` |
| AI | `AI_PROVIDER`, `GROQ_API_KEY`, `GROQ_MODEL`, `OLLAMA_HOST`, `OLLAMA_MODEL`, `OLLAMA_VISION_MODEL`, `GEMINI_API_KEY`, `GEMINI_MODEL` |
| Permissions | `config/permission.php` (Spatie cache/table names) |

Filesystem: question-bank images are stored on the `public` disk (`storage/app/public/question-banks`),
so `php artisan storage:link` is required if those images are ever served directly.

---

## 13. Route Namespaces Quick Reference

| Namespace | Example name | Example URI |
|---|---|---|
| `admin.*` | `admin.dashboard`, `admin.users`, `admin.schools.index` | `/admin/dashboard` |
| `school.*` | `school.students.index`, `school.fees.vouchers` | `/{school}/students` |
| `teacher.*` | `teacher.dashboard`, `teacher.marks.enter` | `/{school}/teacher-portal/dashboard` |
| `parent.*` | `parent.results`, `parent.fees` | `/{school}/parent/results` |
| `student.*` | `student.attendance`, `student.recheck` | `/{school}/student/attendance` |
| `portal.*` | `portal.change-password` | `/{school}/change-password` |
| `user.*` | `user.dashboard`, `user.profile` | `/user/dashboard` |
| Auth | `login`, `logout`, `password.request`, `password.update` | `/login`, `/forgot-password` |

---

## 14. Observations, Gaps & Recommended Fixes

These are things found while reading the code. They are recorded for maintainers, not as a judgement of intent.

### High priority

1. **`SetSchoolForTesting` is registered globally** (`bootstrap/app.php`). On *every* request where no school is bound it binds `School::first()`. That means tenant-scoped queries on non-school pages (e.g. `/admin`, `/api`, `/login`) silently scope to the first school. It should be restricted to the `testing` environment (or removed) and tenant resolution should happen only in `IdentifySchool`.

2. **School console routes are not role/permission protected.** The entire `{school}` group uses only `identify.school` + `auth`. Any authenticated user can open another role's console URL (for example a teacher visiting `/{school}/users` or `/{school}/custom-roles`) and the controllers do not check roles. Navigation is permission-gated only in Blade (`@can`), which hides links but does not enforce access. Add `role:admin,principal,staff,manager` (or permission middleware) to the school group and per-module checks.

3. **Legacy `/api/*` routes are completely unauthenticated** and expose student creation/promotion, fees and payments. Either remove them or wrap them in `auth:sanctum` + tenant middleware.

4. **Missing/broken admin routes:**
   - `GET /admin/statistics` points to `AdminDashboardController@statistics`, which does not exist.
   - `GET /admin/roles` and `GET /admin/settings` render views that do not exist (`admin.roles.index`, `admin.settings`), and their names are actually `admin.admin.roles` / `admin.admin.settings` because of the double `admin.` name prefix. They are not linked from the sidebar.

5. **`routes/admin/PrincipalUsers.web.php` is dead code** — never required anywhere.

### Medium priority

6. **No expense management module.** `expenses`/`expense_categories` tables and report/summary queries exist, but there is no create/edit/list UI or route. Expenses can only come from direct DB writes or seeders.

7. **Concurrency in fee collection.** `collectPayment` reads the voucher, validates and writes without a transaction or row lock; two simultaneous payments could both pass the remaining-balance check. Wrap in `DB::transaction` + `lockForUpdate()` and update atomically.

8. **Fee voucher emails only go to students**, never parents, and the manual send is synchronous (can time out on large schools). The scheduled command queues them correctly.

9. **Recheck requests have no admin/principal workflow.** Students can submit them, but there is no screen to approve/reject or set revised marks even though the schema/status fields exist.

10. **No "paid" concept for teacher payroll.** `teacher_payrolls` stores only calculated amounts; there is no payment status/date. Staff salaries have `status`/`paid_date`.

11. **`User::hasPermissionTo()` swallows every exception** and falls back to custom roles. While practical, it can mask configuration errors (missing permission, wrong guard).

12. **`ExamController@schedules` uses `Subject::all()`** (all subjects in the school) rather than only the exam class's subjects, so the schedule dropdown can show unrelated subjects.

13. **`StudentController@update` does not update email/roll number**, and no email uniqueness validation on update.

14. **School list only shows schools that have a principal** (`whereHas('users.roles', principal)`). A school whose principal was deleted disappears from the super-admin list even though it still exists.

15. **Session uniqueness not enforced.** Multiple sessions can be `active`; `currentSession()`/`activeSession()` return arbitrary first matches.

### Low priority / hygiene

16. **README is stale** (custom auth system, wrong credentials). Use this document plus an updated README.
17. **No meaningful automated tests** — only the default Example tests.
18. **`.env` has a duplicate `GROQ_API_KEY` line** and `APP_NAME=Laravel`; set a proper application name.
19. **Two password-reset tables** (`password_reset_tokens` from Laravel + custom `password_resets`); only the latter is used. Clean up the unused one or migrate the flow.
20. **Unused middleware aliases** (`admin.auth`, `user.auth`, `permission`, `guest.custom`) and the unused custom `Role` model.
21. **Email verification is half-implemented** — the route/view exist, but no token is ever generated or sent.
22. **`SchoolStudentController@setClassMonitor`** resets the monitor flag for the entire section, which is correct, but does not verify the target student is in that section explicitly.
23. **`SendFeeVouchers` command calls `queue()`**, so it needs a running queue worker in production; the manual route uses `send()`.
24. **No rate limiting / CAPTCHA** on either login form.
25. **Soft-deleted records and unique constraints** can block re-creating the same email/slug/roll number until purged.

---

## 15. Module → File Index

| Module | Controllers | Views |
|---|---|---|
| Auth (users) | `User/Auth/AuthController`, `ResetPasswordController` | `user/auth/*` |
| Super Admin | `Admin/AdminLoginController`, `AdminDashboardController`, `SchoolController`, `UserController` | `admin/*` |
| School dashboard | `School/SchoolDashboardController` | `school/dashboard.blade.php` |
| Sessions | `School/SessionController` | `school/sessions/*` |
| Classes/Sections | `School/ClassController` | `school/classes/*` |
| Subjects | `School/SubjectController` | `school/subjects/*` |
| Students | `School/SchoolStudentController` | `school/students/*` |
| Teachers | `School/TeacherController` | `school/teachers/*` |
| Attendance | `School/AttendanceController` | `school/attendance/*` |
| Payroll | `School/PayrollController` | `school/payroll/*` |
| Staff & salaries | `School/StaffController` | `school/staff/*` |
| Fees | `School/FeeManagementController` | `school/fees/*` |
| Exams | `School/ExamController` | `school/exams/*` |
| Complaints | `School/ComplaintController` | `school/complaints/*` |
| Meetings | `School/MeetingController` | `school/meetings/*` |
| Inventory | `School/InventoryController` | `school/inventory/*` |
| Question bank & papers | `School/QuestionBankController`, `Services/AIQuestionService` | `school/question_bank/**` |
| Reports | `School/ReportController` | `school/reports/*` |
| Custom roles | `School/CustomRoleController` | `school/custom_roles/*` |
| Teacher portal | `Portal/TeacherPortalController` | `portal/teacher/*` |
| Parent portal | `Portal/ParentPortalController` | `portal/parent/*` |
| Student portal | `Portal/StudentPortalController` | `portal/student/*` |
| Change password | `Portal/ChangePasswordController` | `portal/change_password.blade.php` |
| Profile | `User/ProfileController` | `user/profile/index.blade.php` |
| Mail | `Mail/WelcomeCredentialsMail`, `Mail/FeeVoucherMail` | `emails/*` |
| Legacy API | `StudentController`, `FeeStructureController`, `FeeVoucherController`, `PaymentController` | — |

---

## 16. Key Takeaways

- The domain is **tenant-per-school**, enforced mainly through the `BelongsToSchool` trait + `SchoolScope` and the `school` service-container binding.
- **One login page per audience**: `/admin/login` for admin/principal, `/login` for teacher/staff/student/parent, then role-based redirect to the right portal.
- **Principals are the power users** inside a school: they get every gate, manage users/custom roles, and operate all academic, HR, fee, exam and reporting modules.
- The most distinctive feature is the **OCR + AI question bank / paper generator**, supporting English, Urdu and Arabic with reusable question banks and randomized paper assembly.
- The most important maintainability work is **hardening route authorization** (school console + API) and **removing the global first-school fallback** before this is deployed with more than one real school.

---

*Generated from a full source review of the repository (routes, controllers, models, middleware, migrations, seeders, services, views and configuration).*
