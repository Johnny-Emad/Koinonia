<?php

namespace Tests\Feature\Admin;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_can_view_paginated_students_list(): void
    {
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $student = Student::factory()->create([
            'grade_id' => $grade->id,
            'full_name' => 'Mina George',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertViewHas('students')
            ->assertSeeText('Mina George')
            ->assertSeeText('Preparatory Service')
            ->assertSeeText('أولى إعدادي');

        $this->assertModelExists($student);
    }

    public function test_admin_can_create_a_student(): void
    {
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Secondary Service', 'secondary', 'أولى ثانوي', 1);

        $this->actingAs($admin)
            ->post(route('admin.students.store'), [
                'full_name' => 'New Student',
                'grade_id' => $grade->id,
                'birth_date' => '2012-05-10',
                'phone' => '555-0100',
                'guardian_phone' => '555-0101',
                'email' => 'student@example.test',
                'address' => 'New Address',
            ])
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('students', [
            'grade_id' => $grade->id,
            'full_name' => 'New Student',
            'birth_date' => '2012-05-10 00:00:00',
            'phone' => '555-0100',
            'guardian_phone' => '555-0101',
            'email' => 'student@example.test',
            'address' => 'New Address',
        ]);
    }

    public function test_admin_can_view_student_details(): void
    {
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'تانية إعدادي', 2);
        $student = Student::factory()->create([
            'grade_id' => $grade->id,
            'full_name' => 'Detail Student',
            'phone' => '555-0101',
            'guardian_phone' => '555-0199',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertSeeText('Detail Student')
            ->assertSeeText('Preparatory Service')
            ->assertSeeText('تانية إعدادي')
            ->assertSeeText('555-0101')
            ->assertSeeText('555-0199');
    }

    public function test_admin_can_view_students_from_both_services(): void
    {
        $admin = $this->createAdmin();
        $preparatory = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $secondary = $this->createGrade('Secondary Service', 'secondary', 'أولى ثانوي', 1);
        Student::factory()->create([
            'grade_id' => $preparatory->id,
            'full_name' => 'Preparatory Student',
        ]);
        Student::factory()->create([
            'grade_id' => $secondary->id,
            'full_name' => 'Secondary Student',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSeeText('Preparatory Student')
            ->assertSeeText('Secondary Student');
    }

    public function test_admin_can_edit_a_student(): void
    {
        $admin = $this->createAdmin();
        $oldGrade = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $newGrade = $this->createGrade('Secondary Service', 'secondary', 'تالتة ثانوي', 3);
        $student = Student::factory()->create([
            'grade_id' => $oldGrade->id,
            'full_name' => 'Old Student',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.students.update', $student), [
                'full_name' => 'Updated Student',
                'grade_id' => $newGrade->id,
                'birth_date' => '2011-07-14',
                'phone' => '',
                'guardian_phone' => '',
                'email' => '',
                'address' => '',
            ])
            ->assertRedirect(route('admin.students.edit', $student))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'grade_id' => $newGrade->id,
            'full_name' => 'Updated Student',
            'birth_date' => '2011-07-14 00:00:00',
            'phone' => null,
            'guardian_phone' => null,
            'email' => null,
            'address' => null,
        ]);
    }

    public function test_search_matches_full_name(): void
    {
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        Student::factory()->create(['grade_id' => $grade->id, 'full_name' => 'Mariam Adel']);
        Student::factory()->create(['grade_id' => $grade->id, 'full_name' => 'Other Person']);

        $this->actingAs($admin)
            ->get(route('admin.students.index', ['search' => 'Mariam']))
            ->assertOk()
            ->assertSeeText('Mariam Adel')
            ->assertDontSeeText('Other Person');
    }

    public function test_service_and_grade_filters_return_matching_students_only(): void
    {
        $admin = $this->createAdmin();
        $preparatory = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $secondary = $this->createGrade('Secondary Service', 'secondary', 'أولى ثانوي', 1);
        Student::factory()->create(['grade_id' => $preparatory->id, 'full_name' => 'Preparatory Student']);
        Student::factory()->create(['grade_id' => $secondary->id, 'full_name' => 'Secondary Student']);

        $this->actingAs($admin)
            ->get(route('admin.students.index', [
                'service_id' => $preparatory->service_id,
                'grade_id' => $preparatory->id,
            ]))
            ->assertOk()
            ->assertSeeText('Preparatory Student')
            ->assertDontSeeText('Secondary Student');
    }

    public function test_grade_filter_rejects_a_grade_from_a_different_service(): void
    {
        $admin = $this->createAdmin();
        $preparatory = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $secondary = $this->createGrade('Secondary Service', 'secondary', 'أولى ثانوي', 1);
        Student::factory()->create(['grade_id' => $preparatory->id, 'full_name' => 'Preparatory Student']);
        Student::factory()->create(['grade_id' => $secondary->id, 'full_name' => 'Secondary Student']);

        $this->actingAs($admin)
            ->get(route('admin.students.index', [
                'service_id' => $preparatory->service_id,
                'grade_id' => $secondary->id,
            ]))
            ->assertOk()
            ->assertDontSeeText('Preparatory Student')
            ->assertDontSeeText('Secondary Student');
    }

    public function test_invalid_student_data_is_rejected(): void
    {
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);

        $this->actingAs($admin)
            ->post(route('admin.students.store'), [
                'full_name' => '',
                'grade_id' => $grade->id,
                'email' => 'not-an-email',
            ])
            ->assertSessionHasErrors(['full_name', 'birth_date', 'email']);

        $this->assertDatabaseCount('students', 0);
    }

    public function test_invalid_grade_id_is_rejected(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.students.store'), [
                'full_name' => 'Invalid Grade Student',
                'grade_id' => 999999,
            ])
            ->assertSessionHasErrors(['grade_id']);

        $this->assertDatabaseCount('students', 0);
    }

    public function test_student_status_is_not_a_filter_or_persisted_field(): void
    {
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        Student::factory()->create(['grade_id' => $grade->id, 'full_name' => 'First Student']);
        $student = Student::factory()->create(['grade_id' => $grade->id, 'full_name' => 'Second Student']);

        $this->actingAs($admin)
            ->get(route('admin.students.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSeeText(['First Student', 'Second Student'])
            ->assertDontSeeText('غير نشط')
            ->assertDontSee('name="status"', false);

        $this->assertArrayNotHasKey('status', $student->fresh()->getAttributes());
    }

    public function test_servants_can_manage_students_in_an_assigned_service(): void
    {
        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $servant->services()->attach($grade->service_id);
        $student = Student::factory()->create(['grade_id' => $grade->id, 'full_name' => 'Private Student']);

        $this->actingAs($servant)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSeeText('Private Student');

        $this->get(route('admin.students.create'))
            ->assertOk()
            ->assertSeeText('أولى إعدادي');

        $this->get(route('admin.students.show', $student))->assertOk();
        $this->get(route('admin.students.edit', $student))->assertOk();
    }

    public function test_servants_cannot_access_students_or_grades_outside_their_service(): void
    {
        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));
        $preparatory = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $secondary = $this->createGrade('Secondary Service', 'secondary', 'أولى ثانوي', 1);
        $servant->services()->attach($preparatory->service_id);
        $preparatoryStudent = Student::factory()->create([
            'grade_id' => $preparatory->id,
            'full_name' => 'Authorized Student',
        ]);
        $secondaryStudent = Student::factory()->create([
            'grade_id' => $secondary->id,
            'full_name' => 'Unauthorized Student',
        ]);

        $this->actingAs($servant)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSeeText('Authorized Student')
            ->assertDontSeeText('Unauthorized Student');

        $this->get(route('admin.students.index', ['service_id' => $secondary->service_id]))->assertForbidden();
        $this->get(route('admin.students.index', ['grade_id' => $secondary->id]))->assertForbidden();
        $this->get(route('admin.students.show', $secondaryStudent))->assertForbidden();
        $this->get(route('admin.students.edit', $secondaryStudent))->assertForbidden();
        $this->get(route('admin.students.photo', $secondaryStudent))->assertForbidden();

        $this->post(route('admin.students.store'), [
            'full_name' => 'Forged Student',
            'grade_id' => $secondary->id,
        ])->assertForbidden();

        $this->put(route('admin.students.update', $preparatoryStudent), [
            'full_name' => 'Forged Update',
            'grade_id' => $secondary->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('students', ['full_name' => 'Forged Student']);
        $this->assertDatabaseHas('students', [
            'id' => $preparatoryStudent->id,
            'full_name' => 'Authorized Student',
            'grade_id' => $preparatory->id,
        ]);
    }

    public function test_secondary_only_and_dual_service_servants_see_only_granted_students(): void
    {
        $preparatory = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $secondary = $this->createGrade('Secondary Service', 'secondary', 'أولى ثانوي', 1);
        $preparatoryStudent = Student::factory()->create([
            'grade_id' => $preparatory->id,
            'full_name' => 'Preparatory Student',
        ]);
        $secondaryStudent = Student::factory()->create([
            'grade_id' => $secondary->id,
            'full_name' => 'Secondary Student',
        ]);
        $servantRole = $this->createRole('Servant');
        $secondaryServant = User::factory()->create();
        $secondaryServant->assignRole($servantRole);
        $secondaryServant->services()->attach($secondary->service_id);
        $dualServiceServant = User::factory()->create();
        $dualServiceServant->assignRole($servantRole);
        $dualServiceServant->services()->attach([$preparatory->service_id, $secondary->service_id]);

        $this->actingAs($secondaryServant)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSeeText('Secondary Student')
            ->assertDontSeeText('Preparatory Student');

        $this->get(route('admin.students.show', $preparatoryStudent))->assertForbidden();

        $this->actingAs($dualServiceServant)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSeeText(['Preparatory Student', 'Secondary Student']);
    }

    public function test_guests_are_redirected_from_student_management(): void
    {
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $student = Student::factory()->create(['grade_id' => $grade->id, 'full_name' => 'Guest Protected']);

        foreach ([
            route('admin.students.index'),
            route('admin.students.create'),
            route('admin.students.show', $student),
            route('admin.students.edit', $student),
        ] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_student_grade_and_service_relationships_work(): void
    {
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $student = Student::factory()->create([
            'grade_id' => $grade->id,
            'full_name' => 'Relationship Student',
        ]);

        $this->assertSame($grade->id, $student->fresh()->grade->id);
        $this->assertSame($grade->service_id, $student->fresh()->grade->service->id);
        $this->assertTrue($grade->students()->whereKey($student->id)->exists());
        $this->assertTrue($grade->service->grades()->whereKey($grade->id)->exists());
    }

    public function test_profile_photo_is_stored_privately_and_served_only_to_authorized_services(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);

        $this->actingAs($admin)
            ->post(route('admin.students.store'), [
                'full_name' => 'Photo Student',
                'grade_id' => $grade->id,
                'birth_date' => '2012-05-10',
                'profile_photo' => UploadedFile::fake()->image('student.jpg'),
            ])
            ->assertRedirect(route('admin.students.index'));

        $student = Student::query()->where('full_name', 'Photo Student')->firstOrFail();
        $this->assertNotNull($student->profile_photo_path);
        Storage::disk('local')->assertExists($student->profile_photo_path);
        Storage::disk('public')->assertMissing($student->profile_photo_path);

        $this->get(route('admin.students.photo', $student))->assertOk();

        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));
        $servant->services()->attach($grade->service_id);
        $this->actingAs($servant)
            ->get(route('admin.students.photo', $student))
            ->assertOk();
    }

    public function test_servants_cannot_delete_or_restore_students(): void
    {
        $servant = User::factory()->create();
        $servant->assignRole($this->createRole('Servant'));
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $servant->services()->attach($grade->service_id);
        $student = Student::factory()->create(['grade_id' => $grade->id, 'full_name' => 'Keep Student']);
        $deletedStudent = Student::factory()->create(['grade_id' => $grade->id]);
        $deletedStudent->delete();

        $this->actingAs($servant)
            ->get(route('admin.students.confirm-destroy', $student))
            ->assertForbidden();
        $this->delete(route('admin.students.destroy', $student), ['confirmation' => '1'])
            ->assertForbidden();
        $this->post(route('admin.students.restore', $deletedStudent->id))
            ->assertForbidden();

        $this->assertModelExists($student);
        $this->assertSoftDeleted('students', ['id' => $deletedStudent->id]);
    }

    public function test_admin_must_confirm_deletion_before_the_record_is_soft_deleted(): void
    {
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $student = Student::factory()->create([
            'grade_id' => $grade->id,
            'full_name' => 'Deletion Confirmation',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.students.confirm-destroy', $student))
            ->assertOk()
            ->assertSeeText('Deletion Confirmation')
            ->assertSeeText('سيُحذف سجل هذا المخدوم من القوائم المعتادة');

        $this->delete(route('admin.students.destroy', $student))
            ->assertSessionHasErrors('confirmation');

        $this->assertModelExists($student);
    }

    public function test_admin_can_soft_delete_and_undo_without_losing_attendance_history(): void
    {
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $student = Student::factory()->create([
            'grade_id' => $grade->id,
            'full_name' => 'Restorable Student',
        ]);
        $attendance = Attendance::create([
            'student_id' => $student->id,
            'attendance_date' => '2026-12-01',
            'status' => 'present',
            'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.students.destroy', $student), ['confirmation' => '1'])
            ->assertRedirect(route('admin.students.index'));

        $this->assertSoftDeleted('students', ['id' => $student->id]);
        $this->assertDatabaseHas('attendances', ['id' => $attendance->id, 'student_id' => $student->id]);
        $this->assertFalse(Student::query()->whereKey($student->id)->exists());
        $this->delete(route('admin.students.destroy', $student->id), ['confirmation' => '1'])
            ->assertNotFound();

        $this->get(route('admin.students.index'))
            ->assertOk()
            ->assertSeeText('تراجع عن الحذف')
            ->assertViewHas('students', fn ($students): bool => $students->getCollection()->isEmpty());

        $this->post(route('admin.students.undo', $student->id))
            ->assertRedirect(route('admin.students.index'));

        $this->assertModelExists($student);
        $this->assertDatabaseHas('attendances', ['id' => $attendance->id, 'student_id' => $student->id]);
        $this->post(route('admin.students.undo', $student->id))->assertNotFound();
        $this->post(route('admin.students.restore', $student->id))->assertNotFound();
    }

    public function test_undo_expires_after_30_seconds_but_admin_can_restore_the_deleted_record_later(): void
    {
        $admin = $this->createAdmin();
        $grade = $this->createGrade('Preparatory Service', 'preparatory', 'أولى إعدادي', 1);
        $student = Student::factory()->create([
            'grade_id' => $grade->id,
            'full_name' => 'Expired Undo Student',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.students.destroy', $student), ['confirmation' => '1'])
            ->assertRedirect(route('admin.students.index'));

        $this->travel(31)->seconds();

        $this->get(route('admin.students.index'))
            ->assertOk()
            ->assertDontSeeText('تراجع عن الحذف');
        $this->post(route('admin.students.undo', $student->id))->assertNotFound();
        $this->assertSoftDeleted('students', ['id' => $student->id]);

        $this->get(route('admin.students.deleted'))
            ->assertOk()
            ->assertSeeText('Expired Undo Student');
        $this->post(route('admin.students.restore', $student->id))
            ->assertRedirect(route('admin.students.deleted'));

        $this->assertModelExists($student);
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

    private function createGrade(string $serviceName, string $serviceSlug, string $gradeName, int $level): Grade
    {
        $service = Service::create([
            'name' => $serviceName,
            'slug' => $serviceSlug,
        ]);

        return $service->grades()->create([
            'name' => $gradeName,
            'level' => $level,
        ]);
    }
}
