<?php

namespace Tests\Feature\Admin;

use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ServiceAndGradeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_can_view_services_and_grades_grouped_with_arabic_names(): void
    {
        $admin = $this->createAdmin();
        $preparatory = $this->createService('Preparatory Service', 'preparatory');
        $secondary = $this->createService('Secondary Service', 'secondary');
        $preparatory->grades()->create(['name' => 'أولى إعدادي', 'level' => 1]);
        $secondary->grades()->create(['name' => 'أولى ثانوي', 'level' => 1]);

        $this->actingAs($admin)
            ->get(route('admin.services.index'))
            ->assertOk()
            ->assertSeeText('Preparatory Service')
            ->assertSeeText('preparatory')
            ->assertSeeText('Secondary Service');

        $this->get(route('admin.grades.index'))
            ->assertOk()
            ->assertSeeText('Preparatory Service')
            ->assertSeeText('أولى إعدادي')
            ->assertSeeText('Secondary Service')
            ->assertSeeText('أولى ثانوي');
    }

    public function test_admin_can_create_and_edit_a_service(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'name' => 'Preparatory Service',
                'slug' => 'preparatory',
            ])
            ->assertRedirect(route('admin.services.index'))
            ->assertSessionHas('success', 'تم إنشاء الخدمة بنجاح.');

        $service = Service::query()->where('slug', 'preparatory')->firstOrFail();

        $this->put(route('admin.services.update', $service), [
            'name' => 'Preparatory Service',
            'slug' => 'preparatory',
        ])
            ->assertRedirect(route('admin.services.edit', $service))
            ->assertSessionHas('success', 'تم تحديث الخدمة بنجاح.');

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'name' => 'Preparatory Service',
            'slug' => 'preparatory',
        ]);
    }

    public function test_duplicate_service_names_and_slugs_are_rejected(): void
    {
        $admin = $this->createAdmin();
        $this->createService('Preparatory Service', 'preparatory');

        $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'name' => 'Preparatory Service',
                'slug' => 'another-slug',
            ])
            ->assertSessionHasErrors(['name' => 'اسم الخدمة مستخدم بالفعل.']);

        $this->post(route('admin.services.store'), [
            'name' => 'Another Service',
            'slug' => 'preparatory',
        ])
            ->assertSessionHasErrors(['slug' => 'معرّف الخدمة مستخدم بالفعل.']);

        $this->assertDatabaseCount('services', 1);
    }

    public function test_admin_can_create_and_edit_a_grade_with_the_correct_arabic_name(): void
    {
        $admin = $this->createAdmin();
        $service = $this->createService('Preparatory Service', 'preparatory');

        $this->actingAs($admin)
            ->post(route('admin.grades.store'), [
                'service_id' => $service->id,
                'level' => 1,
            ])
            ->assertRedirect(route('admin.grades.index'))
            ->assertSessionHas('success', 'تم إنشاء الصف بنجاح.');

        $grade = Grade::query()->where('service_id', $service->id)->firstOrFail();
        $this->assertSame('أولى إعدادي', $grade->name);

        $this->put(route('admin.grades.update', $grade), [
            'service_id' => $service->id,
            'level' => 2,
        ])
            ->assertRedirect(route('admin.grades.index'))
            ->assertSessionHas('success', 'تم تحديث الصف بنجاح.');

        $this->assertDatabaseHas('grades', [
            'id' => $grade->id,
            'service_id' => $service->id,
            'name' => 'تانية إعدادي',
            'level' => 2,
        ]);
    }

    public function test_all_defined_service_levels_receive_the_correct_arabic_names(): void
    {
        $admin = $this->createAdmin();
        $services = [
            [
                'service' => $this->createService('Preparatory Service', 'preparatory'),
                'grade_names' => [
                    1 => 'أولى إعدادي',
                    2 => 'تانية إعدادي',
                    3 => 'تالتة إعدادي',
                ],
            ],
            [
                'service' => $this->createService('Secondary Service', 'secondary'),
                'grade_names' => [
                    1 => 'أولى ثانوي',
                    2 => 'تانية ثانوي',
                    3 => 'تالتة ثانوي',
                ],
            ],
        ];

        $this->actingAs($admin);

        foreach ($services as $serviceData) {
            $service = $serviceData['service'];

            foreach ($serviceData['grade_names'] as $level => $name) {
                $this->post(route('admin.grades.store'), [
                    'service_id' => $service->id,
                    'level' => $level,
                ])->assertRedirect(route('admin.grades.index'));

                $this->assertDatabaseHas('grades', [
                    'service_id' => $service->id,
                    'level' => $level,
                    'name' => $name,
                ]);
            }
        }
    }

    public function test_duplicate_grade_levels_within_a_service_are_rejected(): void
    {
        $admin = $this->createAdmin();
        $service = $this->createService('Preparatory Service', 'preparatory');
        $service->grades()->createMany([
            ['name' => 'أولى إعدادي', 'level' => 1],
            ['name' => 'تانية إعدادي', 'level' => 2],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.grades.store'), [
                'service_id' => $service->id,
                'level' => 1,
            ])
            ->assertSessionHasErrors(['level' => 'يوجد مستوى بهذا الرقم ضمن الخدمة المحددة.']);

        $gradeToUpdate = Grade::query()->where('service_id', $service->id)->where('level', 2)->firstOrFail();

        $this->put(route('admin.grades.update', $gradeToUpdate), [
            'service_id' => $service->id,
            'level' => 1,
        ])
            ->assertSessionHasErrors(['level' => 'يوجد مستوى بهذا الرقم ضمن الخدمة المحددة.']);

        $this->assertDatabaseCount('grades', 2);
    }

    public function test_the_same_grade_level_is_allowed_in_different_services(): void
    {
        $admin = $this->createAdmin();
        $preparatory = $this->createService('Preparatory Service', 'preparatory');
        $secondary = $this->createService('Secondary Service', 'secondary');

        $this->actingAs($admin)
            ->post(route('admin.grades.store'), [
                'service_id' => $preparatory->id,
                'level' => 1,
            ])
            ->assertRedirect(route('admin.grades.index'));

        $this->post(route('admin.grades.store'), [
            'service_id' => $secondary->id,
            'level' => 1,
        ])
            ->assertRedirect(route('admin.grades.index'));

        $this->assertDatabaseHas('grades', [
            'service_id' => $preparatory->id,
            'name' => 'أولى إعدادي',
            'level' => 1,
        ]);
        $this->assertDatabaseHas('grades', [
            'service_id' => $secondary->id,
            'name' => 'أولى ثانوي',
            'level' => 1,
        ]);
    }

    #[DataProvider('outOfRangeLevels')]
    public function test_grade_levels_outside_one_to_three_are_rejected(int $level): void
    {
        $admin = $this->createAdmin();
        $service = $this->createService('Preparatory Service', 'preparatory');

        $this->actingAs($admin)
            ->post(route('admin.grades.store'), [
                'service_id' => $service->id,
                'level' => $level,
            ])
            ->assertSessionHasErrors(['level' => 'يجب أن يكون المستوى بين 1 و3.']);

        $this->assertDatabaseCount('grades', 0);
    }

    public static function outOfRangeLevels(): array
    {
        return [
            'below minimum' => [0],
            'above maximum' => [4],
        ];
    }

    public function test_grade_level_must_be_an_integer(): void
    {
        $admin = $this->createAdmin();
        $service = $this->createService('Preparatory Service', 'preparatory');

        $this->actingAs($admin)
            ->post(route('admin.grades.store'), [
                'service_id' => $service->id,
                'level' => '1.5',
            ])
            ->assertSessionHasErrors(['level' => 'يجب أن يكون المستوى رقمًا صحيحًا.']);

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_servants_receive_forbidden_for_service_and_grade_management(): void
    {
        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));
        $service = $this->createService('Preparatory Service', 'preparatory');
        $servant->services()->attach($service);

        $this->actingAs($servant);

        foreach ([
            route('admin.services.index'),
            route('admin.services.create'),
            route('admin.grades.index'),
            route('admin.grades.create'),
        ] as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_guests_are_redirected_from_service_and_grade_management(): void
    {
        foreach ([
            route('admin.services.index'),
            route('admin.services.create'),
            route('admin.grades.index'),
            route('admin.grades.create'),
        ] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_service_grade_and_student_relationships_are_preserved_without_delete_routes(): void
    {
        $admin = $this->createAdmin();
        $service = $this->createService('Preparatory Service', 'preparatory');
        $grade = $service->grades()->create(['name' => 'أولى إعدادي', 'level' => 1]);
        $student = Student::create([
            'grade_id' => $grade->id,
            'full_name' => 'Student Name',
            'birth_date' => '2012-05-10',
        ]);

        $this->actingAs($admin)
            ->delete('/admin/services/'.$service->id)
            ->assertMethodNotAllowed();

        $this->delete('/admin/grades/'.$grade->id)
            ->assertMethodNotAllowed();

        $this->assertSame($service->id, $grade->fresh()->service->id);
        $this->assertSame($grade->id, $student->fresh()->grade->id);
        $this->assertDatabaseHas('services', ['id' => $service->id]);
        $this->assertDatabaseHas('grades', ['id' => $grade->id, 'service_id' => $service->id]);
        $this->assertDatabaseHas('students', ['id' => $student->id, 'grade_id' => $grade->id]);
    }

    public function test_service_deletion_is_restricted_while_grades_exist(): void
    {
        $service = $this->createService('Preparatory Service', 'preparatory');
        $service->grades()->create(['name' => 'أولى إعدادي', 'level' => 1]);

        $this->expectException(QueryException::class);

        $service->delete();
    }

    public function test_grade_deletion_is_restricted_while_students_exist(): void
    {
        $service = $this->createService('Preparatory Service', 'preparatory');
        $grade = $service->grades()->create(['name' => 'أولى إعدادي', 'level' => 1]);
        Student::create([
            'grade_id' => $grade->id,
            'full_name' => 'Student Name',
            'birth_date' => '2012-05-10',
        ]);

        $this->expectException(QueryException::class);

        $grade->delete();
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole($this->createRole('Admin'));

        return $admin;
    }

    private function createRole(string $name): Role
    {
        return Role::create([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }

    private function createService(string $name, string $slug): Service
    {
        return Service::create([
            'name' => $name,
            'slug' => $slug,
        ]);
    }
}
