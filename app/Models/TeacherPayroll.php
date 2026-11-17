<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherPayroll extends Model
{
    use BelongsToSchool, SoftDeletes;

    protected $table = 'teacher_payrolls';
    protected $fillable = [
        'teacher_id', 'school_id', 'school_session_id',
        'month', 'year', 'total_minutes', 'gross_salary',
        'deduction', 'net_salary', 'payment_status', 'paid_date', 'payment_reference', 'payment_notes', 'required_minutes', 'short_minutes',
    ];

    public function teacher() { return $this->belongsTo(Teacher::class); }
    public function school()  { return $this->belongsTo(School::class); }
    public function session() { return $this->belongsTo(SchoolSession::class, 'school_session_id'); }
}
