<?php

namespace App\Services\AI\Tools;

use App\Exceptions\AIAuthorizationException;
use App\Models\School;
use App\Models\StaffSalary;
use App\Models\TeacherPayroll;
use App\Models\User;

class PayrollTools
{
    public function getTeacherPayrollReport(array $args, User $user, School $school): array
    {
        if (!$user->can('view payroll')) {
            throw new AIAuthorizationException();
        }

        $month = (int) ($args['month'] ?? 0);
        $year  = (int) ($args['year']  ?? 0);

        if (!$month || !$year) {
            throw new \InvalidArgumentException('month and year are required.');
        }

        $payrolls = TeacherPayroll::with('teacher')
            ->where('school_id', $school->id)
            ->where('month', $month)
            ->where('year', $year)
            ->get();

        return [
            'month'       => $month,
            'year'        => $year,
            'count'       => $payrolls->count(),
            'total_gross' => $payrolls->sum('gross_salary'),
            'total_net'   => $payrolls->sum('net_salary'),
            'total_deductions' => $payrolls->sum('deduction'),
            'note'        => 'This shows calculated payroll amounts. Payment confirmation is not tracked in the current system.',
            'data'        => $payrolls->map(fn($p) => [
                'teacher_id'      => $p->teacher_id,
                'teacher_name'    => $p->teacher?->name,
                'gross_salary'    => $p->gross_salary,
                'deduction'       => $p->deduction,
                'net_salary'      => $p->net_salary,
                'working_minutes' => $p->total_minutes,
            ])->values()->toArray(),
        ];
    }

    public function getStaffSalaryReport(array $args, User $user, School $school): array
    {
        if (!$user->can('view payroll')) {
            throw new AIAuthorizationException();
        }

        $month = (int) ($args['month'] ?? 0);
        $year  = (int) ($args['year']  ?? 0);

        if (!$month || !$year) {
            throw new \InvalidArgumentException('month and year are required.');
        }

        $salaries = StaffSalary::with('staff')
            ->where('school_id', $school->id)
            ->where('month', $month)
            ->where('year', $year)
            ->get();

        return [
            'month'          => $month,
            'year'           => $year,
            'count'          => $salaries->count(),
            'total_net'      => $salaries->sum('net_salary'),
            'paid_count'     => $salaries->where('status', 'paid')->count(),
            'pending_count'  => $salaries->where('status', 'pending')->count(),
            'data'           => $salaries->map(fn($s) => [
                'staff_id'    => $s->staff_id,
                'staff_name'  => $s->staff?->name,
                'net_salary'  => $s->net_salary,
                'status'      => $s->status,
                'paid_date'   => $s->paid_date,
            ])->values()->toArray(),
        ];
    }
}
