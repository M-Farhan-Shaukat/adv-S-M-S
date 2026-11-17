<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentAttendance extends Model
{
    use BelongsToSchool, SoftDeletes;

    protected $fillable = [
        'school_id', 'student_id', 'school_session_id', 'section_id',
        'date', 'status', 'remarks',
        'check_in_at', 'check_out_at', 'expected_check_in_at', 'expected_check_out_at',
        'is_late', 'is_early_departure', 'recorded_by',
    ];

    public function student() { return $this->belongsTo(Student::class); }
    public function section() { return $this->belongsTo(Section::class); }
}
