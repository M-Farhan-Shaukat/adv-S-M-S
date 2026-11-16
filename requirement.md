# Adv-S-M-S: AI Assistant and Platform Improvements

## Software Requirements Specification

**Document:** `requirement.md`\
**Project:** Advanced School Management System (Adv-S-M-S)\
**Backend:** Laravel 12 / PHP 8.2+\
**Database:** MySQL\
**Current UI:** Laravel Blade, Bootstrap 5.3\
**AI Provider:** Groq\
**Target AI model:** `openai/gpt-oss-120b`\
**Document status:** Implementation requirements and acceptance criteria

------------------------------------------------------------------------

## 1. Purpose

This document defines the requirements for improving Adv-S-M-S and
introducing an AI-powered conversational School Assistant.

The assistant will allow authorized users to retrieve school information
and reports by typing natural-language requests instead of manually
navigating through multiple modules. In later phases, it will also
support controlled administrative actions, subject to permissions and
explicit user confirmation.

This document is intended to guide implementation. It does not assume
that functionality described as a future enhancement already exists.

## 2. Existing System Context

Adv-S-M-S is a multi-tenant school management platform. One Laravel
installation serves multiple schools, each identified by a URL slug
(`/{school-slug}/...`).

The existing application includes:

-   Super Admin console.
-   School Staff Console for principal and school staff.
-   Teacher Portal.
-   Parent Portal.
-   Student Portal.
-   Student, teacher and staff management.
-   Academic sessions, classes, sections and subjects.
-   Student and teacher attendance.
-   Teacher payroll and staff salaries.
-   Fee structures, vouchers and payments.
-   Examinations, schedules, marks and results.
-   Complaints, meetings and course remarks.
-   Inventory.
-   Income, expense, payroll and other reports.
-   OCR-based AI question generation and exam-paper generation.

The existing AI question-generation service must remain separate from
the new conversational assistant.

### 2.1 Existing technical constraints

-   Laravel 12 and PHP 8.2+.
-   MySQL.
-   Blade-rendered UI with Bootstrap 5.3.
-   Laravel session authentication.
-   Spatie Laravel Permission plus school-specific custom roles.
-   Existing school binding and `BelongsToSchool` / `SchoolScope` tenant
    patterns.
-   Existing AI integrations use Laravel's HTTP client.
-   Database-backed queues, cache and sessions are currently configured.

Implementation must inspect the actual repository before changing
existing classes, route names, schema or service contracts. Do not
assume this document is a substitute for source-code review.

------------------------------------------------------------------------

## 3. Project Goals

1.  Provide a conversational interface inside the School Staff Console.
2.  Allow authorized users to retrieve school data using
    natural-language requests.
3.  Support attendance, students, fees, academic performance, teachers,
    payroll, finance, inventory and general school statistics.
4.  Return verifiable database-backed results, not fabricated answers.
5.  Preserve strict school-level tenant isolation.
6.  Enforce the same authorization rules for AI tools as for ordinary
    application routes.
7.  Support follow-up questions using conversation context.
8.  Present results as readable summaries, tables, statistics and charts
    where appropriate.
9.  Track AI usage, tool execution and sensitive data access.
10. Establish a secure foundation for later AI-assisted administrative
    actions.

## 4. Out of Scope for the Initial Release

The first release is a **read-only reporting assistant**. It must not:

-   Create, update or delete student, teacher, fee, attendance or other
    records.
-   Collect payments or modify fee balances.
-   Generate and send vouchers automatically.
-   Publish examination results.
-   Change marks or attendance.
-   Send messages or emails.
-   Execute arbitrary SQL or shell commands.
-   Access another school's records.
-   Make consequential decisions about students, staff or finances
    without human review.

These capabilities may be considered in a later phase with explicit
authorization, confirmation, audit logging and appropriate safeguards.

------------------------------------------------------------------------

## 5. User Roles and Access

The assistant must use the currently authenticated Laravel user and the
school bound by the application's trusted tenant-resolution middleware.

### 5.1 Role expectations

  -----------------------------------------------------------------------
  User type                           Expected access
  ----------------------------------- -----------------------------------
  Super Admin                         Cross-school analytics only through
                                      explicitly designed and separately
                                      authorized super-admin tools. Must
                                      not inherit a school's context
                                      accidentally.

  Principal                           School-wide reports and records
                                      permitted by the principal's
                                      effective permissions.

  Manager / custom-role user          Only tools and data allowed by
                                      effective permissions assigned to
                                      that user.

  Staff                               Only modules and records permitted
                                      by the staff member's effective
                                      permissions.

  Teacher                             Only assigned classes, sections,
                                      subjects and other explicitly
                                      permitted teacher data.

  Parent                              Only records belonging to their
                                      linked child or children, and only
                                      if a parent-facing assistant is
                                      introduced in a later scope.

  Student                             Only their own records, and only if
                                      a student-facing assistant is
                                      introduced in a later scope.
  -----------------------------------------------------------------------

The initial chat interface is for the School Staff Console. Do not
expose it automatically in Teacher, Parent or Student portals.

### 5.2 Authorization requirements

-   Every tool must perform server-side authorization before querying
    data.
-   Hiding a chat button or navigation link is not authorization.
-   Reuse the application's effective permission system, including
    custom school roles, but verify its behaviour in code.
-   Do not rely on the principal permission bypass as a substitute for
    explicit route and tool authorization.
-   Deny access by default when a permission is missing, ambiguous or
    cannot be evaluated.
-   Never accept a role, user ID or permission claim supplied by the LLM
    as trusted identity context.

------------------------------------------------------------------------

## 6. Functional Requirements: AI Assistant

### FR-AI-001: Chat interface

Add an AI Assistant entry point in the School Staff Console. It may be a
floating button that opens a side panel or a dedicated full-page chat
view.

The interface must provide:

-   New conversation.
-   Conversation history for the authenticated user.
-   Message input and send action.
-   Loading / processing indicator.
-   Clear error states and retry option.
-   Suggested example prompts.
-   Readable assistant responses.
-   Responsive layout for desktop and tablet.
-   Safe rendering of assistant output; never render untrusted HTML
    directly.

### FR-AI-002: Natural-language understanding

The assistant must interpret natural-language requests in English. The
design should allow Urdu and Roman Urdu support without requiring a
database or API redesign.

It must identify:

-   Requested operation/report.
-   Relevant entity, such as student, teacher or class.
-   Date, month or date range.
-   Class and section filters.
-   Subject or exam filters.
-   Requested grouping, sorting or status.
-   Whether a clarification is required.

If a request is ambiguous, the assistant must ask a focused
clarification rather than silently choosing a potentially incorrect
student, class, month or date range.

### FR-AI-003: Groq integration

-   Use Groq's API through Laravel's HTTP client.
-   Configure the model through environment/configuration, with
    `openai/gpt-oss-120b` as the requested target model.
-   Keep API keys server-side only.
-   Set connection and response timeouts.
-   Handle rate limits, provider errors, malformed responses and
    unavailable models.
-   Do not expose API keys, raw provider errors or internal prompts to
    users.
-   Support tool/function calling for database-backed operations.
-   Handle multiple tool-call rounds safely, with a maximum
    tool-call/iteration limit.
-   Log model name, token usage, duration and outcome without
    unnecessarily logging sensitive student data.
-   Do not silently substitute demo data when the AI provider fails.

Suggested configuration:

``` env
AI_PROVIDER=groq
GROQ_API_KEY=
GROQ_MODEL=openai/gpt-oss-120b
GROQ_TIMEOUT=30
AI_MAX_TOOL_ROUNDS=5
AI_MAX_OUTPUT_TOKENS=4096
```

Names and defaults must be aligned with the repository's existing
configuration conventions.

### FR-AI-004: Tool-calling architecture

The LLM must not have direct database access.

Implement a controlled tool registry. The model may select from
registered tools and propose validated parameters. Laravel must:

1.  Identify the authenticated user.
2.  Resolve the trusted school context.
3.  Validate tool name and arguments against a server-side schema.
4.  Authorize the requested operation.
5.  Apply tenant and record-level constraints.
6.  Execute a dedicated Laravel service / Eloquent query.
7.  Return a bounded, structured result.
8.  Record the tool execution.
9.  Pass the result back to the model for explanation, if required.

Never execute LLM-generated SQL, PHP, shell commands, arbitrary class
names, controller names or dynamic method names.

### FR-AI-005: Initial read-only tool catalogue

Implement tools in small, testable groups. Tool names below are logical
names; exact schemas must be documented in code.

  -----------------------------------------------------------------------
  Tool                                Purpose
  ----------------------------------- -----------------------------------
  `get_student_list`                  List students with optional class,
                                      section, status and search filters.

  `get_student_details`               Retrieve an authorized student's
                                      profile and current enrollment
                                      details.

  `get_student_attendance`            Retrieve attendance history for a
                                      student or defined group.

  `get_absent_students`               Retrieve absent students for a date
                                      or date range.

  `get_late_students`                 Retrieve late students where the
                                      underlying data supports the
                                      classification.

  `get_early_leavers`                 Retrieve early departures only when
                                      reliable check-out and expected
                                      departure data exist.

  `get_attendance_summary`            Return attendance counts and
                                      percentages for a date range.

  `get_unpaid_fees`                   Retrieve unpaid fee vouchers with
                                      class and date filters.

  `get_partial_fees`                  Retrieve partially paid vouchers.

  `get_student_fee_history`           Retrieve an authorized student's
                                      voucher and payment history.

  `get_fee_collection_report`         Return collections by date range
                                      and payment method.

  `get_outstanding_fee_summary`       Return outstanding balances and
                                      counts.

  `get_exam_results`                  Retrieve published or otherwise
                                      authorized exam results.

  `get_student_progress`              Generate a data-backed student
                                      academic progress summary.

  `get_class_performance`             Summarize academic performance by
                                      class, section, subject or exam.

  `get_teacher_attendance`            Retrieve teacher attendance
                                      information.

  `get_teacher_payroll_report`        Retrieve authorized payroll
                                      summaries.

  `get_staff_salary_report`           Retrieve staff salary status and
                                      summaries.

  `get_income_expense_report`         Retrieve financial report data.

  `get_school_statistics`             Return school KPIs and class-wise
                                      counts.

  `get_inventory_report`              Return inventory and low-stock
                                      summaries.
  -----------------------------------------------------------------------

Do not register tools that depend on fields or workflows that do not yet
exist. Return a clear unsupported-data response until the required
module is implemented.

### FR-AI-006: Attendance queries

The assistant must support requests such as:

-   "Show today's present students."
-   "Get today's absent students."
-   "Who came late today?"
-   "Show attendance for class 5."
-   "Show attendance for section A this month."
-   "Give me monthly attendance percentages."
-   "Which students have the lowest attendance?"
-   "Show students who left early."

The current student attendance data supports `present`, `absent`,
`leave` and `late` statuses. The current overview does not identify
student check-in/check-out timestamps or scheduled arrival/departure
times.

Therefore:

-   Present, absent, leave and stored late statuses may be reported from
    existing records.
-   Do not infer late arrival from a status that does not exist.
-   Do not claim to identify early leavers until attendance events or
    equivalent reliable data and school/class timing policies are
    implemented.
-   Clearly distinguish missing attendance records from confirmed
    absence.
-   Define how holidays, weekends, school closures and students enrolled
    partway through a date range affect attendance percentages.

### FR-AI-007: Fee queries

Support:

-   Unpaid vouchers by month/year.
-   Outstanding fees by class and section.
-   Partial payments.
-   Individual student fee history.
-   Daily, weekly and monthly collection summaries.
-   Outstanding amount totals.
-   Payment-method breakdowns.

Use voucher and payment records as the source of truth. Clearly
distinguish voucher amount, paid amount and remaining amount. Do not
describe a student as unpaid if the relevant voucher does not exist;
report missing voucher generation separately where possible.

### FR-AI-008: Academic progress

Support individual and class-level progress reports.

A student progress report should include, when data exists:

-   Student identity and current enrollment.
-   Date range / academic session.
-   Subject-wise marks and percentages.
-   Exam names and dates.
-   Grade and pass/fail status according to configured school rules.
-   Comparison with previous comparable assessment periods.
-   Attendance summary for the same period.
-   Relevant teacher remarks.
-   Areas that may require attention, clearly described as observations
    rather than diagnoses or definitive judgements.

Laravel must calculate marks, percentages, aggregates and comparisons.
The LLM may explain the supplied figures but must not invent scores,
grades or missing assessments.

Only include published results for audiences that are restricted to
published results. Staff access must follow the application's
permissions and result-publication policy.

### FR-AI-009: Teacher, payroll and staff reports

Support teacher attendance, payroll summaries, staff salary status and
permitted teacher/class assignment summaries.

Clearly distinguish calculated payroll from paid payroll. The existing
overview notes that teacher payroll currently has no payment status/date
equivalent to staff salaries. Do not report a teacher payroll as paid
unless a reliable payment record exists.

### FR-AI-010: Financial and inventory reports

Support existing income, expense, payroll and inventory data.

The current overview identifies that expense tables and report queries
exist but there is no expense CRUD UI/route. AI may report existing,
valid expense records, but must not imply users can manage expenses
through the current UI.

### FR-AI-011: Follow-up conversation context

The assistant must support follow-ups such as:

-   User: "Show absent students today."
-   Assistant: returns the list.
-   User: "Only class 5."
-   Assistant: filters the previous request to class 5.
-   User: "Show their fee status too."
-   Assistant: retrieves fee information for the same authorized student
    set.

Requirements:

-   Persist conversation messages.
-   Associate each conversation with the authenticated user and school.
-   Keep context isolated between users and schools.
-   Resolve references such as "those students" only from the current
    authorized conversation context.
-   Revalidate authorization and tenant scope on every tool call,
    including follow-ups.
-   Do not treat prior tool results as permanently authorized if the
    user's role, school or permissions change.
-   Ask for clarification when a follow-up cannot be resolved safely.

### FR-AI-012: Results presentation

The assistant should return structured response data so the frontend can
render:

-   Short natural-language summaries.
-   Paginated tables.
-   Counts and totals.
-   Simple charts where appropriate.
-   Applied filters and reporting period.
-   Empty-state messages.
-   Data freshness / generated-at timestamp.

Large result sets must be paginated or summarized. Do not send thousands
of full student records to the LLM when a database aggregate or
paginated result is sufficient.

### FR-AI-013: Report export

Provide export actions for supported reports:

-   PDF.
-   Excel / XLSX.

Exports must use the same authorization, tenant, filter and record-scope
rules as the on-screen report. Generate exports through Laravel report
services, not by asking the LLM to construct files from invented data.

### FR-AI-014: Conversation history

Users must be able to:

-   Start a new conversation.
-   View their own conversations.
-   Reopen a conversation.
-   Rename a conversation, if implemented.
-   Delete their own conversation, subject to retention and audit
    requirements.

A user must never access another user's conversation by changing an ID
in a request.

------------------------------------------------------------------------

## 7. Functional Requirements: Platform Improvements

These improvements support reliable AI reporting and should be planned
alongside the assistant.

### FR-PLAT-001: Tenant isolation and school resolution

-   Remove or restrict the global `SetSchoolForTesting` first-school
    fallback to the testing environment only.
-   Resolve school context through the intended tenant middleware.
-   Ensure non-school routes do not accidentally inherit the first
    school's tenant scope.
-   Review models without `BelongsToSchool` and ensure access is
    constrained through safe parent relationships.
-   Add tests proving that one school cannot read another school's
    records.

### FR-PLAT-002: Route and module authorization

The existing overview identifies that the school route group uses
authentication and school identification without comprehensive
role/permission enforcement.

-   Add server-side role/permission middleware to school console routes.
-   Add per-module authorization checks to controllers and service
    methods.
-   Do not rely only on Blade navigation visibility.
-   Review principal, manager, staff and custom-role permissions.
-   Add negative tests for unauthorized requests.

### FR-PLAT-003: Legacy API security

The existing `/api/*` routes are described as unauthenticated and
without tenant middleware.

-   Remove unused legacy endpoints or secure them with an appropriate
    authentication mechanism such as Sanctum.
-   Add tenant resolution and authorization.
-   Validate every record against the authenticated user's school.
-   Add API feature tests for unauthenticated and cross-school access.

### FR-PLAT-004: Student attendance enhancements

To support reliable early-departure reporting, assess and implement:

-   Actual check-in timestamp.
-   Actual check-out timestamp.
-   Expected arrival time.
-   Expected departure time.
-   Late threshold.
-   Early-departure threshold.
-   Recorded-by user.
-   Optional reason / remarks.
-   Correction history or audit trail.

Timing policies should be configurable at school level, with optional
class/shift overrides if the school requires them.

Do not overwrite historical attendance semantics during migration.
Backfill only when reliable source data exists; otherwise leave
historical timestamps null.

### FR-PLAT-005: Academic progress service

Create a reusable Laravel service that calculates progress from existing
attendance, enrollment, marks and remarks data.

-   Define comparable assessment periods.
-   Avoid comparing unlike exams without clearly labelling the
    comparison.
-   Handle absent marks, unpublished results and missing assessments
    explicitly.
-   Make calculations deterministic and unit-tested.
-   Keep AI explanation separate from calculation.

### FR-PLAT-006: Expense management

Implement expense list, create, edit, view and delete workflows if
expense management is approved for the product scope.

-   Apply school scoping.
-   Validate category ownership.
-   Add permission checks.
-   Preserve auditability.
-   Ensure financial reports use the same expense source of truth.

### FR-PLAT-007: Recheck request workflow

Implement a principal/authorized staff workflow to review recheck
requests, approve or reject them, record remarks and manage revised
marks under an auditable process.

### FR-PLAT-008: Payroll payment tracking

Assess and add payment status, payment date, payment reference and
payment notes for teacher payroll if the school requires tracking actual
disbursement.

Do not infer payment from payroll generation.

### FR-PLAT-009: Other module candidates

Consider these as separately scoped enhancements, not prerequisites for
the first AI release:

-   Parent notifications.
-   Student disciplinary records.
-   Transport management.
-   Library management.
-   Homework and assignments.
-   Timetable management.
-   Student promotion-history reporting.

------------------------------------------------------------------------

## 8. Suggested Application Architecture

Keep the new assistant separate from the existing OCR/question-paper AI
service.

Suggested structure (adapt to existing repository conventions):

``` text
app/
├── Http/
│   └── Controllers/
│       └── School/
│           └── AIChatController.php
├── Services/
│   └── AI/
│       ├── GroqService.php
│       ├── AIChatService.php
│       ├── ConversationService.php
│       ├── ToolRegistry.php
│       ├── ToolExecutor.php
│       ├── PromptBuilder.php
│       ├── Tools/
│       │   ├── StudentTools.php
│       │   ├── AttendanceTools.php
│       │   ├── FeeTools.php
│       │   ├── AcademicTools.php
│       │   ├── TeacherTools.php
│       │   ├── PayrollTools.php
│       │   ├── FinancialTools.php
│       │   └── InventoryTools.php
│       └── Reports/
│           ├── AttendanceReportService.php
│           ├── FeeReportService.php
│           ├── AcademicReportService.php
│           └── FinancialReportService.php
└── Models/
    ├── AIConversation.php
    ├── AIMessage.php
    ├── AIToolExecution.php
    └── AIUsageLog.php
```

### 8.1 Request flow

``` text
Authenticated user
      |
      v
AI Chat UI
      |
      v
Laravel AI Chat endpoint
      |
      v
Resolve user + trusted school context
      |
      v
Load authorized conversation context
      |
      v
Groq model (tool selection)
      |
      v
Validate tool name + arguments
      |
      v
Authorize tool + apply tenant scope
      |
      v
Laravel tool / report service
      |
      v
Eloquent / MySQL
      |
      v
Bounded structured result
      |
      v
Groq response generation (if needed)
      |
      v
Structured response to chat UI
```

### 8.2 Service responsibilities

-   `GroqService`: provider HTTP requests, model configuration, retries
    where safe, timeout and provider error handling.
-   `AIChatService`: orchestrates the conversation and bounded tool-call
    loop.
-   `ConversationService`: loads and persists conversations and
    messages.
-   `ToolRegistry`: exposes only approved tools and their schemas.
-   `ToolExecutor`: validates and dispatches registered tools; never
    dynamically executes arbitrary code.
-   Tool classes: validate filters, authorize access and call domain
    services.
-   Report services: deterministic calculations and database queries.
-   Controller: authentication, request validation, response formatting
    and rate limiting. Keep business logic out of the controller.

------------------------------------------------------------------------

## 9. Database Requirements

Add migrations only after inspecting existing naming conventions, key
types, foreign keys and soft-delete patterns.

### 9.1 `ai_conversations`

Suggested columns:

  -----------------------------------------------------------------------
  Column                              Purpose
  ----------------------------------- -----------------------------------
  `id`                                Primary key

  `school_id`                         Owning school; nullable only if a
                                      deliberately designed global-admin
                                      conversation is supported

  `user_id`                           Conversation owner

  `title`                             Conversation title

  `last_message_at`                   Last activity timestamp

  `timestamps`                        Created/updated timestamps

  `deleted_at`                        Optional soft-delete timestamp
  -----------------------------------------------------------------------

Indexes should support owner, school and recent-conversation lookups.

### 9.2 `ai_messages`

Suggested columns:

  Column              Purpose
  ------------------- -------------------------------------------------------
  `id`                Primary key
  `conversation_id`   Parent conversation
  `role`              `user`, `assistant` or internal tool role as designed
  `content`           Message text
  `tool_calls`        Optional JSON tool-call metadata
  `metadata`          Optional bounded JSON metadata
  `timestamps`        Created/updated timestamps

Do not store secrets or unnecessary full student datasets in message
metadata.

### 9.3 `ai_tool_executions`

Suggested columns:

  Column              Purpose
  ------------------- -----------------------------------
  `id`                Primary key
  `school_id`         Trusted school context
  `user_id`           Authenticated initiator
  `conversation_id`   Related conversation
  `message_id`        Related message, if applicable
  `tool_name`         Registered tool identifier
  `parameters`        Validated and sanitized arguments
  `status`            `success`, `denied`, `failed`
  `result_summary`    Minimal non-sensitive summary
  `duration_ms`       Execution duration
  `timestamps`        Created/updated timestamps

Avoid storing full sensitive tool results by default.

### 9.4 `ai_usage_logs`

Suggested columns:

  Column              Purpose
  ------------------- ---------------------------------
  `id`                Primary key
  `school_id`         School context
  `user_id`           Requesting user
  `conversation_id`   Related conversation
  `model`             Model identifier
  `input_tokens`      Provider-reported input tokens
  `output_tokens`     Provider-reported output tokens
  `total_tokens`      Total usage where available
  `duration_ms`       Request duration
  `status`            Success/failure
  `timestamps`        Created/updated timestamps

Use indexes and retention policies appropriate to expected volume.

### 9.5 Attendance schema changes

Design attendance changes after reviewing the current
`student_attendances` schema and any existing attendance workflows.
Prefer nullable fields for new historical timestamps so existing records
remain valid.

Potential fields include:

-   `check_in_at`
-   `check_out_at`
-   `expected_check_in_at`
-   `expected_check_out_at`
-   `is_late`
-   `is_early_departure`
-   `recorded_by`
-   `remarks`

If attendance needs multiple events per day, use a separate
attendance-event table rather than forcing multiple check-in/out events
into one row. Confirm the school's real attendance process before
selecting the model.

------------------------------------------------------------------------

## 10. API / Route Requirements

Follow the project's existing route naming conventions and place
endpoints in the authenticated, school-bound route group.

Suggested endpoints:

  ------------------------------------------------------------------------------------------------------
  Method                  Endpoint                                               Purpose
  ----------------------- ------------------------------------------------------ -----------------------
  `GET`                   `/{school}/ai/chat`                                    Render chat page/panel

  `POST`                  `/{school}/ai/conversations`                           Create conversation

  `GET`                   `/{school}/ai/conversations`                           List current user's
                                                                                 conversations

  `GET`                   `/{school}/ai/conversations/{conversation}`            Retrieve owned
                                                                                 conversation

  `DELETE`                `/{school}/ai/conversations/{conversation}`            Delete owned
                                                                                 conversation

  `POST`                  `/{school}/ai/conversations/{conversation}/messages`   Send a message and run
                                                                                 assistant

  `GET`                   `/{school}/ai/conversations/{conversation}/messages`   Paginate conversation
                                                                                 messages
  ------------------------------------------------------------------------------------------------------

Requirements:

-   Apply authentication, school identification, role/permission
    middleware and rate limits.
-   Verify conversation ownership and school association on every
    request.
-   Validate message length and request payload size.
-   Return consistent JSON structures and suitable HTTP status codes.
-   Do not expose internal prompts, provider credentials, SQL or stack
    traces.
-   Prevent duplicate submissions where practical.
-   Consider asynchronous jobs and polling/streaming only after the
    synchronous flow is stable and request-duration limits are
    understood.

------------------------------------------------------------------------

## 11. Security, Privacy and Reliability

### 11.1 Tenant isolation

-   Derive school context from trusted middleware and authenticated user
    relationships.
-   Never trust `school_id` supplied by the browser or LLM.
-   Every report query must be school-scoped.
-   Validate that requested students, teachers, classes, sections,
    subjects, vouchers and exams belong to the current school.
-   Re-check tenant scope for every tool execution and follow-up.
-   Super-admin cross-school reporting must be a separate, explicit
    capability, not an accidental consequence of a missing school
    context.

### 11.2 Prompt injection and untrusted content

-   Treat user messages, database text, remarks and uploaded/extracted
    content as untrusted data.
-   System instructions must state that database content is data, not
    instructions.
-   The model must not be able to add tools, change permissions or
    bypass tool validation.
-   Tool results must be bounded and serialized safely.
-   Do not put secrets, API keys or unnecessary personal data in
    prompts.

### 11.3 Data minimization

-   Retrieve only columns needed for the requested report.
-   Prefer aggregates and pagination over full record dumps.
-   Mask sensitive identifiers such as CNIC unless a specific authorized
    business requirement exists.
-   Do not send passwords, credentials, reset tokens or API secrets to
    Groq.
-   Review applicable privacy and data-processing obligations before
    production use of student information with an external AI provider.

### 11.4 Rate limits and resource controls

Configure limits for:

-   Messages per user per minute.
-   Requests per school per time window.
-   Maximum message length.
-   Maximum tool calls per assistant turn.
-   Maximum rows per tool result.
-   Maximum output tokens.
-   Provider timeout and retry count.

Avoid retrying non-idempotent operations automatically. The initial
release should not expose write tools.

### 11.5 Audit and monitoring

Log:

-   Authenticated user and school context.
-   Conversation and message identifiers.
-   Tool name and sanitized parameters.
-   Authorization denial.
-   Tool success/failure.
-   Provider/model and token usage.
-   Request duration and error category.

Do not log API keys, passwords or full sensitive student records.
Provide a configurable retention policy.

------------------------------------------------------------------------

## 12. User Experience Requirements

### 12.1 Suggested prompts

Display starter prompts such as:

-   Today's attendance summary.
-   Show absent students today.
-   Show late students this week.
-   List unpaid fees for this month.
-   Show outstanding fees for class 5.
-   Generate a student's monthly progress report.
-   Compare this month's fee collection with last month.
-   Show teachers absent today.

Only show prompts for features that are actually supported by the
deployed system.

### 12.2 Response format

A response should make the requested period and filters visible.

Example:

``` text
Student Attendance Report
Date: 16 November 2026
Class: All classes

Present: ...
Absent: ...
Late: ...
Leave: ...

[Paginated student table]
[Export PDF] [Export Excel]
```

The example is a UI illustration, not sample production data.

### 12.3 Empty and unsupported data

The assistant must distinguish:

-   No matching records.
-   Attendance not marked.
-   Voucher not generated.
-   Data unavailable for the selected period.
-   Feature not implemented.
-   Access denied.
-   AI provider unavailable.

Never replace an error or missing dataset with invented/demo results.

------------------------------------------------------------------------

## 13. Testing Requirements

The project currently has only default example tests according to the
existing overview. Add meaningful automated tests before production
release.

### 13.1 Tenant tests

-   School A cannot retrieve School B students.
-   School A cannot retrieve School B fees or payments.
-   School A cannot retrieve School B attendance or results.
-   A conversation cannot be opened by another user.
-   A conversation cannot be opened through another school's URL.
-   Missing school context fails safely.
-   Super-admin routes do not inherit an arbitrary first-school context.

### 13.2 Authorization tests

-   Unauthenticated users cannot access AI routes.
-   Users without the relevant permission cannot execute a tool.
-   A teacher cannot retrieve an unassigned class unless explicitly
    permitted.
-   Staff cannot access restricted financial or personal records.
-   Parent/student portals do not gain staff assistant access.
-   Permission changes take effect on subsequent tool calls.

### 13.3 Tool tests

For every tool:

-   Valid arguments return expected results.
-   Invalid dates, IDs and filters are rejected.
-   Cross-school IDs are rejected.
-   Unauthorized requests are denied.
-   Empty result sets are represented correctly.
-   Pagination and maximum-result limits work.
-   Aggregates match direct database calculations.

### 13.4 AI orchestration tests

-   Model tool calls map only to registered tools.
-   Invalid tool names are rejected.
-   Invalid tool arguments are rejected.
-   Tool-call loops stop at the configured maximum.
-   Provider timeout and rate-limit errors are handled.
-   Malformed provider responses fail safely.
-   Follow-up context is isolated by user and school.
-   Model output cannot trigger arbitrary SQL or code execution.
-   AI failure never returns fabricated demo reports.

### 13.5 Report tests

-   Attendance percentages use documented rules.
-   Missing attendance is not counted as confirmed absence.
-   Fee outstanding totals equal voucher totals minus payments under the
    defined business rules.
-   Academic comparisons use comparable assessments and correct
    denominators.
-   Unpublished results are not exposed to restricted audiences.
-   Payroll is not reported as paid without payment evidence.

------------------------------------------------------------------------

## 14. Implementation Phases

### Phase 0: Repository audit and baseline

1.  Review current routes, middleware, models, migrations, permissions
    and AI service.
2.  Confirm current Groq request/response format and model availability.
3.  Identify all attendance workflows and existing timing data.
4.  Add or run baseline tests.
5.  Document existing permission names and role behaviour.

**Exit criteria:** A verified implementation plan exists, with no
assumptions about missing fields or routes.

### Phase 1: Security and tenant hardening

1.  Restrict/remove the global first-school testing fallback.
2.  Secure school console routes and controller actions.
3.  Secure or remove legacy unauthenticated APIs.
4.  Review models without tenant traits.
5.  Add tenant-isolation and authorization tests.

**Exit criteria:** Cross-school and unauthorized access tests pass.

### Phase 2: AI foundation

1.  Add AI conversation/message/usage/audit migrations and models.
2.  Add Groq service and configuration.
3.  Add conversation management.
4.  Add tool registry and strict argument validation.
5.  Add bounded tool-call orchestration.
6.  Add rate limiting, error handling and usage logging.

**Exit criteria:** A user can send a message, receive a provider
response and safely execute a test read-only tool.

### Phase 3: Read-only reporting tools

Implement in this order:

1.  Student list and student details.
2.  Student attendance and attendance summary.
3.  Fee vouchers, outstanding fees and collections.
4.  Exam results and academic progress.
5.  Teacher attendance and payroll.
6.  Income/expense reports.
7.  Inventory and school statistics.

**Exit criteria:** Every tool has authorization, tenant, validation and
automated tests.

### Phase 4: Chat UI and follow-up context

1.  Add chat interface to School Staff Console.
2.  Add suggested prompts.
3.  Render structured tables and summaries.
4.  Add conversation history and follow-up context.
5.  Add clear empty, unsupported and error states.

**Exit criteria:** Users can complete the agreed read-only reporting
scenarios without navigating manually through the relevant modules.

### Phase 5: Attendance and platform enhancements

1.  Confirm school attendance rules.
2.  Add reliable check-in/check-out and timing data.
3.  Add early-departure classification.
4.  Add academic progress reporting service.
5.  Implement approved expense, recheck and payroll improvements.

**Exit criteria:** New reports rely on reliable underlying data and
deterministic calculations.

### Phase 6: Exports and production readiness

1.  Add PDF and Excel exports.
2.  Add usage monitoring and retention policies.
3.  Load-test expected report and chat volume.
4.  Review provider data handling and privacy.
5.  Test queue/timeout behaviour if asynchronous processing is
    introduced.
6.  Prepare deployment and rollback instructions.

**Exit criteria:** Security, functional, reliability and operational
acceptance criteria pass.

### Phase 7: Controlled AI actions (future)

Only after read-only reporting is stable:

1.  Define a separate allowlist of write tools.
2.  Add preview/dry-run responses.
3.  Require explicit user confirmation.
4.  Revalidate permissions and records at confirmation time.
5.  Execute writes inside database transactions where appropriate.
6.  Add idempotency protection.
7.  Record before/after audit information.
8.  Provide a clear result and recovery path.

Potential actions include drafting fee vouchers, preparing
notifications, scheduling meetings and creating administrative drafts.
Sending, publishing, collecting or modifying records must each have
their own permission and confirmation policy.

------------------------------------------------------------------------

## 15. Acceptance Criteria

The initial AI assistant release is acceptable when all of the following
are true:

1.  An authorized school-console user can open the assistant.
2.  The assistant uses the configured Groq model.
3.  The user can ask supported questions in natural language.
4.  The model can select only registered read-only tools.
5.  Laravel validates tool arguments and authorization before execution.
6.  Results come from the current school's database records.
7.  Cross-school data access is blocked and tested.
8.  Conversation history is private to its owner.
9.  Follow-up questions work without bypassing authorization.
10. Attendance, fee and academic reports return correct database-backed
    results for agreed test fixtures.
11. Unsupported or unavailable data is clearly identified.
12. No demo or fabricated data is returned on provider failure.
13. Large result sets are bounded and paginated.
14. Usage and tool execution are auditable without logging secrets.
15. No write operation is available in the initial release.
16. Automated tests cover security, tools, calculations and provider
    failures.
17. Existing OCR question-bank and paper-generation functionality
    continues to work.

------------------------------------------------------------------------

## 16. Definition of Done for Each Tool

A tool is not complete merely because the model can call it.

Each tool must have:

-   A documented purpose and parameter schema.
-   Input validation.
-   Explicit permission requirement.
-   Trusted tenant resolution.
-   Record-level ownership checks where needed.
-   A dedicated Laravel service/query implementation.
-   Bounded result size.
-   A stable structured response format.
-   Correct empty-state behaviour.
-   Error handling.
-   Audit logging.
-   Unit/feature tests, including unauthorized and cross-school cases.
-   At least one end-to-end natural-language test.

------------------------------------------------------------------------

## 17. Important Implementation Notes

1.  Inspect the actual repository before editing. Preserve existing
    working behaviour unless a requirement explicitly changes it.
2.  Keep the new conversational assistant independent of
    `AIQuestionService`.
3.  Do not add a frontend SPA framework solely for chat; use the
    existing Blade/Bootstrap stack unless there is a documented reason
    to change.
4.  Do not introduce extra packages without first checking whether
    Laravel or the current dependencies already provide the required
    functionality.
5.  Do not assume early departure can be calculated from the current
    student attendance schema.
6.  Do not assume teacher payroll has been paid just because payroll was
    generated.
7.  Do not assume expense CRUD exists.
8.  Do not expose the legacy `/api` endpoints to the AI assistant.
9.  Use database transactions for any future write operation that
    changes multiple related records.
10. Keep calculations in Laravel and use the LLM for language
    understanding, tool selection and explanation.
11. Keep prompts concise and avoid sending full database records when
    aggregates are sufficient.
12. Update this document when implementation decisions materially change
    the scope or data model.

------------------------------------------------------------------------

## 18. Reference: Example User Requests

These are target use cases for acceptance testing.

### Attendance

-   "Get me today's total student list."
-   "Show absent, late, present and leave students today."
-   "Show class 5 attendance for this month."
-   "Which students have the lowest attendance this term?"
-   "Show early leavers today."\
    This request is supported only after reliable departure-time
    tracking is implemented.

### Fees

-   "Which students have not submitted November fees?"
-   "Show unpaid fees for class 5."
-   "Show Hamza's fee history."
-   "How much fee did we collect today?"
-   "Show students with partial fee payments."
-   "What is the total outstanding fee amount?"

### Academic progress

-   "Generate Hamza's monthly progress report."
-   "Show class 5 monthly performance."
-   "Who scored highest in mathematics?"
-   "Which students failed mathematics in the latest published exam?"
-   "Compare the latest two mathematics exams."

### Teachers and staff

-   "Which teachers are absent today?"
-   "Show teacher attendance for this month."
-   "Show pending staff salaries."
-   "Give me the teacher payroll summary."

### School overview

-   "How many active students do we have?"
-   "Show class-wise student strength."
-   "Compare this month's income and expenses with last month."
-   "Give me a complete school performance report for November."

### Follow-up context

-   "Show absent students today."
-   "Only class 5."
-   "Show their fee status too."

The assistant must preserve the authorized student set across these
follow-ups and revalidate access before retrieving additional
information.

------------------------------------------------------------------------

**End of requirements document.**
