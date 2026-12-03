<?php

namespace Tests\Feature\Database\Seeders;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\CoreDataSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_refuses_to_seed_any_data_in_production(): void
    {
        $this->app['env'] = 'production';
        $caughtException = null;

        try {
            app(DemoDataSeeder::class)->run();
        } catch (RuntimeException $exception) {
            $caughtException = $exception;
        }

        $this->assertSame(
            'Demo data may only be seeded in local or testing environments.',
            $caughtException?->getMessage(),
        );
        $this->assertDatabaseCount('services', 0);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_it_creates_repeatable_servants_people_and_valid_attendance(): void
    {
        $this->travelTo('2026-12-03 12:00:00');

        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseCount('services', 2);
        $this->assertDatabaseCount('grades', 6);
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('students', 12);
        $this->assertDatabaseCount('attendances', 24);

        $serviceIds = Service::query()->pluck('id', 'slug');
        $expectedServiceAccess = [
            'demo.servant.preparatory@example.test' => [$serviceIds['preparatory']],
            'demo.servant.secondary@example.test' => [$serviceIds['secondary']],
            'demo.servant.both@example.test' => [$serviceIds['preparatory'], $serviceIds['secondary']],
        ];

        foreach ($expectedServiceAccess as $email => $expectedIds) {
            $servant = User::query()->where('email', $email)->firstOrFail();
            $this->assertTrue($servant->is_active);
            $this->assertSame('active', $servant->account_status);
            $this->assertTrue($servant->isActiveAccount());
            $this->assertSame(['Servant'], $servant->getRoleNames()->all());
            $this->assertEqualsCanonicalizing(
                $expectedIds,
                $servant->services()->pluck('services.id')->all(),
            );
        }

        foreach (Grade::query()->with('service', 'students')->get() as $grade) {
            $this->assertCount(2, $grade->students);

            foreach ($grade->students as $student) {
                $this->assertSame($grade->id, $student->grade_id);
                $this->assertSame($grade->service_id, $student->grade->service_id);
                $this->assertStringEndsWith('@example.test', $student->email);
                $this->assertStringStartsWith('000-000-', $student->phone);
            }
        }

        $attendanceRecords = Attendance::query()
            ->with(['student.grade.service', 'recordedBy'])
            ->get();
        $attendanceKeys = [];

        foreach ($attendanceRecords as $attendance) {
            $this->assertContains($attendance->status, ['present', 'absent']);
            $this->assertFalse($attendance->student->trashed());
            $this->assertSame(['Servant'], $attendance->recordedBy->getRoleNames()->all());
            $this->assertTrue(
                $attendance->recordedBy->services()
                    ->where('services.id', $attendance->student->grade->service_id)
                    ->exists(),
            );
            $attendanceKeys[] = $attendance->student_id.'-'.$attendance->attendance_date->toDateString();
        }

        $this->assertCount(count($attendanceKeys), array_unique($attendanceKeys));
    }

    public function test_it_does_not_create_attendance_for_a_soft_deleted_served_person(): void
    {
        $this->seed(CoreDataSeeder::class);
        $grade = Grade::query()->where('level', 1)->firstOrFail();
        $deletedStudent = Student::factory()->create([
            'email' => 'student.01@example.test',
            'grade_id' => $grade->id,
        ]);
        $deletedStudent->delete();

        $this->seed(DemoDataSeeder::class);

        $this->assertTrue(Student::withTrashed()->findOrFail($deletedStudent->id)->trashed());
        $this->assertDatabaseMissing('attendances', ['student_id' => $deletedStudent->id]);
    }
}
