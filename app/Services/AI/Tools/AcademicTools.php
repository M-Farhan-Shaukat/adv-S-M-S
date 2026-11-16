<?php

namespace App\Services\AI\Tools;

use App\Exceptions\AIAuthorizationException;
use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentMark;
use App\Models\User;

class AcademicTools
{
    public function getExamResults(array $args, User $user, School $school): array
    {
        if (!$user->can('view result')) {
            throw new AIAuthorizationException();
        }

        $query = StudentMark::with(['student', 'examSchedule.exam', 'examSchedule.subject'])
            ->where('school_id', $school->id)
            ->where('is_published', true); // Only published results

        if (!empty($args['student_id'])) {
            $studentId = (int) $args['student_id'];
            // Verify student belongs to school
            if (!Student::where('school_id', $school->id)->where('id', $studentId)->exists()) {
                return ['error' => false, 'message' => 'Student not found in this school.'];
            }
            $query->where('student_id', $studentId);
        }

        if (!empty($args['exam_id'])) {
            $query->whereHas('examSchedule', fn($q) => $q->where('exam_id', (int) $args['exam_id']));
        }

        if (!empty($args['section_id'])) {
            $query->whereHas('examSchedule', fn($q) => $q->where('section_id', (int) $args['section_id']));
        }

        if (!empty($args['subject_id'])) {
            $query->whereHas('examSchedule', fn($q) => $q->where('subject_id', (int) $args['subject_id']));
        }

        $perPage = min((int) config('ai.chat.max_tool_result_rows', 100), 50);
        $page    = max(1, (int) ($args['page'] ?? 1));
        $paginated = $query->paginate($perPage, ['*'], 'page', $page);

        return [
            'total'        => $paginated->total(),
            'current_page' => $paginated->currentPage(),
            'last_page'    => $paginated->lastPage(),
            'data'         => $paginated->map(fn($m) => [
                'student_id'     => $m->student_id,
                'student_name'   => $m->student?->name,
                'exam'           => $m->examSchedule?->exam?->name,
                'subject'        => $m->examSchedule?->subject?->name,
                'obtained_marks' => $m->obtained_marks,
                'total_marks'    => $m->examSchedule?->total_marks,
                'passing_marks'  => $m->examSchedule?->passing_marks,
                'percentage'     => $m->examSchedule?->total_marks > 0
                    ? round(($m->obtained_marks / $m->examSchedule->total_marks) * 100, 1)
                    : null,
                'grade'          => $m->grade,
                'is_absent'      => $m->is_absent,
                'remarks'        => $m->remarks,
                'exam_date'      => $m->examSchedule?->exam_date,
            ])->values()->toArray(),
        ];
    }

    public function getStudentProgress(array $args, User $user, School $school): array
    {
        if (!$user->can('view result')) {
            throw new AIAuthorizationException();
        }

        $studentId = (int) ($args['student_id'] ?? 0);
        if (!$studentId) {
            throw new \InvalidArgumentException('student_id is required.');
        }

        $student = Student::with(['currentEnrollment.schoolClass', 'currentEnrollment.section'])
            ->where('school_id', $school->id)
            ->find($studentId);

        if (!$student) {
            return ['error' => false, 'message' => 'Student not found in this school.'];
        }

        // Published marks for this student in this school
        $marks = StudentMark::with(['examSchedule.exam', 'examSchedule.subject'])
            ->where('school_id', $school->id)
            ->where('student_id', $studentId)
            ->where('is_published', true)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        // Attendance summary (all time for current session)
        $attendanceCounts = \App\Models\StudentAttendance::where('school_id', $school->id)
            ->where('student_id', $studentId)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $totalAttendance = array_sum($attendanceCounts);
        $presentCount    = $attendanceCounts['present'] ?? 0;

        // Remarks
        $remarks = \App\Models\CourseRemark::where('school_id', $school->id)
            ->where('student_id', $studentId)
            ->with('subject')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(fn($r) => [
                'subject'  => $r->subject?->name,
                'type'     => $r->type,
                'remark'   => $r->remark,
            ])
            ->toArray();

        // Group marks by exam
        $byExam = $marks->groupBy(fn($m) => $m->examSchedule?->exam?->name ?? 'Unknown Exam')
            ->map(fn($group) => $group->map(fn($m) => [
                'subject'        => $m->examSchedule?->subject?->name,
                'obtained_marks' => $m->obtained_marks,
                'total_marks'    => $m->examSchedule?->total_marks,
                'percentage'     => $m->examSchedule?->total_marks > 0
                    ? round(($m->obtained_marks / $m->examSchedule->total_marks) * 100, 1)
                    : null,
                'grade'          => $m->grade,
                'is_absent'      => $m->is_absent,
            ])->values()->toArray())
            ->toArray();

        return [
            'student' => [
                'id'          => $student->id,
                'name'        => $student->name,
                'roll_number' => $student->roll_number,
                'class'       => $student->currentEnrollment?->schoolClass?->name,
                'section'     => $student->currentEnrollment?->section?->name,
            ],
            'attendance' => [
                'present'         => $presentCount,
                'absent'          => $attendanceCounts['absent'] ?? 0,
                'late'            => $attendanceCounts['late'] ?? 0,
                'leave'           => $attendanceCounts['leave'] ?? 0,
                'total_records'   => $totalAttendance,
                'attendance_rate' => $totalAttendance > 0
                    ? round(($presentCount / $totalAttendance) * 100, 1) . '%'
                    : 'N/A',
            ],
            'results_by_exam' => $byExam,
            'remarks'         => $remarks,
            'generated_at'    => now()->toDateTimeString(),
            'note'            => 'Only published results are included.',
        ];
    }

    public function getClassPerformance(array $args, User $user, School $school): array
    {
        if (!$user->can('view result')) {
            throw new AIAuthorizationException();
        }

        $classId = (int) ($args['class_id'] ?? 0);
        if (!$classId) {
            throw new \InvalidArgumentException('class_id is required.');
        }

        $query = StudentMark::with(['student', 'examSchedule.exam', 'examSchedule.subject'])
            ->where('school_id', $school->id)
            ->where('is_published', true)
            ->whereHas('examSchedule', fn($q) => $q->whereHas('exam', fn($q2) => $q2->where('school_class_id', $classId)));

        if (!empty($args['section_id'])) {
            $query->whereHas('examSchedule', fn($q) => $q->where('section_id', (int) $args['section_id']));
        }
        if (!empty($args['exam_id'])) {
            $query->whereHas('examSchedule', fn($q) => $q->where('exam_id', (int) $args['exam_id']));
        }
        if (!empty($args['subject_id'])) {
            $query->whereHas('examSchedule', fn($q) => $q->where('subject_id', (int) $args['subject_id']));
        }

        $marks = $query->limit(500)->get();

        if ($marks->isEmpty()) {
            return ['message' => 'No published results found for the given filters.', 'data' => []];
        }

        $total      = $marks->count();
        $passed     = $marks->filter(fn($m) => !$m->is_absent && $m->obtained_marks >= ($m->examSchedule?->passing_marks ?? 0))->count();
        $avgPercent = $marks->filter(fn($m) => !$m->is_absent && $m->examSchedule?->total_marks > 0)
            ->avg(fn($m) => ($m->obtained_marks / $m->examSchedule->total_marks) * 100);

        return [
            'total_marks_entries' => $total,
            'passed'              => $passed,
            'failed'              => $total - $passed - $marks->where('is_absent', true)->count(),
            'absent'              => $marks->where('is_absent', true)->count(),
            'average_percentage'  => round($avgPercent ?? 0, 1) . '%',
            'generated_at'        => now()->toDateTimeString(),
            'note'                => 'Only published results are included.',
        ];
    }
}
