<?php

namespace App\Services\AI;

/**
 * Central registry of all approved read-only AI tools.
 *
 * The LLM may only select from tools listed here.
 * Adding a tool here also exposes its JSON schema to the model.
 */
class ToolRegistry
{
    /**
     * Returns the list of tool definitions in OpenAI function-calling format.
     */
    public function getDefinitions(): array
    {
        return [
            $this->studentList(),
            $this->studentDetails(),
            $this->studentAttendance(),
            $this->absentStudents(),
            $this->lateStudents(),
            $this->attendanceSummary(),
            $this->unpaidFees(),
            $this->partialFees(),
            $this->studentFeeHistory(),
            $this->feeCollectionReport(),
            $this->outstandingFeeSummary(),
            $this->examResults(),
            $this->studentProgress(),
            $this->classPerformance(),
            $this->teacherAttendance(),
            $this->teacherPayrollReport(),
            $this->staffSalaryReport(),
            $this->incomeExpenseReport(),
            $this->schoolStatistics(),
            $this->inventoryReport(),
        ];
    }

    /**
     * Returns the set of valid tool names.
     */
    public function getToolNames(): array
    {
        return array_map(fn($t) => $t['function']['name'], $this->getDefinitions());
    }

    /**
     * Check if a tool name is registered.
     */
    public function isRegistered(string $name): bool
    {
        return in_array($name, $this->getToolNames(), true);
    }

    // ─────────────────────── Tool definitions ────────────────────────

    private function studentList(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_student_list',
                'description' => 'List students with optional filters. Returns basic profile and enrollment info.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'class_id'   => ['type' => 'integer', 'description' => 'Filter by class ID.'],
                        'section_id' => ['type' => 'integer', 'description' => 'Filter by section ID.'],
                        'status'     => ['type' => 'string', 'enum' => ['active', 'inactive'], 'description' => 'Student status filter.'],
                        'search'     => ['type' => 'string', 'description' => 'Search by name or roll number.'],
                        'page'       => ['type' => 'integer', 'description' => 'Page number (default 1).'],
                    ],
                    'required' => [],
                ],
            ],
        ];
    }

    private function studentDetails(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_student_details',
                'description' => 'Get full profile and current enrollment for a specific student.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'student_id' => ['type' => 'integer', 'description' => 'The student ID.'],
                    ],
                    'required' => ['student_id'],
                ],
            ],
        ];
    }

    private function studentAttendance(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_student_attendance',
                'description' => 'Get attendance records for a student or group. Supports date range, class, section filters.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'student_id' => ['type' => 'integer', 'description' => 'Specific student ID (optional).'],
                        'class_id'   => ['type' => 'integer', 'description' => 'Filter by class.'],
                        'section_id' => ['type' => 'integer', 'description' => 'Filter by section.'],
                        'date_from'  => ['type' => 'string', 'description' => 'Start date (YYYY-MM-DD).'],
                        'date_to'    => ['type' => 'string', 'description' => 'End date (YYYY-MM-DD).'],
                        'date'       => ['type' => 'string', 'description' => 'Single date (YYYY-MM-DD).'],
                        'status'     => ['type' => 'string', 'enum' => ['present', 'absent', 'late', 'leave'], 'description' => 'Filter by attendance status.'],
                        'page'       => ['type' => 'integer', 'description' => 'Page number.'],
                    ],
                    'required' => [],
                ],
            ],
        ];
    }

    private function absentStudents(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_absent_students',
                'description' => 'Get students who were absent on a specific date or date range.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date'       => ['type' => 'string', 'description' => 'Single date (YYYY-MM-DD). Defaults to today.'],
                        'date_from'  => ['type' => 'string', 'description' => 'Start date for range.'],
                        'date_to'    => ['type' => 'string', 'description' => 'End date for range.'],
                        'class_id'   => ['type' => 'integer', 'description' => 'Filter by class.'],
                        'section_id' => ['type' => 'integer', 'description' => 'Filter by section.'],
                    ],
                    'required' => [],
                ],
            ],
        ];
    }

    private function lateStudents(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_late_students',
                'description' => 'Get students who were marked late on a specific date.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date'       => ['type' => 'string', 'description' => 'Date (YYYY-MM-DD). Defaults to today.'],
                        'class_id'   => ['type' => 'integer', 'description' => 'Filter by class.'],
                        'section_id' => ['type' => 'integer', 'description' => 'Filter by section.'],
                    ],
                    'required' => [],
                ],
            ],
        ];
    }

    private function attendanceSummary(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_attendance_summary',
                'description' => 'Get attendance counts and percentages for a date range, optionally by class or section.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date_from'  => ['type' => 'string', 'description' => 'Start date (YYYY-MM-DD).'],
                        'date_to'    => ['type' => 'string', 'description' => 'End date (YYYY-MM-DD).'],
                        'class_id'   => ['type' => 'integer', 'description' => 'Filter by class.'],
                        'section_id' => ['type' => 'integer', 'description' => 'Filter by section.'],
                    ],
                    'required' => ['date_from', 'date_to'],
                ],
            ],
        ];
    }

    private function unpaidFees(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_unpaid_fees',
                'description' => 'Get students with unpaid fee vouchers, optionally filtered by class, month and year.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'month'      => ['type' => 'integer', 'description' => 'Month (1-12).'],
                        'year'       => ['type' => 'integer', 'description' => 'Year (e.g. 2026).'],
                        'class_id'   => ['type' => 'integer', 'description' => 'Filter by class.'],
                        'section_id' => ['type' => 'integer', 'description' => 'Filter by section.'],
                        'page'       => ['type' => 'integer', 'description' => 'Page number.'],
                    ],
                    'required' => [],
                ],
            ],
        ];
    }

    private function partialFees(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_partial_fees',
                'description' => 'Get students with partially paid fee vouchers.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'month'      => ['type' => 'integer', 'description' => 'Month (1-12).'],
                        'year'       => ['type' => 'integer', 'description' => 'Year.'],
                        'class_id'   => ['type' => 'integer', 'description' => 'Filter by class.'],
                        'page'       => ['type' => 'integer', 'description' => 'Page number.'],
                    ],
                    'required' => [],
                ],
            ],
        ];
    }

    private function studentFeeHistory(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_student_fee_history',
                'description' => 'Get fee vouchers and payment history for a specific student.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'student_id' => ['type' => 'integer', 'description' => 'The student ID.'],
                        'year'       => ['type' => 'integer', 'description' => 'Filter by year.'],
                    ],
                    'required' => ['student_id'],
                ],
            ],
        ];
    }

    private function feeCollectionReport(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_fee_collection_report',
                'description' => 'Get fee collection totals for a date range, with optional breakdown by payment method.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date_from' => ['type' => 'string', 'description' => 'Start date (YYYY-MM-DD).'],
                        'date_to'   => ['type' => 'string', 'description' => 'End date (YYYY-MM-DD).'],
                    ],
                    'required' => ['date_from', 'date_to'],
                ],
            ],
        ];
    }

    private function outstandingFeeSummary(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_outstanding_fee_summary',
                'description' => 'Get total outstanding fee balances and counts, optionally by class.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'month'    => ['type' => 'integer', 'description' => 'Month filter.'],
                        'year'     => ['type' => 'integer', 'description' => 'Year filter.'],
                        'class_id' => ['type' => 'integer', 'description' => 'Filter by class.'],
                    ],
                    'required' => [],
                ],
            ],
        ];
    }

    private function examResults(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_exam_results',
                'description' => 'Get published exam results for a class, section, or student.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'exam_id'    => ['type' => 'integer', 'description' => 'Specific exam ID.'],
                        'student_id' => ['type' => 'integer', 'description' => 'Specific student ID.'],
                        'class_id'   => ['type' => 'integer', 'description' => 'Filter by class.'],
                        'section_id' => ['type' => 'integer', 'description' => 'Filter by section.'],
                        'subject_id' => ['type' => 'integer', 'description' => 'Filter by subject.'],
                        'page'       => ['type' => 'integer', 'description' => 'Page number.'],
                    ],
                    'required' => [],
                ],
            ],
        ];
    }

    private function studentProgress(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_student_progress',
                'description' => 'Get a comprehensive academic progress summary for a student including marks, attendance and remarks.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'student_id' => ['type' => 'integer', 'description' => 'The student ID.'],
                        'session_id' => ['type' => 'integer', 'description' => 'Academic session ID (defaults to current).'],
                    ],
                    'required' => ['student_id'],
                ],
            ],
        ];
    }

    private function classPerformance(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_class_performance',
                'description' => 'Get academic performance summary for a class, section, or by subject.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'class_id'   => ['type' => 'integer', 'description' => 'Class ID.'],
                        'section_id' => ['type' => 'integer', 'description' => 'Section ID.'],
                        'exam_id'    => ['type' => 'integer', 'description' => 'Specific exam.'],
                        'subject_id' => ['type' => 'integer', 'description' => 'Subject filter.'],
                    ],
                    'required' => ['class_id'],
                ],
            ],
        ];
    }

    private function teacherAttendance(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_teacher_attendance',
                'description' => 'Get teacher attendance records for a date or date range.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date'      => ['type' => 'string', 'description' => 'Single date (YYYY-MM-DD). Defaults to today.'],
                        'date_from' => ['type' => 'string', 'description' => 'Start date.'],
                        'date_to'   => ['type' => 'string', 'description' => 'End date.'],
                        'status'    => ['type' => 'string', 'enum' => ['present', 'absent', 'leave'], 'description' => 'Status filter.'],
                    ],
                    'required' => [],
                ],
            ],
        ];
    }

    private function teacherPayrollReport(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_teacher_payroll_report',
                'description' => 'Get teacher payroll summary for a month and year. Note: this shows calculated payroll, not confirmed payment.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'month' => ['type' => 'integer', 'description' => 'Month (1-12).'],
                        'year'  => ['type' => 'integer', 'description' => 'Year.'],
                    ],
                    'required' => ['month', 'year'],
                ],
            ],
        ];
    }

    private function staffSalaryReport(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_staff_salary_report',
                'description' => 'Get staff salary status for a month and year.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'month' => ['type' => 'integer', 'description' => 'Month (1-12).'],
                        'year'  => ['type' => 'integer', 'description' => 'Year.'],
                    ],
                    'required' => ['month', 'year'],
                ],
            ],
        ];
    }

    private function incomeExpenseReport(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_income_expense_report',
                'description' => 'Get income and expense totals for a date range.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'date_from' => ['type' => 'string', 'description' => 'Start date (YYYY-MM-DD).'],
                        'date_to'   => ['type' => 'string', 'description' => 'End date (YYYY-MM-DD).'],
                    ],
                    'required' => ['date_from', 'date_to'],
                ],
            ],
        ];
    }

    private function schoolStatistics(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_school_statistics',
                'description' => 'Get school KPIs: total/active students, teachers, staff, class-wise student counts.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => new \stdClass(),
                    'required' => [],
                ],
            ],
        ];
    }

    private function inventoryReport(): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => 'get_inventory_report',
                'description' => 'Get inventory summary including low-stock items.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'category_id' => ['type' => 'integer', 'description' => 'Filter by category.'],
                        'status'      => ['type' => 'string', 'enum' => ['available', 'low_stock', 'out_of_stock'], 'description' => 'Stock status filter.'],
                    ],
                    'required' => [],
                ],
            ],
        ];
    }
}
