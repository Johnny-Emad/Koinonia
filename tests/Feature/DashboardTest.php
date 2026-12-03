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

    public function test_admin_receives_active_student_and_active_account_counts(): void
    {
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Service', 'service', 'Grade', 1);
        Student::factory()->create(['grade_id' => $grade->id, 'status' => 'active']);
        Student::factory()->create(['grade_id' => $grade->id, 'status' => 'active']);
        Student::factory()->create(['grade_id' => $grade->id, 'status' => 'inactive']);
        $deletedStudent = Student::factory()->create(['grade_id' => $grade->id, 'status' => 'active']);
        $deletedStudent->delete();
        User::factory()->create(['is_active' => true]);
        User::factory()->create(['is_active' => false]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('adminDashboard', static fn (array $dashboard): bool => $dashboard['totalActiveStudents'] === 2
                && $dashboard['totalActiveAccounts'] === 2
            );
    }

    public function test_admin_receives_active_students_grouped_by_service_and_grade(): void
    {
        $admin = $this->createAdmin();
        $firstGrade = $this->createGrade('Service A', 'service-a', 'Grade A1', 1);
        $secondGrade = $this->createGrade('Service A', 'service-a', 'Grade A2', 2);
        $otherServiceGrade = $this->createGrade('Service B', 'service-b', 'Grade B1', 1);
        Student::factory()->count(2)->create(['grade_id' => $firstGrade->id, 'status' => 'active']);
        Student::factory()->create(['grade_id' => $secondGrade->id, 'status' => 'active']);
        Student::factory()->create(['grade_id' => $otherServiceGrade->id, 'status' => 'active']);
        Student::factory()->create(['grade_id' => $firstGrade->id, 'status' => 'inactive']);
        $deletedStudent = Student::factory()->create([
            'grade_id' => $secondGrade->id,
            'status' => 'active',
        ]);
        $deletedStudent->delete();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('adminDashboard', static function (array $dashboard): bool {
                return $dashboard['activeStudentsByService']->all() === [
                    [
                        'serviceId' => 1,
                        'serviceName' => 'Service A',
                        'studentCount' => 3,
                    ],
                    [
                        'serviceId' => 2,
                        'serviceName' => 'Service B',
                        'studentCount' => 1,
                    ],
                ] && $dashboard['activeStudentsByGrade']->all() === [
                    [
                        'gradeId' => 1,
                        'gradeName' => 'Grade A1',
                        'serviceId' => 1,
                        'serviceName' => 'Service A',
                        'studentCount' => 2,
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

    public function test_today_attendance_counts_only_recorded_present_and_absent_entries(): void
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
                $this->assertSame(['present' => 1, 'absent' => 1], $dashboard['todayAttendance']);

                return true;
            });
    }

    public function test_recent_attendance_summary_groups_the_last_seven_days_by_date_and_status(): void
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
            'attendance_date' => '2026-11-26',
            'status' => 'absent',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('adminDashboard', function (array $dashboard): bool {
                $this->assertSame([
                    ['date' => '2026-11-27', 'status' => 'present', 'count' => 1],
                    ['date' => '2026-12-03', 'status' => 'absent', 'count' => 1],
                    ['date' => '2026-12-03', 'status' => 'present', 'count' => 1],
                ], $dashboard['recentAttendanceSummary']->all());

                return true;
            });
    }

    public function test_servant_receives_dashboard_without_admin_statistics(): void
    {
        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));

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
            'status' => 'active',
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
                'إجمالي الطلاب النشطين',
                'إجمالي حسابات المستخدمين النشطة',
                'الطلاب حسب الخدمة',
                'الطلاب حسب الصف',
                'حضور اليوم',
                'ملخص الحضور لآخر سبعة أيام',
                'روابط الإدارة السريعة',
                'Service',
                'Grade',
                '2026-12-03',
            ])
            ->assertSee('href="'.route('admin.students.index').'"', false)
            ->assertSee('href="'.route('admin.attendance.index').'"', false)
            ->assertSee('href="'.route('admin.users.index').'"', false)
            ->assertDontSeeText('Confidential Student');
    }

    public function test_servant_sees_only_the_welcome_landing_page_without_global_data_or_admin_links(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = $this->createAdmin();
        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));
        $grade = $this->createGrade('Private Service', 'private-service', 'Private Grade', 1);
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

        $this->actingAs($servant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewMissing('adminDashboard')
            ->assertSeeText('مرحبًا، '.$servant->name)
            ->assertSeeText('نتمنى لك يومًا موفقًا.')
            ->assertDontSeeText([
                'إجمالي الطلاب النشطين',
                'إجمالي حسابات المستخدمين النشطة',
                'الطلاب حسب الخدمة',
                'الطلاب حسب الصف',
                'حضور اليوم',
                'ملخص الحضور لآخر سبعة أيام',
                'Confidential Student',
                'Private Service',
                'Private Grade',
            ])
            ->assertDontSee('href="'.route('admin.students.index').'"', false)
            ->assertDontSee('href="'.route('admin.attendance.index').'"', false)
            ->assertDontSee('href="'.route('admin.users.index').'"', false)
            ->assertDontSee('href="'.route('admin.services.index').'"', false)
            ->assertDontSee('href="'.route('admin.grades.index').'"', false);
    }

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_receives_zero_counts_and_empty_groups_when_no_data_exists(): void
    {
        $admin = $this->createAdmin(['is_active' => false]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('adminDashboard', static function (array $dashboard): bool {
                return $dashboard['totalActiveStudents'] === 0
                    && $dashboard['totalActiveAccounts'] === 0
                    && $dashboard['activeStudentsByService']->isEmpty()
                    && $dashboard['activeStudentsByGrade']->isEmpty()
                    && $dashboard['todayAttendance'] === ['present' => 0, 'absent' => 0]
                    && $dashboard['recentAttendanceSummary']->isEmpty();
            })
            ->assertSeeText([
                '0',
                'لا توجد بيانات خدمات لعرضها.',
                'لا توجد بيانات صفوف لعرضها.',
                'لا توجد سجلات حضور خلال الأيام السبعة الماضية.',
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
