# Adv-S-M-S

## Product Maturity & Enhancement Requirements

**Document type:** Product requirements, gap analysis and implementation
roadmap\
**Prepared:** 17 November 2026\
**Baseline:** Existing project overview supplied by the project owner\
**Project stack documented:** Laravel 12, PHP 8.2+, MySQL, Blade,
Bootstrap 5.3, Groq/Ollama AI

------------------------------------------------------------------------

# 1. Purpose

The objective is to evolve Adv-S-M-S from its current School Management
System into a mature, reliable, multi-tenant **School ERP** that can
manage the complete operational, academic, financial, administrative and
communication lifecycle of one or more schools.

The system should reduce manual work through dependable automation while
preserving human approval for sensitive actions such as fee refunds,
journal posting, payroll approval, stock adjustments, result publication
and user access changes.

This document is an enhancement specification, not a claim that all
listed features are absent. The supplied project overview reports many
modules as complete, but the actual source code, database constraints,
user interface, deployment and workflows have not yet been independently
tested. Existing features must be audited before they are rewritten or
duplicated.

# 2. Existing documented baseline

The supplied overview documents the following modules:

  Area                                             Documented state
  ------------------------------------------------ -----------------------------------
  Authentication and role-based portals            Complete
  Super admin and school management                Complete
  Academic sessions, classes, sections, subjects   Complete
  Student admission, enrollment and promotion      Complete
  Teacher and staff management                     Complete
  Student and teacher attendance                   95%
  Fee structures, vouchers and payments            Complete
  Teacher payroll and staff salaries               Complete
  Exams, marks, results and recheck workflow       Complete
  Expenses and expense categories                  Complete
  Custom roles and permissions                     Complete
  Complaints and meetings                          Complete
  Inventory items and stock transactions           Complete
  Income, expense, P&L and payroll reports         Complete
  AI question bank and paper generation            Complete
  AI school assistant                              95%
  Teacher, parent and student portals              Complete
  Automated tests                                  Pending / 0% in overview
  Security                                         Reported as mostly complete / 90%

Documented project size: 37 controllers, 44 models, 58 database tables,
215 routes, 105 Blade views, 38 migrations and 8 AI tool classes. These
counts are supplied-document figures and should be rechecked against the
repository.

## 2.1 Immediate documented remaining work

1.  Automated tests, especially tenant isolation, authorization, AI
    tools and reports.
2.  AI assistant chart rendering.
3.  Attendance early-departure tracking and configurable school timing.
4.  WhatsApp notifications for fee vouchers and attendance alerts.

# 3. Product principles

1.  **Multi-tenant isolation:** Every school must only access its own
    data. Tenant boundaries must be enforced server-side, not merely
    hidden in the UI.
2.  **Single source of truth:** Fees, payments, expenses, payroll,
    inventory and accounting must share consistent transaction records.
3.  **Auditability:** Financial and sensitive administrative actions
    must be traceable.
4.  **Approval before irreversible actions:** Posting, refunding,
    deleting, publishing and adjusting must follow configurable
    permissions and approval rules.
5.  **Automation with control:** Scheduled jobs must be idempotent,
    observable, retryable and safe to run more than once.
6.  **Historical accuracy:** Changes to current fee structures, class
    assignments, salary settings or school policies must not silently
    rewrite historical records.
7.  **Usable on ordinary devices:** Staff workflows should be responsive
    and usable on desktop, tablet and mobile.
8.  **Configurable per school:** Currency, timezone, academic calendar,
    grading, fee rules, attendance rules, numbering and notification
    preferences should be configurable where appropriate.
9.  **Privacy by role:** Parents and students can only access records
    linked to their verified relationship and enrollment.
10. **No premature rewrite:** Audit existing modules and improve them in
    place unless a documented architectural reason requires replacement.

# 4. Priority model

-   **P0 -- Critical:** Required for financial correctness, data safety,
    tenant security or a dependable production launch.
-   **P1 -- Core ERP:** Needed for a complete day-to-day school
    operating system.
-   **P2 -- Advanced:** Valuable automation, analytics and operational
    improvements.
-   **P3 -- Optional / future:** Integrations and advanced capabilities
    that can be added after core stability.

# 5. Functional requirements

## 5.1 Platform, tenancy and school configuration

**Priority: P0**

-   Maintain a central Super Admin console for tenant onboarding,
    subscription status, school status and platform-level settings.
-   Support school profile, branches/campuses, contact details,
    branding, logo, address and official identifiers.
-   Configure each school's timezone, currency, date format, academic
    year, working days, holidays and local calendar.
-   Configure school-specific receipt, voucher, invoice, admission and
    document numbering sequences.
-   Support school-specific fee due dates, late-fee policy, grace period
    and reminder schedule.
-   Support configurable academic terms, sessions and promotion rules.
-   Provide tenant-aware storage paths and tenant-aware queued jobs.
-   Prevent a school administrator from changing another school's
    records by changing an ID in a URL or request payload.
-   Define tenant lifecycle actions: activate, suspend, archive and
    retention/deletion policy.
-   Provide a school setup wizard with progress indicators and
    validation.

**Acceptance criteria** - Automated tests prove that users from School A
cannot read, update, export or delete School B data. - Tenant context is
established consistently for web requests, jobs, scheduled tasks,
exports and AI tools. - School configuration changes are audited and do
not corrupt historical transactions.

## 5.2 User, role, permission and access management

**Priority: P0**

-   Maintain users, staff profiles, teacher profiles, parent accounts
    and student accounts with clear relationships.
-   Support multiple roles per user where operationally required.
-   Provide permission groups and granular
    view/create/update/delete/approve/export permissions.
-   Add data-scope permissions, for example own class, assigned
    sections, own children, own campus or whole school.
-   Support account invitation, activation, suspension, password reset,
    email/phone verification and forced password change.
-   Support optional multi-factor authentication for Super Admin,
    Principal and finance roles.
-   Display active sessions and provide session revocation.
-   Record login history, failed login attempts and sensitive permission
    changes.
-   Prevent users from approving their own restricted financial
    transactions where separation of duties is enabled.

**Suggested roles** Super Admin, School Owner, Principal, Vice
Principal, Campus Admin, Accountant, Cashier, HR Manager, Admission
Officer, Teacher, Class Teacher, Librarian, Store Keeper, Transport
Manager, Parent and Student.

Roles should be templates only. Actual access must be determined by
permissions and data scope.

## 5.3 Admissions, student records and enrollment

**Priority: P1**

The documented student admission workflow should be audited and extended
where gaps exist.

-   Online/offline admission enquiry and application.
-   Application status: enquiry, submitted, under review, accepted,
    waitlisted, rejected and enrolled.
-   Admission document uploads and configurable required-document
    checklist.
-   Duplicate student detection using configurable identifiers and
    guardian/contact details.
-   Student registration number generation.
-   Student profile with photo, demographics, address, emergency contact
    and medical/emergency notes where lawfully collected.
-   Multiple guardians per student, with relationship and authorized
    pickup/contact flags.
-   Support siblings and family account grouping.
-   Enrollment history by session, class, section, roll number and
    campus.
-   Student transfer between sections, classes, branches or schools with
    effective dates and audit history.
-   Withdrawal/leaving workflow with reason, date, clearance and leaving
    certificate.
-   Alumni/archive status without deleting academic and financial
    history.
-   Bulk import with preview, validation, error report and duplicate
    handling.

**Acceptance criteria** - A student can have historical enrollments
without losing prior class/session records. - A parent can only access
children explicitly linked and authorized to that parent account. -
Admission and withdrawal actions create a traceable history.

## 5.4 Academic structure, timetable and lesson planning

**Priority: P1**

Existing sessions, classes, sections, subjects and teacher assignments
are documented. Add or verify:

-   Campus, academic year, term, class, section, subject and room
    relationships.
-   Teacher workload and timetable conflict detection.
-   Timetable creation with period length, break, room and teacher
    assignment.
-   Prevent double-booking of a teacher, room or class at the same time.
-   Substitute teacher assignment and absence coverage.
-   Class teacher assignment history.
-   Curriculum/syllabus mapping by class, subject and term.
-   Lesson plans, topics covered, homework and learning resources.
-   Syllabus completion tracking.
-   Academic calendar with holidays, events, exams and parent meetings.
-   Configurable grading schemes, assessment weights and promotion
    criteria.

**Acceptance criteria** - Timetable conflicts are detected before
publishing. - Published timetable changes are versioned and visible to
affected users. - Academic history remains tied to the correct session
and enrollment.

## 5.5 Attendance and leave management

**Priority: P0/P1**

The overview reports student and teacher attendance, but early-departure
policy and charts remain incomplete.

-   Configurable school, campus, class and staff shift timings.
-   Student attendance statuses: present, absent, late, leave, half-day
    and excused absence.
-   Configurable late threshold, grace period and early-departure
    threshold.
-   Record check-in/check-out timestamps, source, operator and
    correction reason.
-   Support manual attendance, bulk attendance and optional
    biometric/device import.
-   Prevent duplicate attendance for the same person/date/session.
-   Attendance correction request and approval workflow.
-   Student leave applications by parent/student and approval by
    authorized staff.
-   Staff leave types, balances, accrual, carry-forward, holidays and
    approval workflow.
-   Teacher/staff attendance summaries and monthly registers.
-   Alerts for absent, late and early-departure students based on school
    policy.
-   Attendance percentage and shortage alerts.
-   Handle timezone and daylight/time conversion consistently.
-   Preserve original attendance events when a correction is made.

**Acceptance criteria** - Re-running an attendance import does not
create duplicate records. - Every manual correction records old value,
new value, actor, timestamp and reason. - Reports use the school's
timezone and configured calendar.

## 5.6 Fee management, billing and collection

**Priority: P0**

The current documentation includes fee types, class fee structures,
monthly voucher generation and payment collection. Mature billing should
additionally cover:

-   Fee heads and configurable fee groups.
-   Admission, tuition, annual, exam, transport, lab, library, activity,
    security deposit and other configurable charges.
-   Student-specific fee assignment and one-time charges.
-   Sibling, merit, need-based, staff-child and other configurable
    concessions/discounts.
-   Scholarships and approved fee waivers with reason, approver and
    validity period.
-   Installments and customized billing schedules.
-   Due dates, grace periods, late fees, fine waivers and arrears.
-   Automatic monthly/term voucher generation for eligible enrolled
    students.
-   Preview before bulk voucher generation, with skipped/failed student
    report.
-   Voucher versioning and prevention of duplicate billing.
-   Partial payments, overpayments, advance deposits, credit balance and
    allocation rules.
-   Payment reversal, void, refund and transfer with approval and audit
    trail.
-   Cash, bank, card, cheque, JazzCash, EasyPaisa and configurable
    payment channels.
-   Daily cashier closing and cash reconciliation.
-   Printable/downloadable fee vouchers and official receipts.
-   Parent/student fee statement and outstanding balance.
-   Defaulter lists, aging buckets and collection follow-up.
-   Fee reminders by email, SMS and WhatsApp where configured.
-   Payment gateway webhook verification and idempotency if online
    payments are integrated.
-   Reconciliation of gateway settlements against school receipts and
    bank deposits.

**Important financial rule:** A payment must never be silently deleted
after posting. Use a reversal/refund transaction with a reason and
reference to the original payment.

**Acceptance criteria** - Voucher totals, payments, adjustments, refunds
and outstanding balances reconcile. - A repeated scheduler run does not
generate duplicate vouchers or reminders. - A parent cannot view or pay
another student's voucher unless authorized. - Every receipt has a
unique school-scoped number.

## 5.7 Accounting and general ledger

**Priority: P0 -- Major recommended addition**

The current overview documents income, expenses and a P&L-style report,
but does not document a complete double-entry accounting ledger. This is
a major gap between basic financial reporting and proper accounts
handling.

Implement a proper accounting module rather than relying only on totals
from fee and expense tables.

### Chart of accounts

-   Assets, liabilities, equity/fund balance, income and expenses.
-   Configurable account codes and parent/child accounts.
-   Cash in hand, bank accounts, fee receivable, payable, salary
    payable, fixed assets, fee income and expense accounts.

### Journals and posting

-   Double-entry journal entries where total debit must equal total
    credit.
-   Draft, submitted, approved, posted and reversed states.
-   Posting date, financial period, source module, reference number and
    attachments.
-   Lock closed accounting periods.
-   Prevent edits to posted entries; use reversal and reposting.
-   Configurable approval thresholds and separation of duties.

### Sub-ledgers

-   Student fee receivables.
-   Supplier/vendor payables.
-   Payroll liabilities and payments.
-   Cash and bank transactions.
-   Inventory valuation/accounting integration.
-   Fixed asset register and depreciation (can be phased).

### Required reports

-   Trial balance.
-   General ledger.
-   Cash book.
-   Bank book.
-   Income and expenditure statement / profit and loss.
-   Balance sheet.
-   Accounts receivable and payable aging.
-   Fee collection and outstanding reconciliation.
-   Payroll liability report.
-   Bank reconciliation.
-   Financial period summary.

**Acceptance criteria** - Every posted journal is balanced. - Source
transactions map to ledger entries exactly once. - Reversals preserve
the original record and full audit history. - Trial balance debit and
credit totals match for every period. - Closed periods cannot be
modified by ordinary users.

## 5.8 Expense, purchasing and vendor management

**Priority: P1**

Existing expense recording should be connected to a controlled
purchasing and accounts-payable workflow.

-   Vendor/supplier directory, contact information, tax details and
    payment terms.
-   Purchase request raised by authorized department.
-   Approval based on amount/category/budget.
-   Purchase order generation and numbering.
-   Goods/service receipt and partial receipt.
-   Supplier invoice capture, attachment and duplicate invoice
    detection.
-   Expense claim and reimbursement workflow.
-   Expense categories, cost centers, campus and department.
-   Budget allocation by period/category/department.
-   Actual-versus-budget reporting.
-   Payment scheduling and supplier payment tracking.
-   Purchase return, credit note and invoice dispute handling.
-   Petty cash register and replenishment.
-   Attach receipts, invoices and approval evidence.

**Acceptance criteria** - A purchase cannot exceed configured approval
limits without additional approval. - A supplier invoice cannot be paid
twice accidentally. - Approved expenses and supplier invoices flow into
accounting correctly.

## 5.9 Inventory, stores and asset management

**Priority: P1**

The existing inventory module documents item quantity, unit price and
In/Out/Adjustment transactions. Extend it to include:

-   Multiple stores/locations per school or campus.
-   Item SKU/barcode, unit of measure, category, brand and
    specifications.
-   Opening stock and stock valuation method (FIFO or weighted average,
    selected deliberately).
-   Purchase receipt and supplier linkage.
-   Stock issue to department, teacher, classroom or student.
-   Issue request and approval.
-   Returns, damaged stock, expired stock and write-offs.
-   Stock transfers between stores/campuses.
-   Reorder level and low-stock notifications.
-   Physical stock count and variance approval.
-   Batch/serial number and expiry tracking where relevant.
-   Inventory movement ledger and valuation report.
-   Consumables versus fixed assets distinction.
-   Asset register with asset tag, purchase date, cost, location,
    assigned person, warranty and disposal status.

**Acceptance criteria** - Stock cannot become negative unless a specific
permission/configuration allows it. - Every quantity change has a source
transaction, actor and timestamp. - Stock valuation reconciles with the
inventory control account if accounting integration is enabled.

## 5.10 HR, payroll and staff administration

**Priority: P1**

Existing teacher payroll and staff salary features should be audited for
calculation correctness and expanded into a unified HR workflow.

-   Employee records, department, designation, employment type and
    reporting manager.
-   Contracts, joining date, probation, confirmation and separation.
-   Salary components: basic, allowances, bonuses, deductions and
    advances.
-   Configurable payroll calendar and working days.
-   Attendance, leave and overtime integration.
-   Payroll draft, review, approval, payment and payslip.
-   Payroll adjustment and retroactive correction with audit.
-   Salary advances, loans and installment deductions.
-   Staff documents and expiry reminders.
-   Performance/appraisal records.
-   Staff exit clearance and final settlement.
-   Employee self-service for payslips, leave and profile requests.
-   Payroll export and accounting journal integration.

**Acceptance criteria** - Payroll formula is configurable and tested
against agreed examples. - A payroll run is not paid twice. - Approved
payroll snapshots retain the inputs and formula version used to
calculate them.

## 5.11 Examinations, results and report cards

**Priority: P1**

Existing exams, schedules, marks, grades, publishing and recheck
workflow are documented. Mature the module with:

-   Assessment categories and weightage.
-   Exam templates and reusable exam schedules.
-   Maximum marks, passing marks, practical/theory split and
    absent/exempt status.
-   Marks entry validation and bulk import.
-   Moderation/review and approval before publication.
-   Configurable grading scales by class/session/exam.
-   Position/rank rules configurable by school.
-   Subject, class, term and student performance analytics.
-   Report card templates with school branding and configurable fields.
-   Attendance, teacher remarks, principal remarks and promotion
    decision on report card.
-   PDF report cards and bulk generation.
-   Result correction workflow with reason, approval and revised-version
    history.
-   Transcript and leaving certificate generation.
-   Parent/student result visibility based on publication status.

**Acceptance criteria** - Published results cannot be changed without an
authorized correction workflow. - Report card calculations match the
configured assessment weights. - Bulk PDF generation reports failed
records and can safely resume.

## 5.12 AI question bank and paper generation

**Priority: P1/P2**

The documented OCR and AI paper-generation flow is a strong feature.
Improve reliability and academic quality:

-   Store source book/page/image references and OCR output.
-   Let users correct OCR text before question generation.
-   Tag questions by class, subject, chapter, topic, learning outcome
    and difficulty.
-   Store question type, answer key, explanation, marks and language.
-   Detect near-duplicate questions.
-   Support Urdu and English layout, right-to-left rendering and
    appropriate fonts.
-   Paper blueprint: question count, marks distribution, topics,
    difficulty and question types.
-   Generate multiple paper versions with controlled randomization.
-   Prevent accidental reuse of restricted questions where configured.
-   Teacher review and approval before final paper export.
-   Export print-ready PDF and editable document format if supported.
-   Preserve paper version and question selection snapshot.
-   Never let AI publish or distribute an exam paper without explicit
    human approval.

**Acceptance criteria** - Total paper marks equal the configured
total. - No question is selected beyond its available marks or
incompatible paper section. - A saved paper remains unchanged if the
question bank is edited later.

## 5.13 Parent, student and teacher portals

**Priority: P1**

Existing portals are documented. Improve them as role-specific
self-service portals.

### Parent

-   Multiple children under one account.
-   Fee vouchers, receipts, statements and payment links.
-   Attendance alerts and monthly attendance.
-   Results, report cards and exam timetable.
-   Homework, announcements and teacher communication.
-   Meeting booking/request and meeting history.
-   Leave application and complaint tracking.
-   Authorized pickup/contact information updates subject to approval.

### Student

-   Timetable, homework, syllabus and learning resources.
-   Attendance and leave request where permitted.
-   Exam timetable, results and report cards.
-   Fee status where school policy permits.
-   Announcements, calendar and school notices.
-   Library account and issued books if library module is enabled.

### Teacher

-   Daily timetable and assigned classes.
-   Attendance, lesson plans and syllabus progress.
-   Homework and assignment management.
-   Marks entry and result review.
-   Student progress and class analytics within assigned scope.
-   Leave request, attendance and payslips.
-   Parent communication and meeting notes under school policy.

**Acceptance criteria** - Portal authorization is checked on every
request and not only in navigation menus. - Parent-child relationships
and teacher assignments are verified server-side.

## 5.14 Communication, announcements and meetings

**Priority: P1**

-   School-wide, campus, class, section and individual announcements.
-   Scheduled announcements with start/end dates.
-   Parent-teacher meeting scheduling and booking slots.
-   Staff meeting agenda, attendance, minutes and action items.
-   Complaint/ticket assignment, SLA, escalation and resolution history.
-   Message templates for fee reminders, absence alerts, results and
    events.
-   In-app notification center with read/unread status.
-   Email, SMS and WhatsApp provider integration through configurable
    adapters.
-   Delivery status, failure reason, retry and opt-out/preferences where
    applicable.
-   Notification logs and per-school usage limits.
-   Avoid sending duplicate notifications after retries.

**Acceptance criteria** - Users receive only messages targeted to their
school and permitted audience. - Notification failures are visible to
authorized administrators. - Scheduled notifications are idempotent and
respect user communication preferences.

## 5.15 Library management

**Priority: P2**

-   Book catalog with ISBN, title, author, publisher, subject and
    copies.
-   Barcode/unique copy tracking.
-   Issue, return, renewal and reservation.
-   Member categories and borrowing limits.
-   Due dates, overdue fines and fine waivers.
-   Lost/damaged book workflow.
-   Stock and circulation reports.
-   Student/teacher portal view of issued books and due dates.

## 5.16 Transport management

**Priority: P2**

-   Vehicles, registration, capacity, insurance and inspection dates.
-   Routes, stops, pickup/drop-off times and assigned students.
-   Driver/attendant records and licenses.
-   Transport fee assignment and billing integration.
-   Vehicle maintenance, fuel and operating expenses.
-   Route capacity and conflict checks.
-   Optional GPS integration in a later phase.
-   Parent access to assigned route and transport notices.

## 5.17 School facilities and maintenance

**Priority: P2**

-   Buildings, rooms, labs, playgrounds and facility inventory.
-   Maintenance requests and work orders.
-   Priority, assignment, status, cost and completion evidence.
-   Preventive maintenance schedules.
-   Equipment warranty and service history.
-   Facility utilization and maintenance expense reports.

## 5.18 Reports, dashboards and document generation

**Priority: P0/P1**

Build a consistent reporting framework with shared filters, permission
checks and export behavior.

### Academic reports

-   Student enrollment by session/class/section/gender/status.
-   Admission, withdrawal and transfer register.
-   Attendance register, percentage, defaulters and late/early
    departure.
-   Exam result, subject analysis, class comparison and progress.
-   Promotion and retention list.
-   Teacher workload and syllabus completion.

### Finance reports

-   Fee collection by day/month/session/class/fee head/payment method.
-   Outstanding fee and aging.
-   Concessions, waivers, fines, refunds and adjustments.
-   Cashier closing and payment reconciliation.
-   Expense by category, vendor, department and campus.
-   Budget versus actual.
-   Payroll register and salary payable.
-   Trial balance, general ledger, cash book, bank book, balance sheet
    and P&L.

### Operations reports

-   Inventory on hand, movement, low stock, valuation and write-offs.
-   Asset register and warranty expiry.
-   Staff headcount, leave, attendance and turnover.
-   Complaints, meetings and communication delivery.
-   Transport and library reports when those modules are enabled.

### Document center

-   Fee vouchers and receipts.
-   Admission form and student ID card.
-   Staff ID card.
-   Attendance registers.
-   Exam papers, date sheets and report cards.
-   Salary slips.
-   Purchase orders, goods received notes and supplier statements.
-   Certificates, transcripts and leaving certificates.
-   Meeting minutes and complaint summaries.

### Document-generation requirements

-   Reusable, school-branded templates.
-   PDF output with correct Urdu/English fonts and right-to-left
    support.
-   Bulk generation with queue processing and progress status.
-   Secure download links with expiry and permission checks.
-   Print-friendly layouts and predictable page breaks.
-   Template versioning and generated-document history.

**Acceptance criteria** - Reports must use the same source-of-truth
calculations as the relevant transaction modules. - Exports must enforce
the same permissions and tenant isolation as on-screen pages. - Large
reports must be queued rather than timing out a web request.

# 6. Automation and scheduled workflows

**Priority: P0/P1**

Create a central automation/scheduler layer with school-specific
timezone and configuration.

  -----------------------------------------------------------------------
  Automation                          Expected behavior
  ----------------------------------- -----------------------------------
  Monthly fee vouchers                Generate only for eligible enrolled
                                      students; prevent duplicates

  Fee reminders                       Send based on due date, grace
                                      period and school settings

  Attendance alerts                   Notify authorized guardians for
                                      configured attendance events

  Leave reminders                     Notify approvers about pending
                                      requests

  Payroll preparation                 Prepare draft payroll at configured
                                      period; require approval

  Low-stock alerts                    Notify storekeeper/authorized users
                                      at reorder threshold

  Supplier invoice due                Remind accounts team before/after
                                      due date

  Exam reminders                      Notify relevant students, parents
                                      and teachers

  Meeting reminders                   Send configurable reminders before
                                      meeting

  Document expiry                     Notify HR/admin before expiry

  Backup monitoring                   Alert if scheduled backup fails or
                                      is stale

  Subscription alerts                 Notify Super Admin/school before
                                      subscription expiry
  -----------------------------------------------------------------------

Automation requirements: - Every automation must have enabled/disabled
settings and schedule configuration. - Store run history,
started/finished time, status, processed count, skipped count and error
details. - Use unique idempotency keys for operations that create
financial or academic records. - Support retry with backoff for
transient failures. - Failed jobs must be monitored and recoverable. -
Provide a safe manual "run now" action with permission and audit log. -
Prevent overlapping runs for the same school and automation. - Provide a
dry-run/preview mode for bulk financial operations.

# 7. Audit, approvals and internal controls

**Priority: P0**

-   Maintain an immutable or append-only audit history for sensitive
    actions.
-   Record actor, school, action, entity, entity ID, timestamp,
    IP/device metadata where appropriate, reason and before/after
    values.
-   Track login, failed login, role/permission change, student record
    change, attendance correction, fee adjustment, payment reversal,
    expense approval, stock adjustment, payroll approval and result
    publication.
-   Configurable approval workflows by module, amount, campus and role.
-   Support maker-checker: one user prepares, another approves.
-   Prevent self-approval for configured actions.
-   Support approval delegation with start/end dates and audit.
-   Never hard-delete posted financial transactions.
-   Retain deleted/archived records according to documented retention
    policy.

# 8. Security, privacy and compliance

**Priority: P0**

-   Enforce authorization in controllers/services/policies for every
    action.
-   Verify tenant isolation in all queries, jobs, exports, files and AI
    tool calls.
-   Validate uploads by MIME type, size, extension and safe storage
    path.
-   Store private documents outside public web root and use authorized
    temporary links.
-   Protect against CSRF, XSS, SQL injection, mass assignment, IDOR and
    insecure direct object references.
-   Apply rate limits to login, password reset, public endpoints, AI
    requests and payment callbacks.
-   Use secure password hashing and session configuration.
-   Keep API keys and credentials out of source control and logs.
-   Redact sensitive information from logs.
-   Verify payment gateway signatures and webhook idempotency.
-   Add backup encryption and restricted access.
-   Define data retention, archival, export and deletion policies.
-   Avoid collecting sensitive student/health data unless required and
    authorized.
-   Add security review before production launch.

# 9. Technical architecture and engineering requirements

**Priority: P0/P1**

-   Keep business rules in service/action classes rather than
    duplicating them across controllers.
-   Use database transactions for multi-record operations such as
    admission, payment posting, voucher generation and stock issue.
-   Add foreign keys, unique constraints, indexes and check constraints
    where supported and appropriate.
-   Use explicit status transitions rather than arbitrary status
    updates.
-   Use decimal types for money; never use floating-point arithmetic for
    financial calculations.
-   Store timestamps consistently and render them in the school's
    configured timezone.
-   Use queued jobs for emails, WhatsApp/SMS, bulk PDF generation,
    imports, exports and AI processing.
-   Use cache only for derived data that can be safely invalidated.
-   Add structured application logs with correlation/request IDs.
-   Add health checks for database, queue, scheduler, storage and AI
    provider.
-   Provide environment-specific configuration and documented deployment
    process.
-   Maintain database migration and rollback strategy.
-   Use storage abstraction so local storage can later move to object
    storage.
-   Version external integrations and isolate them behind service
    adapters.
-   Add API documentation for any public or mobile-facing endpoints.
-   Establish coding standards, static analysis and automated
    formatting.

# 10. AI governance and assistant improvements

**Priority: P1/P2**

-   AI must use explicitly authorized tools and must never receive
    unrestricted database access.
-   Enforce tenant and role permissions inside each tool, not just at
    chat entry.
-   Separate read-only tools from action tools. Initially keep AI
    actions disabled.
-   For future write actions, require a preview, explicit user
    confirmation, permission check and audit record.
-   Show the source data/time period used for answers.
-   Clearly label estimates and AI-generated content.
-   Provide a safe fallback when provider is unavailable; do not
    silently fabricate school data.
-   Track provider, model, token usage, latency, cost, errors and retry
    count.
-   Add per-school and per-user usage limits.
-   Protect against prompt injection in uploaded documents and OCR
    content.
-   Add evaluation tests for tool selection, authorization, tenant
    isolation and numerical accuracy.
-   Add chart rendering only from validated structured data returned by
    authorized tools.
-   Paper generation must require teacher review and approval.

# 11. Quality assurance and automated testing

**Priority: P0 -- Must be completed before production claims**

The supplied overview reports automated tests as pending. Establish a
test suite before adding many more modules.

### Required test groups

1.  Authentication, password reset and role redirects.
2.  Tenant isolation across every major model and route.
3.  Authorization and data-scope permissions.
4.  Admission, enrollment, transfer, promotion and withdrawal.
5.  Attendance duplicate prevention, correction and timezone behavior.
6.  Fee structure, voucher generation, partial payment, overpayment,
    refund and reversal.
7.  Accounting journal balance, posting, reversal and closed-period
    protection.
8.  Expense, purchasing, vendor invoice and approval workflow.
9.  Inventory receipts, issues, transfers, adjustments and valuation.
10. Payroll calculations, approval and duplicate payment prevention.
11. Exam marks, grade calculations, publication and recheck workflow.
12. Parent/student/teacher portal data boundaries.
13. PDF/document generation and Urdu/RTL output.
14. Queue retries, scheduler idempotency and failed-job recovery.
15. AI tool authorization, prompt injection handling and numerical
    accuracy.
16. Import/export validation and large dataset behavior.
17. Backup and restore procedure.

### Test expectations

-   Unit tests for calculation and business-rule services.
-   Feature tests for routes, policies, workflows and tenant boundaries.
-   Integration tests for payment, email, SMS/WhatsApp and AI adapters
    using test doubles.
-   Browser/end-to-end tests for critical user journeys.
-   Regression tests for every fixed production bug.
-   Seeded demo data must be clearly separated from production data.
-   CI pipeline should run tests and static checks before
    merge/deployment.

**Release gate:** No P0 issue, no known cross-tenant data leak, no
unbalanced posted journal, no duplicate payment/voucher defect, and all
critical workflows pass automated tests.

# 12. Backup, recovery and production operations

**Priority: P0**

-   Automated database backups on a defined schedule.
-   Separate backup of private uploads and generated documents.
-   Encrypted off-server backup storage.
-   Backup retention policy (daily, weekly and monthly tiers).
-   Backup success/failure alerts.
-   Regular restore drills in a non-production environment.
-   Document Recovery Point Objective (RPO) and Recovery Time Objective
    (RTO).
-   Queue and scheduler monitoring.
-   Error tracking and uptime monitoring.
-   Disk/storage usage alerts.
-   Production deployment checklist and rollback plan.
-   Separate development, staging and production environments.
-   No demo credentials or debug mode in production.
-   Rotate secrets and restrict server/database access.

# 13. UX and accessibility

**Priority: P1**

-   Consistent navigation and dashboard patterns across portals.
-   Role-aware menus and dashboard widgets.
-   Global search for students, guardians, staff, vouchers and
    transactions within permitted scope.
-   Advanced filters, saved filters and bulk actions with confirmation.
-   Clear empty, loading, success and error states.
-   Form validation with actionable messages.
-   Responsive mobile/tablet layouts.
-   Accessible labels, keyboard navigation and readable contrast.
-   Localization-ready text and date/number formatting.
-   Urdu and English support where required, including RTL layouts.
-   Avoid destructive actions without confirmation and explain
    consequences.
-   Provide contextual help for complex finance and academic workflows.

# 14. Recommended implementation roadmap

Do not attempt to build every feature at once. Stabilize the existing
product first, then build the missing foundations in dependency order.

## Phase 0 -- Repository audit and stabilization (P0)

1.  Compare this document with actual routes, controllers, models,
    migrations, views and policies.
2.  Produce a module-by-module audit: implemented, partial, missing,
    broken, untested.
3.  Check all foreign keys, indexes, unique constraints and tenant
    scopes.
4.  Review financial calculations and status transitions.
5.  Add automated tests for existing critical workflows.
6.  Fix documented gaps: early-departure configuration, AI chart
    rendering and WhatsApp notifications where appropriate.
7.  Review deployment, scheduler, queue, backups and logging.

**Deliverable:** Verified feature matrix and prioritized bug list. No
duplicate module development before this audit.

## Phase 1 -- Financial correctness and controls (P0)

1.  Design chart of accounts and double-entry ledger.
2.  Map fee payments, refunds, expenses and payroll to accounting
    entries.
3.  Add approval and maker-checker workflows.
4.  Add cash/bank reconciliation and cashier closing.
5.  Add audit history and financial period locking.
6.  Add financial regression tests and reconciliation reports.

**Deliverable:** Reliable school financial management with traceable,
balanced accounts.

## Phase 2 -- Core operational ERP (P1)

1.  Admissions and student lifecycle improvements.
2.  Timetable, calendar, lesson plans and homework.
3.  Leave management and attendance corrections.
4.  Vendor, purchasing and supplier invoice workflow.
5.  Inventory multi-store, issue/return and asset register.
6.  HR employee lifecycle and payroll improvements.
7.  Report-card and document template engine.

**Deliverable:** Daily school operations managed through connected
workflows.

## Phase 3 -- Portals and communication automation (P1)

1.  Complete parent, student and teacher self-service journeys.
2.  Announcement and notification center.
3.  Email/SMS/WhatsApp provider adapters.
4.  Meeting booking, minutes and action items.
5.  Automated reminders with run history and failure handling.

**Deliverable:** Reduced manual follow-up and better parent/staff
communication.

## Phase 4 -- Advanced school services (P2)

1.  Library management.
2.  Transport management.
3.  Facilities and maintenance.
4.  Advanced analytics and dashboards.
5.  AI assistant charts and carefully controlled future actions.
6.  Advanced AI paper blueprinting and quality checks.

**Deliverable:** Broader school operations and intelligent assistance.

## Phase 5 -- SaaS readiness and scale (P0/P2)

1.  Tenant onboarding wizard and subscription/billing lifecycle if
    commercial SaaS is intended.
2.  Tenant usage limits and platform monitoring.
3.  Central support tools with audited, limited access.
4.  Performance/load testing and query optimization.
5.  Disaster recovery drills and security assessment.
6.  Documentation, training and release management.

**Deliverable:** A supportable multi-school product ready for controlled
production rollout.

# 15. Key data model recommendations

These are conceptual entities to validate against the existing schema.
Do not create duplicate tables if equivalent entities already exist.

  -----------------------------------------------------------------------
  Domain                              Suggested entities
  ----------------------------------- -----------------------------------
  Platform                            schools, campuses, school_settings,
                                      subscriptions, audit_logs

  Identity                            users, roles, permissions,
                                      user_sessions, user_invitations

  Academic                            academic_sessions, terms, classes,
                                      sections, subjects, rooms, periods,
                                      timetables

  Student                             students, guardians,
                                      student_guardians, applications,
                                      enrollments, transfers, withdrawals

  Attendance                          attendance_events,
                                      attendance_records, leave_types,
                                      leave_requests,
                                      attendance_corrections

  Fees                                fee_heads, fee_structures,
                                      student_fee_assignments, vouchers,
                                      voucher_items, payments,
                                      allocations, refunds, concessions

  Accounting                          accounts, financial_periods,
                                      journal_entries, journal_lines,
                                      bank_accounts, bank_reconciliations

  Purchasing                          vendors, purchase_requests,
                                      purchase_orders, goods_receipts,
                                      supplier_invoices,
                                      supplier_payments

  Inventory                           stores, items, stock_batches,
                                      stock_movements, stock_counts,
                                      asset_register

  HR                                  employees, contracts,
                                      salary_components, payroll_runs,
                                      payroll_items, advances,
                                      leave_balances

  Exams                               assessments, exam_schedules, marks,
                                      grade_scales, report_cards,
                                      result_versions

  Communication                       announcements, notifications,
                                      message_templates, delivery_logs

  Library                             books, book_copies, loans,
                                      reservations

  Transport                           vehicles, routes, stops,
                                      route_assignments, maintenance_logs

  Documents                           document_templates,
                                      generated_documents,
                                      file_attachments

  Automation                          automation_definitions,
                                      automation_runs,
                                      idempotency_records
  -----------------------------------------------------------------------

Every school-owned entity should have a clear tenant ownership strategy.
Use foreign keys and database constraints to reinforce relationships
where feasible.

# 16. Critical business rules to decide before implementation

The product owner/school must define these policies rather than letting
developers guess:

1.  Can a student be enrolled in more than one active class/session at a
    time?
2.  How are fee concessions approved and how do they affect tax/fee
    reporting if applicable?
3.  How are partial payments allocated across voucher items?
4.  Are late fees fixed, percentage-based or configurable per fee head?
5.  What is the policy for overpayments, advance balances and refunds?
6.  Which accounting basis and financial year does the school use?
7.  Which transactions require one or two approvals?
8.  What is the inventory valuation method?
9.  Can stock go negative?
10. What are the attendance grace, late and early-departure rules?
11. How are leave balances accrued and carried forward?
12. What grading, ranking and promotion rules apply?
13. Which parent/guardian is authorized to receive alerts and make
    payments?
14. What data must be retained after a student leaves?
15. Which communication channels are permitted and who pays provider
    charges?
16. Which modules are mandatory for every school versus optional per
    tenant?
17. Is the product for one school, a school group or a commercial SaaS
    serving many schools?

# 17. Definition of a mature release

A release should not be called production-ready merely because screens
and CRUD operations exist.

A mature release must satisfy all of the following:

-   Critical workflows work end-to-end with real database constraints.
-   Tenant isolation and permissions are covered by automated tests.
-   Financial transactions reconcile and posted entries are protected
    from silent edits.
-   Scheduled tasks are idempotent, monitored and recoverable.
-   PDF and bulk document generation works for realistic data volumes.
-   Backups are automated and restore-tested.
-   Sensitive actions are audited and approvals are enforced.
-   Reports reconcile with source transactions.
-   Portals expose only authorized records.
-   Error handling, logging, monitoring and deployment/rollback are
    documented.
-   School staff can complete common tasks without developer
    intervention.
-   User acceptance testing is signed off by representative school
    roles.

# 18. Recommended next action

The next engineering task should be a **read-only repository audit**,
not immediate implementation of all new modules.

Ask the coding agent to inspect the actual project and produce: 1.
Existing module verification against this requirements document. 2.
Routes/controllers/models/migrations/views mapping. 3. Missing database
constraints and risky relationships. 4. Security and tenant-isolation
findings. 5. Broken or incomplete workflows. 6. Test coverage and
critical test gaps. 7. A revised task list with file paths, dependencies
and acceptance criteria.

The coding agent must not delete, rewrite or migrate existing
functionality during the audit. It should propose changes first and wait
for approval before making destructive or broad architectural changes.

------------------------------------------------------------------------

## Appendix A -- Scope boundary

This specification describes a broad school ERP. Some modules
(accounting, library, transport, procurement, facilities, subscription
billing and advanced HR) are recommendations for future development and
are not confirmed as existing in the supplied overview.

## Appendix B -- Source limitation

This analysis is based on the supplied Adv-S-M-S project overview. It is
not a code-level security audit, database audit, performance test,
penetration test or user acceptance test. All documented completion
percentages should be treated as project-reported until verified against
the running application and repository.