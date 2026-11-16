<?php

namespace App\Services\AI\Tools;

use App\Exceptions\AIAuthorizationException;
use App\Models\School;
use App\Models\StudentAttendance;
use App\Models\TeacherAttendance;
use App\Models\User;

class AttendanceTools
{
    public function getStudentAttendance(array $args, User $user, School $school): array
    {
        if (!$user->can('view student attendance')) {
            throw new AIAuthorizationException();
        }

        $query = StudentAttendance::with(['student', 'section.schoolClass'])
            ->where('school_id', $school->id);

        $this->applyStudentAttendanceFilters($query, $args, $school);

        $perPage = min((int) config('ai.chat.max_tool_result_rows', 100), 100);
        $page    = max(1, (int) ($args['page'] ?? 1));
        $paginated = $query->orderByDesc('date')->paginate($perPage, ['*'], 'page', $page);

        return [
            'total'        => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'data'         => $paginated->map(fn($a) => [
                'student_id'   => $a->student_id,
                'student_name' => $a->student?->name,
                'date'         => $a->date,
                'status'       => $a->status,
                'section'      => $a->section?->name,
                'class'        => $a->section?->schoolClass?->name,
                'remarks'      => $a->remarks,
            ])->values()->toArray(),
        ];
    }

    public function getAbsentStudents(array $args, User $user, School $school): array
    {
        if (!$user->can('view student attendance')) {
            throw new AIAuthorizationException();
        }

        $args['status'] = 'absent';
        if (empty($args['date']) && empty($args['date_from'])) {
            $args['date'] = now()->toDateString();
        }

        $query = StudentAttendance::with(['student', 'section.schoolClass'])
            ->where('school_id', $school->id);

        $this->applyStudentAttendanceFilters($query, $args, $school);

        $results = $query->orderBy('date')->limit(100)->get();

        return [
            'count' => $results->count(),
            'date'  => $args['date'] ?? ($args['date_from'] . ' to ' . $args['date_to']),
            'data'  => $results->map(fn($a) => [
                'student_id'   => $a->student_id,
                'student_name' => $a->student?->name,
                'date'         => $a->date,
                'section'      => $a->section?->name,
                'class'        => $a->section?->schoolClass?->name,
            ])->values()->toArray(),
        ];
    }

    public function getLateStudents(array $args, User $user, School $school): array
    {
        if (!$user->can('view student attendance')) {
            throw new AIAuthorizationException();
        }

        $args['status'] = 'late';
        if (empty($args['date'])) {
            $args['date'] = now()->toDateString();
        }

        $query = StudentAttendance::with(['student', 'section.schoolClass'])
            ->where('school_id', $school->id);

        $this->applyStudentAttendanceFilters($query, $args, $school);

        $results = $query->orderBy('date')->limit(100)->get();

        return [
            'count' => $results->count(),
            'date'  => $args['date'],
            'note'  => 'Late status is based on recorded attendance marks. Check-in timestamp tracking is not yet implemented.',
            'data'  => $results->map(fn($a) => [
                'student_id'   => $a->student_id,
                'student_name' => $a->student?->name,
                'section'      => $a->section?->name,
                'class'        => $a->section?->schoolClass?->name,
            ])->values()->toArray(),
        ];
    }

    public function getAttendanceSummary(array $args, User $user, School $school): array
    {
        if (!$user->can('view student attendance')) {
            throw new AIAuthorizationException();
        }

        $dateFrom = $args['date_from'] ?? null;
        $dateTo   = $args['date_to']   ?? null;

        if (!$dateFrom || !$dateTo) {
            throw new \InvalidArgumentException('date_from and date_to are required.');
        }

        // Validate date formats
        $this->validateDate($dateFrom);
        $this->validateDate($dateTo);

        $query = StudentAttendance::where('school_id', $school->id)
            ->whereBetween('date', [$dateFrom, $dateTo]);

        if (!empty($args['class_id'])) {
            $classId = (int) $args['class_id'];
            $query->whereHas('section', fn($q) => $q->where('school_class_id', $classId));
        }

        if (!empty($args['section_id'])) {
            $query->where('section_id', (int) $args['section_id']);
        }

        $counts = $query->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $total   = array_sum($counts);
        $present = $counts['present'] ?? 0;

        return [
            'period'          => ['from' => $dateFrom, 'to' => $dateTo],
            'present'         => $present,
            'absent'          => $counts['absent'] ?? 0,
            'late'            => $counts['late']   ?? 0,
            'leave'           => $counts['leave']  ?? 0,
            'total_records'   => $total,
            'attendance_rate' => $total > 0 ? round(($present / $total) * 100, 1) . '%' : 'N/A',
            'note'            => 'Attendance rate is based on marked records only. Days with no records are not counted as absences.',
        ];
    }

    private function applyStudentAttendanceFilters($query, array $args, School $school): void
    {
        if (!empty($args['student_id'])) {
            $query->where('student_id', (int) $args['student_id']);
        }

        if (!empty($args['date'])) {
            $this->validateDate($args['date']);
            $query->where('date', $args['date']);
        } elseif (!empty($args['date_from']) && !empty($args['date_to'])) {
            $this->validateDate($args['date_from']);
            $this->validateDate($args['date_to']);
            $query->whereBetween('date', [$args['date_from'], $args['date_to']]);
        }

        if (!empty($args['status'])) {
            $allowed = ['present', 'absent', 'late', 'leave'];
            if (!in_array($args['status'], $allowed, true)) {
                throw new \InvalidArgumentException('Invalid status value.');
            }
            $query->where('status', $args['status']);
        }

        if (!empty($args['section_id'])) {
            $query->where('section_id', (int) $args['section_id']);
        }

        if (!empty($args['class_id'])) {
            $classId = (int) $args['class_id'];
            $query->whereHas('section', fn($q) => $q->where('school_class_id', $classId));
        }
    }

    private function validateDate(string $date): void
    {
        if (!\Carbon\Carbon::createFromFormat('Y-m-d', $date)) {
            throw new \InvalidArgumentException("Invalid date format: {$date}. Use YYYY-MM-DD.");
        }
    }
}
