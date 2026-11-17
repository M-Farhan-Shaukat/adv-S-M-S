# Adv-S-M-S — Advanced School Management System
## Project Overview

**Last Updated:** November 2026
**Framework:** Laravel 12 / PHP 8.2+
**Database:** MySQL
**Frontend:** Blade + Bootstrap 5.3
**AI Provider:** Groq (`openai/gpt-oss-120b`) with Ollama fallback

---

## Project Size

| Metric | Count |
|--------|-------|
| PHP Lines of Code | ~9,000 |
| Blade Lines of Code | ~15,500 |
| Controllers | 37 |
| Models | 44 |
| Database Tables | 58 |
| Routes | 215 |
| Blade Views | 105 |
| Migrations | 38 |
| AI Tool Classes | 8 (20 tools) |

---

## Architecture

```
Multi-tenant SaaS — ek Laravel installation, multiple schools
Each school: /{school-slug}/... URL structure
```

**User Portals:**
- Super Admin (`/admin/*`)
- School Staff Console (`/{school}/*`)
- Teacher Portal (`/{school}/teacher-portal/*`)
- Parent Portal (`/{school}/parent/*`)
- Student Portal (`/{school}/student/*`)

**Login:** Single unified login page (`/login`) — role-based automatic redirect

---

## Module 1: Authentication & User Management

**Status: ✅ Complete**

### Kya karta hai:
- Ek hi login page sab roles ke liye
- Login ke baad role dekh ke automatically sahi dashboard pe redirect
- Password forgot/reset (email link)
- Email verification support
- Remember me functionality
- Account active/inactive check
- School active/inactive check

### Roles:
| Role | Login Redirect |
|------|---------------|
| Admin | `/admin/dashboard` |
| Principal | `/{school}/dashboard` |
| Manager/Staff | `/{school}/dashboard` |
| Teacher | `/{school}/teacher-portal/dashboard` |
| Parent | `/{school}/parent/dashboard` |
| Student | `/{school}/student/dashboard` |

### Files:
- `app/Http/Controllers/User/Auth/AuthController.php`
- `app/Http/Controllers/Admin/AdminLoginController.php`
- `resources/views/user/auth/login.blade.php`

---

## Module 2: Super Admin Console

**Status: ✅ Complete**

### Kya karta hai:
- Naye schools create karo — principal automatically create hota hai, email bhi jata hai
- Schools list dekho (active/inactive)
- School edit karo (naam, contact, address, fee voucher day)
- School activate/deactivate karo
- School delete karo (soft delete)
- Tamam users manage karo (create, edit, role assign, status toggle)
- Dashboard pe school statistics, charts, complaint/meeting summary

### Files:
- `app/Http/Controllers/Admin/SchoolController.php`
- `app/Http/Controllers/Admin/UserController.php`
- `app/Http/Controllers/Admin/AdminDashboardController.php`
- `resources/views/admin/`

---

## Module 3: School Setup & Configuration

**Status: ✅ Complete**

### Kya karta hai:

**Academic Sessions:**
- Session create karo (naam, start/end date)
- Status manage karo (upcoming, active, exam, completed)
- Current session system-wide use hota hai

**Classes & Sections:**
- Har session ke liye classes banao (Grade 1, Grade 2, etc.)
- Har class ke liye sections banao (A, B, C)

**Subjects & Teacher Assignment:**
- Subjects create karo per class
- Teacher assign karo per subject per section per session
- Re-assign karne pe automatically update hota hai

### Files:
- `app/Http/Controllers/School/SessionController.php`
- `app/Http/Controllers/School/ClassController.php`
- `app/Http/Controllers/School/SubjectController.php`

---

## Module 4: Student Management

**Status: ✅ Complete**

### Kya karta hai:
- Student admit karo — ek transaction mein student, enrollment, user account, parent account sab ban jata hai
- Student user aur parent user ke credentials automatically email hote hain
- Class promote karo (ek class se agla class)
- Bulk promotion — poori class ek saath
- Class monitor set karo
- Student activate/deactivate
- Search/filter by class, section, status
- Student profile — guardian info, photo, roll number, address

### Files:
- `app/Http/Controllers/School/SchoolStudentController.php`
- `app/Models/Student.php`
- `app/Models/StudentEnrollment.php`

---

## Module 5: Teacher Management

**Status: ✅ Complete**

### Kya karta hai:
- Teacher create karo — user account automatically banta hai, credentials email hote hain
- Teacher profile — salary, daily required minutes, qualification, joining date, photo
- Teacher activate/deactivate
- Subject assignments track karo

### Files:
- `app/Http/Controllers/School/TeacherController.php`
- `app/Models/Teacher.php`

---

## Module 6: Attendance Management

**Status: ✅ Complete**

### Student Attendance:
- Section aur date select karo
- Har student ke liye: Present / Absent / Leave / Late mark karo
- Bulk save ek saath
- Duplicate prevention (ek student ek din ek record)

### Teacher Attendance:
- Check-in time record karo
- Check-out time record karo (working minutes auto-calculate)
- Mark absent
- Kisi bhi date ki attendance dekho

### New Fields (Added):
- `check_in_at`, `check_out_at` for student attendance
- `expected_check_in_at`, `expected_check_out_at`
- `is_late`, `is_early_departure`
- `recorded_by`

### Files:
- `app/Http/Controllers/School/AttendanceController.php`
- `app/Models/StudentAttendance.php`
- `app/Models/TeacherAttendance.php`

---

## Module 7: Fee Management

**Status: ✅ Complete**

### Kya karta hai:

**Fee Types & Structures:**
- Fee types define karo (Tuition, Admission, Exam, Transport)
- Har class ke liye fee structure set karo with amounts

**Voucher Generation:**
- Active students ke liye automatically vouchers generate karo
- Month/year filter
- Specific class ke liye bhi generate kar sako
- Duplicate prevention

**Payment Collection:**
- Payment methods: Cash, Bank Transfer, JazzCash, EasyPaisa
- Amount validate karo — remaining balance se zyada nahi ho sakta
- Voucher status auto-update: unpaid → partial → paid

**Fee Voucher Email:**
- Monthly vouchers email karo — manually ya scheduled (daily 8 AM)
- Scheduler school ke `fee_voucher_day` setting pe chalti hai

### Files:
- `app/Http/Controllers/School/FeeManagementController.php`
- `app/Models/FeeVoucher.php`
- `app/Models/Payment.php`

---

## Module 8: Teacher Payroll

**Status: ✅ Complete**

### Kya karta hai:
- Month/year ke liye payroll generate karo
- Calculation formula:
  ```
  total_minutes     = us mahine ki total working minutes
  required_minutes  = working_days × daily_required_minutes
  short_minutes     = max(0, required - total)
  per_minute_rate   = salary ÷ (26 × daily_required_minutes)
  gross_salary      = total_minutes × per_minute_rate
  deduction         = short_minutes × per_minute_rate
  net_salary        = gross_salary - deduction
  ```
- Already generated teachers skip hote hain

### Payment Tracking (New):
- `payment_status`: pending / paid
- `paid_date`, `payment_reference`, `payment_notes`
- "Mark as Paid" button

### Files:
- `app/Http/Controllers/School/PayrollController.php`
- `app/Models/TeacherPayroll.php`

---

## Module 9: Staff & Salaries

**Status: ✅ Complete**

### Kya karta hai:
- Staff members manage karo (designation, salary, joining date)
- Monthly salaries generate karo
- Salary mark as paid (with date)
- Staff user accounts create karo

### Files:
- `app/Http/Controllers/School/StaffController.php`
- `app/Models/Staff.php`
- `app/Models/StaffSalary.php`

---

## Module 10: Examinations & Results

**Status: ✅ Complete**

### Kya karta hai:
- Exams create karo (Quiz, Mid Term, Final Term, Annual)
- Exam schedule banao per subject per section (date, time, room, marks)
- Marks enter karo — principal ya assigned teacher
- Marks publish karo — sirf published marks students/parents ko dikhte hain
- Grade system: A+ (≥90%), A (≥80%), B (≥70%), C (≥60%), D (≥50%), F (<50%)

### Recheck Request Workflow (New):
- Student recheck request karta hai reason ke saath
- Principal approve karta hai — revised marks enter karo → marks automatically update
- Principal reject karta hai — reason mandatory

### Files:
- `app/Http/Controllers/School/ExamController.php`
- `app/Http/Controllers/School/RecheckRequestController.php`
- `app/Models/Exam.php`, `ExamSchedule.php`, `StudentMark.php`, `RecheckRequest.php`

---

## Module 11: Expense Management

**Status: ✅ Complete (New)**

### Kya karta hai:
- Expense categories banao
- Expenses record karo (title, amount, date, category, description)
- Expenses list filter karo by category aur date range
- Edit/delete expenses
- Financial reports mein automatically use hota hai

### Files:
- `app/Http/Controllers/School/ExpenseController.php`
- `app/Models/Expense.php`, `ExpenseCategory.php`
- `resources/views/school/expenses/`

---

## Module 12: Custom Roles & Permissions

**Status: ✅ Complete**

### Kya karta hai:
- Principal custom roles bana sakta hai (Vice Principal, Accountant, Librarian, etc.)
- Har role ko specific permissions assign karo (~70 available permissions)
- Users ko custom roles assign karo
- Custom role users school console access kar sakte hain

### Permissions Categories:
Students, Teachers, Staff, Classes, Subjects, Attendance, Payroll, Fees, Exams, Reports, Inventory, Expenses, Communication, Complaints, Meetings, Settings

### Files:
- `app/Http/Controllers/School/CustomRoleController.php`
- `app/Models/SchoolCustomRole.php`

---

## Module 13: Complaints & Meetings

**Status: ✅ Complete**

### Complaints:
- Types: Academic, Behavioral, Facility, Staff, Other
- Statuses: Pending, In Progress, Resolved, Rejected
- Resolve karo — resolution text, resolver track hota hai

### Meetings:
- Types: Parent-Teacher, Staff, General, Emergency
- Participants invite karo
- Status update: Scheduled → Completed / Cancelled
- Parents apne meetings dekh sakte hain

### Files:
- `app/Http/Controllers/School/ComplaintController.php`
- `app/Http/Controllers/School/MeetingController.php`

---

## Module 14: Inventory Management

**Status: ✅ Complete**

### Kya karta hai:
- Inventory categories banao
- Items manage karo (code, quantity, unit price, unit)
- Stock status auto-calculate: Available / Low Stock / Out of Stock
- Transactions record karo: In (add stock) / Out (use stock) / Adjustment (set exact)

### Files:
- `app/Http/Controllers/School/InventoryController.php`
- `app/Models/InventoryItem.php`

---

## Module 15: Financial Reports

**Status: ✅ Complete**

### Kya karta hai:
- Income Report — payments with student/voucher details
- Expense Report — expenses with category breakdown
- P&L Report — income vs expense comparison with monthly chart
- Payroll Report — teacher payrolls + staff salaries

### Date Filters:
Weekly, Monthly, Bi-annual, Annual, ya custom date range

### Files:
- `app/Http/Controllers/School/ReportController.php`
- `resources/views/school/reports/`

---

## Module 16: AI Question Bank & Paper Generator

**Status: ✅ Complete**

### Kya karta hai:
1. Book pages ki photos upload karo (1-10 images)
2. Tesseract OCR — text extract karo (English, Urdu, Arabic support)
3. AI (Groq/Ollama/Gemini) — exact MCQ/Short/Long questions generate karo
4. Questions review karo browser mein — edit karo
5. Question bank mein save karo
6. Exam paper generate karo — class → subject → banks select karo
7. Random questions select karo with marks
8. Paper print karo — MCQ / Short / Long grouped

### Files:
- `app/Http/Controllers/School/QuestionBankController.php`
- `app/Services/AIQuestionService.php`
- `app/Models/QuestionBank.php`, `Question.php`, `ExamPaper.php`

---

## Module 17: AI School Assistant (Chat)

**Status: ✅ Complete (New)**

### Kya karta hai:
- Natural language mein school data poocho
- General conversation bhi kar sako
- 20 read-only tools — real database data return karta hai
- Follow-up questions understand karta hai
- Conversation history save hoti hai
- PDF aur CSV (Excel) export

### Available Queries:
- Student list, details, stats
- Attendance — present/absent/late/leave/summary
- Fee — unpaid, partial, history, collection, outstanding
- Academic — results, student progress, class performance
- Teacher attendance, payroll, staff salaries
- Income/expense reports
- Inventory report

### Technical:
- Groq API (`openai/gpt-oss-120b`) + Ollama fallback
- Tool-calling architecture — LLM ko direct DB access nahi
- Per-user, per-school conversation isolation
- Usage logging, audit trail
- Rate limit auto-retry

### Files:
- `app/Http/Controllers/School/AIChatController.php`
- `app/Services/AI/` (8 service files, 8 tool classes)
- `app/Models/AIConversation.php`, `AIMessage.php`, `AIToolExecution.php`, `AIUsageLog.php`
- `resources/views/school/ai/chat.blade.php`

---

## Module 18: Teacher Portal

**Status: ✅ Complete**

### Kya karta hai:
- Dashboard — today's attendance, assigned subjects, payroll, upcoming exams
- My Attendance — monthly history with stats
- My Payroll — payslip history
- My Subjects — class/section/session assignments
- Exam Schedule — upcoming exams
- Enter Marks — sirf assigned subjects ke marks enter kar sako
- Publish marks
- Parent Remarks — parents ke remarks dekho, respond karo
- Change Password

### Files:
- `app/Http/Controllers/Portal/TeacherPortalController.php`
- `resources/views/portal/teacher/`

---

## Module 19: Parent Portal

**Status: ✅ Complete**

### Kya karta hai:
- Dashboard — children, pending fees, upcoming meetings
- Results — published marks only (child ke)
- Fees — vouchers with payment history
- Exam Schedule — child ke upcoming exams
- Complaints — submit karo, apne complaints dekho
- Meetings — parent-teacher meetings
- Course Remarks — teacher ko remark bhejo child ke subject par

### Files:
- `app/Http/Controllers/Portal/ParentPortalController.php`
- `resources/views/portal/parent/`

---

## Module 20: Student Portal

**Status: ✅ Complete**

### Kya karta hai:
- Dashboard — pending fees, latest results
- Results — published marks + grade
- Recheck Request — submit karo with reason
- Exam Schedule — upcoming exams
- Attendance — apni history dekho
- Fees — apne vouchers aur payments

### Files:
- `app/Http/Controllers/Portal/StudentPortalController.php`
- `resources/views/portal/student/`

---

## Security Features

| Feature | Status |
|---------|--------|
| Role-based route middleware | ✅ Done |
| School tenant isolation (SchoolScope) | ✅ Done |
| SetSchoolForTesting — testing only | ✅ Done |
| Legacy API secured (auth:sanctum) | ✅ Done |
| AI tool authorization (can() checks) | ✅ Done |
| Cross-school conversation isolation | ✅ Done |
| LLM cannot access DB directly | ✅ Done |
| SQL/PHP/shell injection prevention | ✅ Done |
| Automated tests | ❌ Pending |

---

## Database Schema Summary

| Category | Tables |
|----------|--------|
| Auth & Users | users, roles, permissions, model_has_roles, model_has_permissions, role_has_permissions |
| Schools | schools, school_sessions, school_custom_roles, school_custom_role_permissions, school_custom_role_users |
| Academic | school_classes, sections, subjects, subject_assignments |
| Students | students, student_enrollments, student_attendances |
| Teachers | teachers, teacher_attendances, teacher_payrolls |
| Staff | staff, staff_salaries |
| Fees | fee_types, fee_structures, fee_vouchers, fee_voucher_items, payments |
| Finance | expenses, expense_categories |
| Exams | exams, exam_schedules, student_marks, recheck_requests |
| Communication | complaints, meeting_schedules, meeting_participants, course_remarks |
| Inventory | inventory_categories, inventory_items, inventory_transactions |
| AI Questions | question_banks, questions, exam_papers, exam_paper_questions |
| AI Chat | ai_conversations, ai_messages, ai_tool_executions, ai_usage_logs |
| Infrastructure | jobs, failed_jobs, job_batches, sessions, cache, cache_locks, migrations |

---

## Test Accounts (Seeded)

| Role | Email | Password | Login URL |
|------|-------|----------|-----------|
| Super Admin | admin@sms.com | Admin@123 | /login |
| Principal | principal@abcschool.com | Principal@123 | /login |
| Teacher | sara@abcschool.com | Teacher@123 | /login |
| Teacher | ali@abcschool.com | Teacher@123 | /login |
| Staff | staff@abcschool.com | Staff@123 | /login |
| Student | hamza@student.com | Student@123 | /login |
| Student | fatima@student.com | Student@123 | /login |
| Parent | imran@parent.com | Parent@123 | /login |
| Parent | sana@parent.com | Parent@123 | /login |

Demo School: **ABC School** | Slug: `abc-school`

---

## Completion Status

| Module | Status | Completion |
|--------|--------|-----------|
| 1. Authentication & Login | ✅ Complete | 100% |
| 2. Super Admin Console | ✅ Complete | 100% |
| 3. School Setup | ✅ Complete | 100% |
| 4. Student Management | ✅ Complete | 100% |
| 5. Teacher Management | ✅ Complete | 100% |
| 6. Attendance | ✅ Complete | 95% (early departure needs timing data) |
| 7. Fee Management | ✅ Complete | 100% |
| 8. Teacher Payroll | ✅ Complete | 100% |
| 9. Staff & Salaries | ✅ Complete | 100% |
| 10. Exams & Results | ✅ Complete | 100% |
| 11. Expense Management | ✅ Complete | 100% |
| 12. Custom Roles | ✅ Complete | 100% |
| 13. Complaints & Meetings | ✅ Complete | 100% |
| 14. Inventory | ✅ Complete | 100% |
| 15. Financial Reports | ✅ Complete | 100% |
| 16. AI Question Bank | ✅ Complete | 100% |
| 17. AI Chat Assistant | ✅ Complete | 95% (charts not done) |
| 18. Teacher Portal | ✅ Complete | 100% |
| 19. Parent Portal | ✅ Complete | 100% |
| 20. Student Portal | ✅ Complete | 100% |
| **Security** | ✅ Mostly Done | 90% |
| **Automated Tests** | ❌ Pending | 0% |

---

## Overall Project Completion: ~95%

**Remaining Work:**
1. **Automated Tests** — Tenant isolation, authorization, tool, report tests (Section 13 of requirement.md)
2. **Attendance Charts** — AI chat mein chart rendering
3. **Early Departure Tracking** — School timing policies configure karo (fields exist, UI nahi)
4. **WhatsApp Notifications** — Parents ko fee voucher, attendance alerts WhatsApp pe

---

## Running the Project

```bash
# Install
composer install
npm install && npm run build

# Environment
cp .env.example .env
php artisan key:generate

# Database
php artisan migrate --seed

# AI Keys (.env)
GROQ_API_KEY=your_groq_key
GROQ_MODEL=openai/gpt-oss-120b

# Run
php artisan serve
# → http://localhost:8000
# → Login: /login (all users)

# Queue (for email jobs)
php artisan queue:work

# Scheduler (for fee vouchers)
* * * * * php artisan schedule:run
```

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | Laravel 12, PHP 8.2+ |
| Database | MySQL |
| Frontend | Blade, Bootstrap 5.3, Bootstrap Icons |
| Auth | Laravel Session + Spatie Permission |
| AI Chat | Groq API (openai/gpt-oss-120b) + Ollama fallback |
| AI OCR | Tesseract OCR (eng/urd/ara) |
| Email | Laravel Mail (SMTP) |
| Queue | Database driver |
| Storage | Local disk (question bank images) |
