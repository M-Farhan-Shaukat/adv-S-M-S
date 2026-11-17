<?php

namespace App\Services\AI\Tools;

use App\Exceptions\AIAuthorizationException;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Staff;
use App\Models\User;

class StudentTools
{
    private const PER_PAGE = 50;

    public function getStudentList(array $args, User $user, School $school): array
    {
        if (!$user->can('view student')) {
            throw new AIAuthorizationException();
        }

        $query = Student::with(['currentEnrollment.schoolClass', 'currentEnrollment.section'])
            ->where('school_id', $school->id);

        if (!empty($args['class_id'])) {
            $classId = (int) $args['class_id'];
            $query->whereHas('currentEnrollment', fn($q) => $q->where('school_class_id', $classId));
        }

        if (!empty($args['section_id'])) {
            $sectionId = (int) $args['section_id'];
            $query->whereHas('currentEnrollment', fn($q) => $q->where('section_id', $sectionId));
        }

        if (!empty($args['status'])) {
            $query->where('is_active', $args['status'] === 'active');
        }

        if (!empty($args['search'])) {
            $search = $args['search'];
            $query->where(fn($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('roll_number', 'like', "%{$search}%")
            );
        }

        $page    = max(1, (int) ($args['page'] ?? 1));
        $perPage = config('ai.chat.max_tool_result_rows', 100);
        $perPage = min($perPage, self::PER_PAGE);

        $paginated = $query->orderBy('name')->paginate($perPage, ['*'], 'page', $page);

        return [
            'total'        => $paginated->total(),
            'per_page'     => $perPage,
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'data'         => $paginated->map(fn(Student $s) => [
                'id'          => $s->id,
                'name'        => $s->name,
                'roll_number' => $s->roll_number,
                'is_active'   => $s->is_active,
                'class'       => $s->currentEnrollment?->schoolClass?->name,
                'section'     => $s->currentEnrollment?->section?->name,
            ])->values()->toArray(),
        ];
    }

    public function getStudentDetails(array $args, User $user, School $school): array
    {
        if (!$user->can('view student')) {
            throw new AIAuthorizationException();
        }

        $studentId = (int) ($args['student_id'] ?? 0);
        if (!$studentId) {
            throw new \InvalidArgumentException('student_id is required.');
        }

        $student = Student::with([
            'currentEnrollment.schoolClass',
            'currentEnrollment.section',
            'currentEnrollment.session',
        ])->where('school_id', $school->id)->find($studentId);

        if (!$student) {
            return ['error' => false, 'message' => 'Student not found in this school.'];
        }

        $enrollment = $student->currentEnrollment;

        return [
            'id'             => $student->id,
            'name'           => $student->name,
            'roll_number'    => $student->roll_number,
            'gender'         => $student->gender,
            'dob'            => $student->dob,
            'is_active'      => $student->is_active,
            'guardian_name'  => $student->guardian_name,
            'guardian_phone' => $student->guardian_phone,
            'class'          => $enrollment?->schoolClass?->name,
            'section'        => $enrollment?->section?->name,
            'session'        => $enrollment?->session?->name,
            'is_monitor'     => $enrollment?->is_class_monitor ?? false,
        ];
    }

    public function getSchoolStatistics(array $args, User $user, School $school): array
    {
        if (!$user->can('view student') && !$user->can('view teacher')) {
            throw new AIAuthorizationException();
        }

        $totalStudents  = Student::where('school_id', $school->id)->count();
        $activeStudents = Student::where('school_id', $school->id)->where('is_active', true)->count();
        $totalTeachers  = Teacher::where('school_id', $school->id)->count();
        $activeTeachers = Teacher::where('school_id', $school->id)->where('is_active', true)->count();
        $totalStaff     = Staff::where('school_id', $school->id)->count();
        $activeStaff    = Staff::where('school_id', $school->id)->where('is_active', true)->count();

        // Class-wise student counts — use raw DB to avoid ambiguous school_id from global scope
        $classWise = \DB::table('student_enrollments')
            ->join('school_classes', 'student_enrollments.school_class_id', '=', 'school_classes.id')
            ->where('student_enrollments.school_id', $school->id)
            ->where('student_enrollments.is_current', true)
            ->whereNull('student_enrollments.deleted_at')
            ->groupBy('school_classes.id', 'school_classes.name')
            ->selectRaw('school_classes.name as class_name, COUNT(*) as student_count')
            ->orderBy('school_classes.name')
            ->get()
            ->toArray();

        return [
            'students'  => ['total' => $totalStudents, 'active' => $activeStudents],
            'teachers'  => ['total' => $totalTeachers, 'active' => $activeTeachers],
            'staff'     => ['total' => $totalStaff, 'active' => $activeStaff],
            'class_wise_students' => $classWise,
            'generated_at' => now()->toDateTimeString(),
        ];
    }
}
