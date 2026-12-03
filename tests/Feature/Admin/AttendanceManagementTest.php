<?php

namespace Tests\Feature\Admin;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AttendanceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_can_view_attendance_history_taking_and_edit_pages(): void
    {
        $this->travelTo('2026-12-02 12:00:00');
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $student = Student::factory()->create(['grade_id' => $grade->id, 'full_name' => 'Attendance Student']);
        $attendance = Attendance::create([
            'student_id' => $student->id,
            'attendance_date' => '2026-12-01',
            'status' => 'present',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.attendance.index'))
            ->assertOk()
            ->assertSeeText('Attendance Student');

        $this->get(route('admin.attendance.create'))
            ->assertOk()
            ->assertSee('week_start')
            ->assertSeeText('2026-12-04');

        $this->get(route('admin.attendance.edit', $attendance))
            ->assertOk()
            ->assertSeeText('Attendance Student');
    }

    public function test_admin_records_multiple_students_and_sets_the_recorder(): void
    {
        $this->travelTo('2026-12-02 12:00:00');
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $presentStudent = Student::factory()->create([
            'grade_id' => $grade->id,
            'full_name' => 'Present Student',
        ]);
        $absentStudent = Student::factory()->create([
            'grade_id' => $grade->id,
            'full_name' => 'Absent Student',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.attendance.store'), $this->attendancePayload(
                $grade,
                [
                    ['student_id' => $presentStudent->id, 'status' => 'present'],
                    ['student_id' => $absentStudent->id, 'status' => 'absent'],
                ]
            ))
            ->assertRedirect(route('admin.attendance.create', [
                'service_id' => $grade->service_id,
                'grade_id' => $grade->id,
                'week_start' => '2026-11-28',
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $presentStudent->id,
            'status' => 'present',
            'recorded_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $absentStudent->id,
            'status' => 'absent',
            'recorded_by' => $admin->id,
        ]);
        $this->assertSame(
            '2026-12-04',
            Attendance::query()->where('student_id', $presentStudent->id)->firstOrFail()->attendance_date->toDateString()
        );
        $this->assertSame(
            '2026-11-28',
            Attendance::query()->where('student_id', $presentStudent->id)->firstOrFail()->week_start->toDateString()
        );
    }

    public function test_existing_attendance_is_loaded_and_not_overwritten_by_a_bulk_submission(): void
    {
        $this->travelTo('2026-12-02 12:00:00');
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $student = Student::factory()->create([
            'grade_id' => $grade->id,
            'full_name' => 'Previously Marked',
        ]);
        Attendance::create([
            'student_id' => $student->id,
            'attendance_date' => '2026-12-04',
            'status' => 'absent',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.attendance.create', [
                'service_id' => $grade->service_id,
                'grade_id' => $grade->id,
                'week_start' => '2026-11-28',
            ]))
            ->assertOk()
            ->assertSeeText('Previously Marked')
            ->assertSeeText('السجلات المسجلة مسبقًا');

        $this->post(route('admin.attendance.store'), $this->attendancePayload(
            $grade,
            [['student_id' => $student->id, 'status' => 'present']]
        ))->assertSessionHasErrors('attendance');

        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'status' => 'absent',
        ]);
    }

    public function test_admin_can_update_an_existing_attendance_record(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = $this->createAdmin();
        $recorder = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $student = Student::factory()->create(['grade_id' => $grade->id]);
        $attendance = Attendance::create([
            'student_id' => $student->id,
            'attendance_date' => '2026-11-20',
            'status' => 'absent',
            'recorded_by' => $recorder->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.attendance.update', $attendance), ['status' => 'present'])
            ->assertRedirect(route('admin.attendance.index', [
                'service_id' => $grade->service_id,
                'grade_id' => $grade->id,
                'week_start' => '2026-11-14',
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'present',
            'recorded_by' => $admin->id,
        ]);
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_students_from_another_grade_or_service_are_rejected(): void
    {
        $this->travelTo('2026-12-02 12:00:00');
        $admin = $this->createAdmin();
        $selectedGrade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $otherGrade = $this->createGrade('Secondary Service', 'secondary', 'Second Grade');
        $otherStudent = Student::factory()->create(['grade_id' => $otherGrade->id]);

        $this->actingAs($admin)
            ->post(route('admin.attendance.store'), $this->attendancePayload(
                $selectedGrade,
                [['student_id' => $otherStudent->id, 'status' => 'present']]
            ))
            ->assertSessionHasErrors('attendance');

        $this->post(route('admin.attendance.store'), [
            ...$this->attendancePayload($selectedGrade, [
                ['student_id' => $otherStudent->id, 'status' => 'present'],
            ]),
            'grade_id' => $otherGrade->id,
        ])->assertSessionHasErrors('grade_id');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_all_non_deleted_students_are_attendance_eligible_without_status(): void
    {
        $this->travelTo('2026-12-02 12:00:00');
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $this->actingAs($admin)
            ->post(route('admin.students.store'), [
                'full_name' => 'Previously Inactive',
                'grade_id' => $grade->id,
                'birth_date' => '2012-05-10',
                'status' => 'inactive',
            ])
            ->assertRedirect(route('admin.students.index'));

        $eligibleStudent = Student::query()->where('full_name', 'Previously Inactive')->firstOrFail();
        $deletedStudent = Student::factory()->create([
            'grade_id' => $grade->id,
            'full_name' => 'Soft Deleted',
        ]);
        $deletedStudent->delete();

        $this->get(route('admin.attendance.create', [
            'service_id' => $grade->service_id,
            'grade_id' => $grade->id,
            'week_start' => '2026-11-28',
        ]))
            ->assertOk()
            ->assertSeeText('Previously Inactive')
            ->assertDontSeeText('Soft Deleted');

        $this->post(route('admin.attendance.store'), $this->attendancePayload(
            $grade,
            [['student_id' => $eligibleStudent->id, 'status' => 'present']]
        ))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'student_id' => $eligibleStudent->id,
            'status' => 'present',
        ]);
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_invalid_attendance_status_is_rejected(): void
    {
        $this->travelTo('2026-12-02 12:00:00');
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $student = Student::factory()->create(['grade_id' => $grade->id]);

        $this->actingAs($admin)
            ->post(route('admin.attendance.store'), $this->attendancePayload(
                $grade,
                [['student_id' => $student->id, 'status' => 'late']]
            ))
            ->assertSessionHasErrors('attendance.0.status');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_invalid_week_dates_and_future_weeks_are_rejected(): void
    {
        $this->travelTo('2026-12-02 12:00:00');
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $student = Student::factory()->create(['grade_id' => $grade->id]);
        $payload = $this->attendancePayload(
            $grade,
            [['student_id' => $student->id, 'status' => 'present']]
        );

        $this->actingAs($admin)
            ->post(route('admin.attendance.store'), array_merge($payload, ['week_start' => 'not-a-date']))
            ->assertSessionHasErrors('week_start');

        $this->post(route('admin.attendance.store'), array_merge($payload, ['week_start' => '2026-12-01']))
            ->assertSessionHasErrors('week_start');

        $this->post(route('admin.attendance.store'), array_merge($payload, ['week_start' => '2026-12-05']))
            ->assertSessionHasErrors('week_start');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_database_rejects_duplicate_student_and_week_records(): void
    {
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $student = Student::factory()->create(['grade_id' => $grade->id]);
        $attributes = [
            'student_id' => $student->id,
            'attendance_date' => '2026-12-03',
            'status' => 'present',
            'recorded_by' => $admin->id,
        ];
        Attendance::create([
            ...$attributes,
            'attendance_date' => '2026-12-04',
        ]);

        $this->expectException(QueryException::class);

        Attendance::create($attributes);
    }

    public static function weekdays(): array
    {
        return [
            'Saturday' => ['2026-11-28'],
            'Sunday' => ['2026-11-29'],
            'Monday' => ['2026-11-30'],
            'Tuesday' => ['2026-12-01'],
            'Wednesday' => ['2026-12-02'],
            'Thursday' => ['2026-12-03'],
            'Friday' => ['2026-12-04'],
        ];
    }

    #[DataProvider('weekdays')]
    public function test_admin_can_record_attendance_on_every_day(string $date): void
    {
        $this->travelTo($date.' 12:00:00');
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $student = Student::factory()->create(['grade_id' => $grade->id]);

        $this->actingAs($admin)
            ->post(route('admin.attendance.store'), $this->attendancePayload(
                $grade,
                [['student_id' => $student->id, 'status' => 'present']]
            ))
            ->assertRedirect()
            ->assertSessionHas('success');

        $attendance = Attendance::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertSame('2026-11-28', $attendance->week_start->toDateString());
        $this->assertSame('present', $attendance->status);
    }

    public static function nonFridayDates(): array
    {
        return [
            'Saturday' => ['2026-11-28'],
            'Sunday' => ['2026-11-29'],
            'Monday' => ['2026-11-30'],
            'Tuesday' => ['2026-12-01'],
            'Wednesday' => ['2026-12-02'],
            'Thursday' => ['2026-12-03'],
        ];
    }

    #[DataProvider('nonFridayDates')]
    public function test_servant_cannot_record_attendance_outside_friday(string $date): void
    {
        $this->travelTo($date.' 12:00:00');
        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $servant->services()->attach($grade->service_id);
        $student = Student::factory()->create(['grade_id' => $grade->id]);

        $this->actingAs($servant)
            ->post(route('admin.attendance.store'), $this->attendancePayload(
                $grade,
                [['student_id' => $student->id, 'status' => 'present']]
            ))
            ->assertSessionHasErrors([
                'week_start' => 'يمكن للخدام تسجيل الحضور يوم الجمعة فقط.',
            ]);

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_servant_is_told_to_return_on_friday_when_opening_the_recording_form(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $servant->services()->attach($grade->service_id);

        $this->actingAs($servant)
            ->get(route('admin.attendance.create'))
            ->assertRedirect(route('admin.attendance.index'))
            ->assertSessionHasErrors([
                'week_start' => 'يمكن للخدام تسجيل الحضور يوم الجمعة فقط.',
            ]);
    }

    public function test_admin_can_record_attendance_for_a_previous_week(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $student = Student::factory()->create(['grade_id' => $grade->id]);
        $payload = $this->attendancePayload(
            $grade,
            [['student_id' => $student->id, 'status' => 'absent']]
        );
        $payload['week_start'] = '2026-11-21';

        $this->actingAs($admin)
            ->post(route('admin.attendance.store'), $payload)
            ->assertRedirect()
            ->assertSessionHas('success');

        $attendance = Attendance::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertSame('2026-11-27', $attendance->attendance_date->toDateString());
        $this->assertSame('2026-11-21', $attendance->week_start->toDateString());
        $this->assertSame('absent', $attendance->status);
    }

    public function test_servant_cannot_update_attendance_outside_friday(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $student = Student::factory()->create(['grade_id' => $grade->id]);
        $attendance = Attendance::create([
            'student_id' => $student->id,
            'attendance_date' => '2026-12-04',
            'status' => 'absent',
            'recorded_by' => $admin->id,
        ]);
        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));
        $servant->services()->attach($grade->service_id);

        $this->actingAs($servant)
            ->put(route('admin.attendance.update', $attendance), ['status' => 'present'])
            ->assertSessionHasErrors([
                'status' => 'يمكن للخدام تعديل الحضور يوم الجمعة فقط.',
            ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'absent',
        ]);
    }

    public function test_guests_are_redirected_and_assigned_servants_can_manage_attendance(): void
    {
        $this->travelTo('2026-12-04 12:00:00');
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $student = Student::factory()->create(['grade_id' => $grade->id]);
        $newStudent = Student::factory()->create([
            'grade_id' => $grade->id,
        ]);
        $attendance = Attendance::create([
            'student_id' => $student->id,
            'attendance_date' => '2026-12-01',
            'status' => 'present',
            'recorded_by' => $this->createAdmin()->id,
        ]);
        $routes = [
            route('admin.attendance.index'),
            route('admin.attendance.create'),
            route('admin.attendance.edit', $attendance),
        ];

        foreach ($routes as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }

        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));
        $servant->services()->attach($grade->service_id);
        $this->actingAs($servant);

        foreach ($routes as $path) {
            $this->get($path)->assertOk();
        }

        $this->post(route('admin.attendance.store'), $this->attendancePayload(
            $grade,
            [['student_id' => $newStudent->id, 'status' => 'present']]
        ))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->put(route('admin.attendance.update', $attendance), ['status' => 'present'])
            ->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'student_id' => $newStudent->id,
            'recorded_by' => $servant->id,
            'status' => 'present',
        ]);
        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'recorded_by' => $servant->id,
            'status' => 'present',
        ]);
    }

    public function test_servants_cannot_read_or_submit_attendance_for_an_unassigned_service(): void
    {
        $this->travelTo('2026-12-02 12:00:00');
        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));
        $preparatory = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade');
        $secondary = $this->createGrade('Secondary Service', 'secondary', 'First Grade');
        $servant->services()->attach($preparatory->service_id);
        $authorizedStudent = Student::factory()->create(['grade_id' => $preparatory->id]);
        $unauthorizedStudent = Student::factory()->create(['grade_id' => $secondary->id]);
        $unauthorizedAttendance = Attendance::create([
            'student_id' => $unauthorizedStudent->id,
            'attendance_date' => '2026-12-01',
            'status' => 'absent',
            'recorded_by' => $this->createAdmin()->id,
        ]);

        $this->actingAs($servant)
            ->get(route('admin.attendance.index'))
            ->assertOk()
            ->assertDontSeeText($unauthorizedStudent->full_name);

        $this->get(route('admin.attendance.index', ['service_id' => $secondary->service_id]))
            ->assertForbidden();
        $this->get(route('admin.attendance.create', [
            'service_id' => $secondary->service_id,
            'grade_id' => $secondary->id,
        ]))->assertForbidden();
        $this->get(route('admin.attendance.edit', $unauthorizedAttendance))->assertForbidden();
        $this->put(route('admin.attendance.update', $unauthorizedAttendance), ['status' => 'present'])
            ->assertForbidden();

        $this->post(route('admin.attendance.store'), $this->attendancePayload(
            $secondary,
            [['student_id' => $unauthorizedStudent->id, 'status' => 'present']]
        ))->assertForbidden();

        $this->post(route('admin.attendance.store'), $this->attendancePayload(
            $preparatory,
            [['student_id' => $unauthorizedStudent->id, 'status' => 'present']]
        ))->assertForbidden();

        $this->post(route('admin.attendance.store'), [
            ...$this->attendancePayload(
                $preparatory,
                [['student_id' => $authorizedStudent->id, 'status' => 'present']]
            ),
            'grade_id' => $secondary->id,
        ])->assertForbidden();

        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', [
            'id' => $unauthorizedAttendance->id,
            'status' => 'absent',
        ]);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate([
            'name' => 'Admin',
            'guard_name' => 'web',
        ]));

        return $admin;
    }

    private function createRole(string $name): Role
    {
        return Role::create([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }

    private function createGrade(string $serviceName, string $serviceSlug, string $gradeName): Grade
    {
        $service = Service::create([
            'name' => $serviceName,
            'slug' => $serviceSlug,
        ]);

        return $service->grades()->create([
            'name' => $gradeName,
            'level' => 1,
        ]);
    }

    /**
     * @param  array<int, array{student_id: int, status: string}>  $entries
     * @return array<string, mixed>
     */
    private function attendancePayload(Grade $grade, array $entries): array
    {
        return [
            'service_id' => $grade->service_id,
            'grade_id' => $grade->id,
            'week_start' => '2026-11-28',
            'attendance' => $entries,
        ];
    }
}
