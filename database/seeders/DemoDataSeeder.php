<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed repeatable fictional data for local development and testing only.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo data may only be seeded in local or testing environments.');
        }

        $this->call([
            CoreDataSeeder::class,
            RolePermissionSeeder::class,
        ]);

        $services = Service::query()
            ->whereIn('slug', ['preparatory', 'secondary'])
            ->get()
            ->keyBy('slug');

        $servantDefinitions = [
            'preparatory' => [
                'name' => 'خادم تجريبي للإعدادي',
                'email' => 'demo.servant.preparatory@example.test',
                'phone' => '000-000-3001',
                'service_slugs' => ['preparatory'],
            ],
            'secondary' => [
                'name' => 'خادم تجريبي للثانوي',
                'email' => 'demo.servant.secondary@example.test',
                'phone' => '000-000-3002',
                'service_slugs' => ['secondary'],
            ],
            'both' => [
                'name' => 'خادم تجريبي للخدمتين',
                'email' => 'demo.servant.both@example.test',
                'phone' => '000-000-3003',
                'service_slugs' => ['preparatory', 'secondary'],
            ],
        ];

        $servantsByService = [];

        foreach ($servantDefinitions as $identity => $servantData) {
            $servant = User::query()->firstOrCreate(
                ['email' => $servantData['email']],
                [
                    'name' => $servantData['name'],
                    'phone' => $servantData['phone'],
                    'password' => Hash::make(Str::random(48)),
                    'is_active' => true,
                    'account_status' => 'active',
                ],
            );
            $servant->forceFill([
                'name' => $servantData['name'],
                'phone' => $servantData['phone'],
                'is_active' => true,
                'account_status' => 'active',
            ])->save();
            $servant->syncRoles(['Servant']);
            $servant->services()->sync(
                collect($servantData['service_slugs'])
                    ->map(static fn (string $slug): int => (int) $services->get($slug)->id)
                    ->all(),
            );

            if ($identity === 'preparatory') {
                $servantsByService['preparatory'] = $servant;
            }

            if ($identity === 'secondary') {
                $servantsByService['secondary'] = $servant;
            }
        }

        $servedPeopleByGrade = [
            'preparatory' => [
                1 => [
                    ['name' => 'آدم المثال التجريبي', 'birth_date' => '2013-04-12'],
                    ['name' => 'ليلى المثال التجريبي', 'birth_date' => '2013-09-08'],
                ],
                2 => [
                    ['name' => 'سليم البيانات التجريبية', 'birth_date' => '2012-02-16'],
                    ['name' => 'مريم البيانات التجريبية', 'birth_date' => '2012-11-21'],
                ],
                3 => [
                    ['name' => 'يوسف السجل الافتراضي', 'birth_date' => '2011-06-03'],
                    ['name' => 'نور السجل الافتراضي', 'birth_date' => '2011-12-14'],
                ],
            ],
            'secondary' => [
                1 => [
                    ['name' => 'مالك النموذج التجريبي', 'birth_date' => '2010-03-19'],
                    ['name' => 'جنى النموذج التجريبي', 'birth_date' => '2010-10-25'],
                ],
                2 => [
                    ['name' => 'فارس البيانات الافتراضية', 'birth_date' => '2009-01-11'],
                    ['name' => 'هنا البيانات الافتراضية', 'birth_date' => '2009-08-07'],
                ],
                3 => [
                    ['name' => 'رامي المثال الافتراضي', 'birth_date' => '2008-05-22'],
                    ['name' => 'دانا المثال الافتراضي', 'birth_date' => '2008-12-02'],
                ],
            ],
        ];

        $students = [];
        $studentNumber = 1;

        foreach ($servedPeopleByGrade as $serviceSlug => $gradeSamples) {
            $service = $services->get($serviceSlug);

            foreach ($gradeSamples as $gradeLevel => $samples) {
                $grade = Grade::query()
                    ->where('service_id', $service->id)
                    ->where('level', $gradeLevel)
                    ->firstOrFail();

                foreach ($samples as $sample) {
                    $student = Student::withTrashed()->updateOrCreate(
                        ['email' => sprintf('student.%02d@example.test', $studentNumber)],
                        [
                            'grade_id' => $grade->id,
                            'full_name' => $sample['name'],
                            'birth_date' => $sample['birth_date'],
                            'phone' => sprintf('000-000-%04d', 1000 + $studentNumber),
                            'guardian_phone' => sprintf('000-000-%04d', 2000 + $studentNumber),
                            'address' => sprintf('عنوان تجريبي رقم %02d', $studentNumber),
                        ],
                    );

                    if (! $student->trashed()) {
                        $students[] = $student;
                    }

                    $studentNumber++;
                }
            }
        }

        $attendanceDates = [
            today()->subDays(2),
            today()->subDays(9),
        ];

        foreach ($students as $studentIndex => $student) {
            $serviceSlug = $student->grade->service->slug;
            $recorder = $servantsByService[$serviceSlug];

            foreach ($attendanceDates as $dateIndex => $attendanceDate) {
                Attendance::query()->updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'attendance_date' => $attendanceDate,
                    ],
                    [
                        'status' => ($studentIndex + $dateIndex) % 2 === 0 ? 'present' : 'absent',
                        'recorded_by' => $recorder->id,
                    ],
                );
            }
        }
    }
}
