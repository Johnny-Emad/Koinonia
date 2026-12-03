<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->throwIfWeeklyConflictsExist();

        if (! Schema::hasColumn('attendances', 'week_start')) {
            Schema::table('attendances', function (Blueprint $table): void {
                $table->date('week_start')->nullable()->after('attendance_date');
            });
        }

        DB::table('attendances')
            ->whereNull('week_start')
            ->orderBy('id')
            ->chunkById(250, function ($attendances): void {
                $caseClauses = [];
                $bindings = [];
                $attendanceIds = [];

                foreach ($attendances as $attendance) {
                    $attendanceDate = CarbonImmutable::parse($attendance->attendance_date);
                    $weekStart = $attendanceDate
                        ->subDays(($attendanceDate->dayOfWeek + 1) % 7)
                        ->toDateString();

                    $caseClauses[] = 'WHEN ? THEN ?';
                    $bindings[] = $attendance->id;
                    $bindings[] = $weekStart;
                    $attendanceIds[] = $attendance->id;
                }

                $idPlaceholders = implode(', ', array_fill(0, count($attendanceIds), '?'));

                DB::update(
                    'UPDATE attendances SET week_start = CASE id '.implode(' ', $caseClauses)
                        .' END WHERE id IN ('.$idPlaceholders.')',
                    [...$bindings, ...$attendanceIds],
                );
            });

        if (DB::table('attendances')->whereNull('week_start')->exists()) {
            throw new RuntimeException(
                'Weekly attendance migration stopped because new rows were written during backfill. '
                .'No attendance rows were deleted or merged. Run this migration again while attendance writes are paused.'
            );
        }

        $this->throwIfWeeklyConflictsExist();

        Schema::table('attendances', function (Blueprint $table): void {
            $table->date('week_start')->nullable(false)->change();
            $table->unique(['student_id', 'week_start'], 'attendances_student_id_week_start_unique');
            $table->index('week_start', 'attendances_week_start_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('attendances', 'week_start')) {
            return;
        }

        Schema::table('attendances', function (Blueprint $table): void {
            $table->dropUnique('attendances_student_id_week_start_unique');
            $table->dropIndex('attendances_week_start_index');
            $table->dropColumn('week_start');
        });
    }

    private function throwIfWeeklyConflictsExist(): void
    {
        $conflicts = [];
        $currentWeek = null;
        $currentRecords = [];

        DB::table('attendances')
            ->select(['id', 'student_id', 'attendance_date', 'status'])
            ->orderBy('student_id')
            ->orderBy('attendance_date')
            ->orderBy('id')
            ->chunk(500, function ($attendances) use (&$conflicts, &$currentWeek, &$currentRecords): void {
                foreach ($attendances as $attendance) {
                    $attendanceDate = CarbonImmutable::parse($attendance->attendance_date);
                    $weekStart = $attendanceDate
                        ->subDays(($attendanceDate->dayOfWeek + 1) % 7)
                        ->toDateString();
                    $weekKey = $attendance->student_id.'|'.$weekStart;

                    if ($currentWeek !== null && $weekKey !== $currentWeek) {
                        $this->recordConflict($conflicts, $currentWeek, $currentRecords);
                        $currentRecords = [];
                    }

                    $currentWeek = $weekKey;
                    $currentRecords[] = [
                        'id' => $attendance->id,
                        'status' => $attendance->status,
                    ];
                }
            });

        if ($currentWeek !== null) {
            $this->recordConflict($conflicts, $currentWeek, $currentRecords);
        }

        if ($conflicts === []) {
            return;
        }

        $details = collect($conflicts)
            ->map(fn (array $conflict): string => sprintf(
                'student_id=%s, week_start=%s, records=%s',
                $conflict['student_id'],
                $conflict['week_start'],
                collect($conflict['records'])
                    ->map(fn (array $record): string => $record['id'].'('.$record['status'].')')
                    ->implode(', '),
            ))
            ->implode('; ');

        throw new RuntimeException(
            'Weekly attendance migration stopped: '.count($conflicts)
            .' person-week conflict(s) exist. No attendance rows were deleted, merged, or assigned a winning status. '
            .'Review and archive the complete listed records, resolve each conflict explicitly, then rerun the migration. '
            .'Conflicts: '.$details
        );
    }

    /**
     * @param  array<int, array{student_id: string, week_start: string, records: array<int, array{id: string, status: string}>}>  $conflicts
     * @param  array<int, array{id: string, status: string}>  $records
     */
    private function recordConflict(array &$conflicts, string $weekKey, array $records): void
    {
        if (count($records) < 2) {
            return;
        }

        [$studentId, $weekStart] = explode('|', $weekKey, 2);

        $conflicts[] = [
            'student_id' => $studentId,
            'week_start' => $weekStart,
            'records' => $records,
        ];
    }
};
