<?php

namespace App\Services\AI\Tools;

use App\Exceptions\AIAuthorizationException;
use App\Models\School;
use App\Models\TeacherAttendance;
use App\Models\User;

class TeacherTools
{
    public function getTeacherAttendance(array $args, User $user, School $school): array
    {
        if (!$user->can('view teacher attendance')) {
            throw new AIAuthorizationException();
        }

        $query = TeacherAttendance::with('teacher')
            ->where('school_id', $school->id);

        if (!empty($args['date'])) {
            $query->where('date', $args['date']);
        } elseif (!empty($args['date_from']) && !empty($args['date_to'])) {
            $query->whereBetween('date', [$args['date_from'], $args['date_to']]);
        } else {
            $query->where('date', now()->toDateString());
        }

        if (!empty($args['status'])) {
            $allowed = ['present', 'absent', 'leave'];
            if (!in_array($args['status'], $allowed, true)) {
                throw new \InvalidArgumentException('Invalid status.');
            }
            $query->where('status', $args['status']);
        }

        $records = $query->orderBy('date')->limit(200)->get();

        return [
            'count' => $records->count(),
            'data'  => $records->map(fn($a) => [
                'teacher_id'      => $a->teacher_id,
                'teacher_name'    => $a->teacher?->name,
                'date'            => $a->date,
                'status'          => $a->status,
                'check_in'        => $a->check_in,
                'check_out'       => $a->check_out,
                'working_minutes' => $a->working_minutes,
            ])->values()->toArray(),
        ];
    }
}
