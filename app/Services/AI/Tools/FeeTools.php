<?php

namespace App\Services\AI\Tools;

use App\Exceptions\AIAuthorizationException;
use App\Models\FeeVoucher;
use App\Models\Payment;
use App\Models\School;
use App\Models\Student;
use App\Models\User;

class FeeTools
{
    public function getUnpaidFees(array $args, User $user, School $school): array
    {
        if (!$user->can('view fee')) {
            throw new AIAuthorizationException();
        }

        $query = FeeVoucher::with(['student', 'student.currentEnrollment.schoolClass'])
            ->where('school_id', $school->id)
            ->where('status', 'unpaid');

        $this->applyVoucherFilters($query, $args);

        $perPage = min((int) config('ai.chat.max_tool_result_rows', 100), 50);
        $page    = max(1, (int) ($args['page'] ?? 1));
        $paginated = $query->orderByDesc('created_at')->paginate($perPage, ['*'], 'page', $page);

        return [
            'status'       => 'unpaid',
            'total'        => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'data'         => $paginated->map(fn($v) => [
                'voucher_id'     => $v->id,
                'student_name'   => $v->student?->name,
                'class'          => $v->student?->currentEnrollment?->schoolClass?->name,
                'month'          => $v->month,
                'year'           => $v->year,
                'total_amount'   => $v->total_amount,
                'paid_amount'    => $v->paid_amount,
                'remaining'      => $v->remaining,
                'due_date'       => $v->due_date,
            ])->values()->toArray(),
        ];
    }

    public function getPartialFees(array $args, User $user, School $school): array
    {
        if (!$user->can('view fee')) {
            throw new AIAuthorizationException();
        }

        $query = FeeVoucher::with(['student', 'student.currentEnrollment.schoolClass'])
            ->where('school_id', $school->id)
            ->where('status', 'partial');

        $this->applyVoucherFilters($query, $args);

        $perPage = min((int) config('ai.chat.max_tool_result_rows', 100), 50);
        $page    = max(1, (int) ($args['page'] ?? 1));
        $paginated = $query->orderByDesc('created_at')->paginate($perPage, ['*'], 'page', $page);

        return [
            'status'       => 'partial',
            'total'        => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'data'         => $paginated->map(fn($v) => [
                'voucher_id'   => $v->id,
                'student_name' => $v->student?->name,
                'class'        => $v->student?->currentEnrollment?->schoolClass?->name,
                'month'        => $v->month,
                'year'         => $v->year,
                'total_amount' => $v->total_amount,
                'paid_amount'  => $v->paid_amount,
                'remaining'    => $v->remaining,
            ])->values()->toArray(),
        ];
    }

    public function getStudentFeeHistory(array $args, User $user, School $school): array
    {
        if (!$user->can('view fee')) {
            throw new AIAuthorizationException();
        }

        $studentId = (int) ($args['student_id'] ?? 0);
        if (!$studentId) {
            throw new \InvalidArgumentException('student_id is required.');
        }

        // Verify student belongs to this school
        $student = Student::where('school_id', $school->id)->find($studentId);
        if (!$student) {
            return ['error' => false, 'message' => 'Student not found in this school.'];
        }

        $query = FeeVoucher::with('payments')
            ->where('school_id', $school->id)
            ->where('student_id', $studentId);

        if (!empty($args['year'])) {
            $query->where('year', (int) $args['year']);
        }

        $vouchers = $query->orderByDesc('year')->orderByDesc('month')->limit(24)->get();

        return [
            'student_id'   => $studentId,
            'student_name' => $student->name,
            'total_vouchers' => $vouchers->count(),
            'data'         => $vouchers->map(fn($v) => [
                'voucher_id'   => $v->id,
                'month'        => $v->month,
                'year'         => $v->year,
                'total_amount' => $v->total_amount,
                'paid_amount'  => $v->paid_amount,
                'remaining'    => $v->remaining,
                'status'       => $v->status,
                'due_date'     => $v->due_date,
                'payments'     => $v->payments->map(fn($p) => [
                    'amount'  => $p->amount,
                    'method'  => $p->method,
                    'paid_at' => $p->paid_at,
                ])->toArray(),
            ])->values()->toArray(),
        ];
    }

    public function getFeeCollectionReport(array $args, User $user, School $school): array
    {
        if (!$user->can('view fee')) {
            throw new AIAuthorizationException();
        }

        $dateFrom = $args['date_from'] ?? null;
        $dateTo   = $args['date_to']   ?? null;

        if (!$dateFrom || !$dateTo) {
            throw new \InvalidArgumentException('date_from and date_to are required.');
        }

        $payments = Payment::where('school_id', $school->id)
            ->whereBetween('paid_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->get();

        $total      = $payments->sum('amount');
        $byMethod   = $payments->groupBy('method')
            ->map(fn($group) => ['count' => $group->count(), 'total' => $group->sum('amount')])
            ->toArray();

        return [
            'period'          => ['from' => $dateFrom, 'to' => $dateTo],
            'total_collected' => $total,
            'transaction_count' => $payments->count(),
            'by_method'       => $byMethod,
            'generated_at'    => now()->toDateTimeString(),
        ];
    }

    public function getOutstandingFeeSummary(array $args, User $user, School $school): array
    {
        if (!$user->can('view fee')) {
            throw new AIAuthorizationException();
        }

        $query = FeeVoucher::where('school_id', $school->id)
            ->whereIn('status', ['unpaid', 'partial']);

        if (!empty($args['month'])) {
            $query->where('month', (int) $args['month']);
        }
        if (!empty($args['year'])) {
            $query->where('year', (int) $args['year']);
        }
        if (!empty($args['class_id'])) {
            $classId = (int) $args['class_id'];
            $query->whereHas('student.currentEnrollment', fn($q) => $q->where('school_class_id', $classId));
        }

        $vouchers = $query->get();

        $outstanding = $vouchers->sum(fn($v) => $v->remaining);

        return [
            'total_outstanding'    => $outstanding,
            'unpaid_count'         => $vouchers->where('status', 'unpaid')->count(),
            'partial_count'        => $vouchers->where('status', 'partial')->count(),
            'total_voucher_amount' => $vouchers->sum('total_amount'),
            'total_paid'           => $vouchers->sum('paid_amount'),
            'generated_at'         => now()->toDateTimeString(),
        ];
    }

    private function applyVoucherFilters($query, array $args): void
    {
        if (!empty($args['month'])) {
            $query->where('month', (int) $args['month']);
        }
        if (!empty($args['year'])) {
            $query->where('year', (int) $args['year']);
        }
        if (!empty($args['class_id'])) {
            $classId = (int) $args['class_id'];
            $query->whereHas('student.currentEnrollment', fn($q) => $q->where('school_class_id', $classId));
        }
        if (!empty($args['section_id'])) {
            $sectionId = (int) $args['section_id'];
            $query->whereHas('student.currentEnrollment', fn($q) => $q->where('section_id', $sectionId));
        }
    }
}
