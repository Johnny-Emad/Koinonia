<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_receives_non_deleted_student_and_active_account_counts(): void
    {
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Service', 'service', 'Grade', 1);
        Student::factory()->create(['grade_id' => $grade->id]);
        Student::factory()->create(['grade_id' => $grade->id]);
        Student::factory()->create(['grade_id' => $grade->id]);
        $deletedStudent = Student::factory()->create(['grade_id' => $grade->id]);
        $deletedStudent->delete();
        User::factory()->create(['is_active' => true]);
        User::factory()->create(['is_active' => false]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('adminDashboard', static fn (array $dashboard): bool => $dashboard['totalStudents'] === 3
                && $dashboard['totalActiveAccounts'] === 2
            );
    }

    public function test_admin_receives_non_deleted_students_grouped_by_service_and_grade(): void
    {
        $admin = $this->createAdmin();
        $firstGrade = $this->createGrade('Service A', 'service-a', 'Grade A1', 1);
        $secondGrade = $this->createGrade('Service A', 'service-a', 'Grade A2', 2);
        $otherServiceGrade = $this->createGrade('Service B', 'service-b', 'Grade B1', 1);
        Student::factory()->count(2)->create(['grade_id' => $firstGrade->id]);
        Student::factory()->create(['grade_id' => $secondGrade->id]);
        Student::factory()->create(['grade_id' => $otherServiceGrade->id]);
        Student::factory()->create(['grade_id' => $firstGrade->id]);
        $deletedStudent = Student::factory()->create([
            'grade_id' => $secondGrade->id,
        ]);
        $deletedStudent->delete();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('adminDashboard', static function (array $dashboard): bool {
                return $dashboard['studentsByService']->all() === [
                    [
                        'serviceId' => 1,
                        'serviceName' => 'Service A',
                        'studentCount' => 4,
                    ],
                    [
                        'serviceId' => 2,
                        'serviceName' => 'Service B',
                        'studentCount' => 1,
                    ],
                ] && $dashboard['studentsByGrade']->all() === [
                    [
                        'gradeId' => 1,
                        'gradeName' => 'Grade A1',
                        'serviceId' => 1,
                        'serviceName' => 'Service A',
                        'studentCount' => 3,
                    ],
                    [
                        'gradeId' => 2,
                        'gradeName' => 'Grade A2',
                        'serviceId' => 1,
                        'serviceName' => 'Service A',
                        'studentCount' => 1,
                    ],
                    [
                        'gradeId' => 3,
                        'gradeName' => 'Grade B1',
                        'serviceId' => 2,
                        'serviceName' => 'Service B',
                        'studentCount' => 1,
                    ],
                ];
            });
    }

    public function test_current_week_attendance_counts_only_present_and_absent_records(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Service', 'service', 'Grade', 1);
        $presentStudent = Student::factory()->create(['grade_id' => $grade->id]);
        $absentStudent = Student::factory()->create(['grade_id' => $grade->id]);
        Student::factory()->create(['grade_id' => $grade->id]);

        Attendance::create([
            'student_id' => $presentStudent->id,
            'attendance_date' => '2026-12-03',
            'status' => 'present',
            'recorded_by' => $admin->id,
        ]);
        Attendance::create([
            'student_id' => $absentStudent->id,
            'attendance_date' => '2026-12-03',
            'status' => 'absent',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('adminDashboard', function (array $dashboard): bool {
                $this->assertSame(['present' => 1, 'absent' => 1], $dashboard['currentWeekAttendance']);

                return true;
            });
    }

    public function test_recent_attendance_summary_groups_the_last_six_weeks_by_week_and_status(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Service', 'service', 'Grade', 1);
        $firstStudent = Student::factory()->create(['grade_id' => $grade->id]);
        $secondStudent = Student::factory()->create(['grade_id' => $grade->id]);

        Attendance::create([
            'student_id' => $firstStudent->id,
            'attendance_date' => '2026-11-27',
            'status' => 'present',
            'recorded_by' => $admin->id,
        ]);
        Attendance::create([
            'student_id' => $firstStudent->id,
            'attendance_date' => '2026-12-03',
            'status' => 'absent',
            'recorded_by' => $admin->id,
        ]);
        Attendance::create([
            'student_id' => $secondStudent->id,
            'attendance_date' => '2026-12-03',
            'status' => 'present',
            'recorded_by' => $admin->id,
        ]);
        Attendance::create([
            'student_id' => $firstStudent->id,
            'attendance_date' => '2026-11-20',
            'status' => 'absent',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('adminDashboard', function (array $dashboard): bool {
                $this->assertSame([
                    ['weekStart' => '2026-11-14', 'weekEnd' => '2026-11-20', 'status' => 'absent', 'count' => 1],
                    ['weekStart' => '2026-11-21', 'weekEnd' => '2026-11-27', 'status' => 'present', 'count' => 1],
                    ['weekStart' => '2026-11-28', 'weekEnd' => '2026-12-04', 'status' => 'absent', 'count' => 1],
                    ['weekStart' => '2026-11-28', 'weekEnd' => '2026-12-04', 'status' => 'present', 'count' => 1],
                ], $dashboard['recentWeeklyAttendanceSummary']->all());

                return true;
            });
    }

    public function test_servant_receives_dashboard_without_admin_statistics(): void
    {
        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));
        $service = $this->createGrade('Preparatory Service', 'preparatory', 'First Grade', 1)->service;
        $servant->services()->attach($service);

        $this->actingAs($servant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewMissing('adminDashboard');
    }

    public function test_admin_sees_all_dashboard_sections_and_quick_links_without_student_details(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Service', 'service', 'Grade', 1);
        $student = Student::factory()->create([
            'grade_id' => $grade->id,
            'full_name' => 'Confidential Student',
        ]);
        Attendance::create([
            'student_id' => $student->id,
            'attendance_date' => '2026-12-03',
            'status' => 'present',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText([
                'إجمالي المخدومين',
                'إجمالي حسابات المستخدمين النشطة',
                'المخدومون حسب الخدمة',
                'المخدومون حسب الصف',
                'حضور الأسبوع الحالي',
                'ملخص الحضور الأسبوعي لآخر ستة أسابيع',
                'روابط الإدارة السريعة',
                'Service',
                'Grade',
                '2026-12-04',
            ])
            ->assertSee('href="'.route('admin.students.index').'"', false)
            ->assertSee('href="'.route('admin.attendance.index').'"', false)
            ->assertSee('href="'.route('admin.users.index').'"', false)
            ->assertDontSeeText('Confidential Student');
    }

    public function test_preparatory_only_servant_sees_only_authorized_dashboard_data(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = $this->createAdmin();
        $preparatory = $this->createGrade('Preparatory Service', 'preparatory', 'Preparatory Grade', 1);
        $secondary = $this->createGrade('Secondary Service', 'secondary', 'Secondary Grade', 1);
        $servant = $this->createServant([$preparatory->service]);
        $student = Student::factory()->create(['grade_id' => $preparatory->id]);
        $unauthorizedStudent = Student::factory()->create([
            'grade_id' => $secondary->id,
            'full_name' => 'Unauthorized Student',
        ]);
        Attendance::create([
            'student_id' => $student->id,
            'attendance_date' => '2026-12-03',
            'status' => 'present',
            'recorded_by' => $admin->id,
        ]);
        Attendance::create([
            'student_id' => $unauthorizedStudent->id,
            'attendance_date' => '2026-12-03',
            'status' => 'absent',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($servant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewMissing('adminDashboard')
            ->assertViewHas('servantDashboard', function (array $dashboard): bool {
                $this->assertSame(1, $dashboard['totalStudents']);
                $this->assertSame(['present' => 1, 'absent' => 0], $dashboard['currentWeekAttendance']);
                $this->assertSame(1, $dashboard['studentsByService']->sum('studentCount'));

                return true;
            })
            ->assertSeeText('مرحبًا، '.$servant->name)
            ->assertSeeText('إجمالي المخدومين في خدماتك')
            ->assertSeeText('Preparatory Service')
            ->assertSeeText('حضور الأسبوع الحالي')
            ->assertDontSeeText([
                'Unauthorized Student',
                'Secondary Service',
                'Secondary Grade',
                'إجمالي حسابات المستخدمين النشطة',
                'إجمالي الخدام',
            ])
            ->assertSee('href="'.route('admin.students.index').'"', false)
            ->assertSee('href="'.route('admin.attendance.index').'"', false)
            ->assertDontSee('href="'.route('admin.users.index').'"', false)
            ->assertDontSee('href="'.route('admin.services.index').'"', false)
            ->assertDontSee('href="'.route('admin.grades.index').'"', false);
    }

    public function test_secondary_only_servant_sees_secondary_counts_and_attendance_only(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = $this->createAdmin();
        $preparatory = $this->createGrade('Preparatory Service', 'preparatory', 'Preparatory Grade', 1);
        $secondary = $this->createGrade('Secondary Service', 'secondary', 'Secondary Grade', 1);
        $servant = $this->createServant([$secondary->service]);
        $preparatoryStudent = Student::factory()->create(['grade_id' => $preparatory->id]);
        $secondaryStudent = Student::factory()->create(['grade_id' => $secondary->id]);
        Attendance::create([
            'student_id' => $preparatoryStudent->id,
            'attendance_date' => '2026-12-03',
            'status' => 'absent',
            'recorded_by' => $admin->id,
        ]);
        Attendance::create([
            'student_id' => $secondaryStudent->id,
            'attendance_date' => '2026-12-03',
            'status' => 'present',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($servant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('servantDashboard', function (array $dashboard): bool {
                $this->assertSame(1, $dashboard['totalStudents']);
                $this->assertSame(['present' => 1, 'absent' => 0], $dashboard['currentWeekAttendance']);
                $this->assertSame([[
                    'serviceId' => 2,
                    'serviceName' => 'Secondary Service',
                    'studentCount' => 1,
                ]], $dashboard['studentsByService']->all());

                return true;
            })
            ->assertSeeText('Secondary Service')
            ->assertDontSeeText('Preparatory Service')
            ->assertDontSeeText('إجمالي الخدام')
            ->assertViewMissing('adminDashboard');
    }

    public function test_dual_service_servant_sees_both_service_statistics(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = $this->createAdmin();
        $preparatory = $this->createGrade('Preparatory Service', 'preparatory', 'Preparatory Grade', 1);
        $secondary = $this->createGrade('Secondary Service', 'secondary', 'Secondary Grade', 1);
        $servant = $this->createServant([$preparatory->service, $secondary->service]);
        $preparatoryStudent = Student::factory()->create(['grade_id' => $preparatory->id]);
        $secondaryStudent = Student::factory()->create(['grade_id' => $secondary->id]);
        Attendance::create([
            'student_id' => $preparatoryStudent->id,
            'attendance_date' => '2026-12-03',
            'status' => 'present',
            'recorded_by' => $admin->id,
        ]);
        Attendance::create([
            'student_id' => $secondaryStudent->id,
            'attendance_date' => '2026-12-03',
            'status' => 'absent',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($servant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('servantDashboard', function (array $dashboard): bool {
                $this->assertSame(2, $dashboard['totalStudents']);
                $this->assertSame(['present' => 1, 'absent' => 1], $dashboard['currentWeekAttendance']);

                return true;
            })
            ->assertSeeText(['Preparatory Service', 'Secondary Service'])
            ->assertDontSeeText('إجمالي الخدام')
            ->assertViewMissing('adminDashboard');
    }

    public function test_admin_dashboard_reports_service_student_servant_and_attendance_totals(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = $this->createAdmin();
        $preparatory = $this->createGrade('Preparatory Service', 'preparatory', 'Preparatory Grade', 1);
        $secondary = $this->createGrade('Secondary Service', 'secondary', 'Secondary Grade', 1);
        $preparatoryStudent = Student::factory()->create(['grade_id' => $preparatory->id]);
        Student::factory()->create(['grade_id' => $preparatory->id]);
        $secondaryStudent = Student::factory()->create(['grade_id' => $secondary->id]);
        $this->createServant([$preparatory->service]);
        $this->createServant([$secondary->service]);
        $this->createServant([$preparatory->service, $secondary->service]);
        Attendance::create([
            'student_id' => $preparatoryStudent->id,
            'attendance_date' => '2026-12-03',
            'status' => 'present',
            'recorded_by' => $admin->id,
        ]);
        Attendance::create([
            'student_id' => $secondaryStudent->id,
            'attendance_date' => '2026-12-03',
            'status' => 'absent',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('adminDashboard', function (array $dashboard): bool {
                $this->assertSame(3, $dashboard['totalStudents']);
                $this->assertSame(2, $dashboard['preparatoryStudents']);
                $this->assertSame(1, $dashboard['secondaryStudents']);
                $this->assertSame(3, $dashboard['totalServants']);
                $this->assertSame(2, $dashboard['preparatoryServants']);
                $this->assertSame(2, $dashboard['secondaryServants']);
                $this->assertSame(1, $dashboard['dualServiceServants']);
                $this->assertSame(['present' => 1, 'absent' => 1], $dashboard['currentWeekAttendance']);

                return true;
            })
            ->assertSeeText(['مخدومو إعدادي', 'مخدومو ثانوي', 'إجمالي الخدام']);
    }

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_receives_zero_counts_and_empty_groups_when_no_data_exists(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('adminDashboard', static function (array $dashboard): bool {
                return $dashboard['totalStudents'] === 0
                    && $dashboard['totalActiveAccounts'] === 1
                    && $dashboard['studentsByService']->isEmpty()
                    && $dashboard['studentsByGrade']->isEmpty()
                    && $dashboard['currentWeekAttendance'] === ['present' => 0, 'absent' => 0]
                    && $dashboard['recentWeeklyAttendanceSummary']->isEmpty();
            })
            ->assertSeeText([
                '0',
                'لا توجد بيانات خدمات لعرضها.',
                'لا توجد بيانات صفوف لعرضها.',
                'لا توجد سجلات حضور خلال الأسابيع الستة الماضية.',
            ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createAdmin(array $attributes = []): User
    {
        $admin = User::factory()->create($attributes);
        $admin->assignRole($this->createRole('Admin'));

        return $admin;
    }

    private function createRole(string $name): Role
    {
        return Role::firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }

    /**
     * @param  array<int, Service>  $services
     */
    private function createServant(array $services): User
    {
        $servant = User::factory()->create([
            'is_active' => true,
            'account_status' => 'active',
        ]);
        $servant->assignRole($this->createRole('Servant'));
        $servant->services()->attach(
            collect($services)->map(static fn (Service $service): int => $service->id)->all()
        );

        return $servant;
    }

    private function createGrade(string $serviceName, string $serviceSlug, string $gradeName, int $level): Grade
    {
        $service = Service::firstOrCreate(
            ['slug' => $serviceSlug],
            ['name' => $serviceName]
        );

        return $service->grades()->create([
            'name' => $gradeName,
            'level' => $level,
        ]);
    }
}
