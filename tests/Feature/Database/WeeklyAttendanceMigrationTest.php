<?php

namespace Tests\Feature\Database;

use App\Models\Attendance;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class WeeklyAttendanceMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_adds_week_identity_without_changing_legacy_date_or_status(): void
    {
        $student = $this->createStudent();
        $admin = User::factory()->create();
        $attendance = Attendance::create([
            'student_id' => $student->id,
            'attendance_date' => '2026-12-01',
            'status' => 'absent',
            'recorded_by' => $admin->id,
        ]);
        $this->removeWeeklyIdentity();

        $this->migration()->up();

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'week_start' => '2026-11-28',
            'status' => 'absent',
        ]);
        $this->assertSame(
            '2026-12-01',
            Attendance::query()->findOrFail($attendance->id)->attendance_date->toDateString()
        );
    }

    public function test_migration_reports_weekly_conflicts_without_merging_or_deleting_rows(): void
    {
        $student = $this->createStudent();
        $admin = User::factory()->create();
        $shared = [
            'student_id' => $student->id,
            'recorded_by' => $admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $presentId = DB::table('attendances')->insertGetId([
            ...$shared,
            'attendance_date' => '2026-11-26',
            'week_start' => '2026-11-21',
            'status' => 'present',
        ]);
        $absentId = DB::table('attendances')->insertGetId([
            ...$shared,
            'attendance_date' => '2026-11-27',
            'week_start' => '2026-11-28',
            'status' => 'absent',
        ]);
        $this->removeWeeklyIdentity();

        $migrationException = null;

        try {
            $this->migration()->up();
        } catch (RuntimeException $exception) {
            $migrationException = $exception;
        }

        $this->assertInstanceOf(RuntimeException::class, $migrationException);
        $this->assertStringContainsString((string) $presentId.'(present)', $migrationException->getMessage());
        $this->assertStringContainsString((string) $absentId.'(absent)', $migrationException->getMessage());
        $this->assertFalse(Schema::hasColumn('attendances', 'week_start'));
        $this->assertDatabaseHas('attendances', [
            'id' => $presentId,
            'attendance_date' => '2026-11-26',
            'status' => 'present',
        ]);
        $this->assertDatabaseHas('attendances', [
            'id' => $absentId,
            'attendance_date' => '2026-11-27',
            'status' => 'absent',
        ]);
        $this->assertDatabaseCount('attendances', 2);
    }

    private function removeWeeklyIdentity(): void
    {
        Schema::table('attendances', function (Blueprint $table): void {
            $table->dropUnique('attendances_student_id_week_start_unique');
            $table->dropIndex('attendances_week_start_index');
            $table->dropColumn('week_start');
        });
    }

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_03_214105_add_week_start_to_attendances_table.php');
    }

    private function createStudent(): Student
    {
        $service = Service::create([
            'name' => 'Preparatory Service',
            'slug' => 'preparatory',
        ]);
        $grade = $service->grades()->create([
            'name' => 'First Grade',
            'level' => 1,
        ]);

        return Student::factory()->create(['grade_id' => $grade->id]);
    }
}
