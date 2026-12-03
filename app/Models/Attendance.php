<?php

namespace App\Models;

use App\Support\AttendanceWeek;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'student_id',
        'attendance_date',
        'week_start',
        'status',
        'recorded_by',
    ];

    protected static function booted(): void
    {
        static::creating(static function (Attendance $attendance): void {
            if ($attendance->attendance_date !== null) {
                $attendance->week_start = AttendanceWeek::startFrom($attendance->attendance_date)->toDateString();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'week_start' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
