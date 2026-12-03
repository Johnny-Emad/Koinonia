<?php

namespace Tests\Feature\Database\Seeders;

use App\Models\Grade;
use App\Models\Service;
use Database\Seeders\CoreDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class CoreDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_two_services_with_three_arabic_grades_each(): void
    {
        $this->seed(CoreDataSeeder::class);

        $this->assertDatabaseCount('services', 2);
        $this->assertDatabaseCount('grades', 6);

        $expectedGrades = [
            'preparatory' => [
                1 => 'أولى إعدادي',
                2 => 'تانية إعدادي',
                3 => 'تالتة إعدادي',
            ],
            'secondary' => [
                1 => 'أولى ثانوي',
                2 => 'تانية ثانوي',
                3 => 'تالتة ثانوي',
            ],
        ];
        $expectedServices = [
            'preparatory' => ['Preparatory', 'إعدادي'],
            'secondary' => ['Secondary', 'ثانوي'],
        ];

        foreach ($expectedGrades as $slug => $gradeNames) {
            $service = Service::query()->where('slug', $slug)->firstOrFail();
            $this->assertSame($expectedServices[$slug][0], $service->name);
            $this->assertSame($expectedServices[$slug][1], $service->description);
            $this->assertSame(
                $gradeNames,
                Grade::query()
                    ->where('service_id', $service->id)
                    ->orderBy('level')
                    ->pluck('name', 'level')
                    ->all(),
            );
        }
    }

    public function test_repeated_runs_do_not_duplicate_core_records(): void
    {
        $this->seed(CoreDataSeeder::class);
        $this->seed(CoreDataSeeder::class);

        $this->assertDatabaseCount('services', 2);
        $this->assertDatabaseCount('grades', 6);
    }

    public function test_it_does_not_delete_preexisting_extra_services(): void
    {
        Service::query()->create([
            'name' => 'Custom Service',
            'slug' => 'custom-service',
        ]);
        $caughtException = null;

        try {
            $this->seed(CoreDataSeeder::class);
        } catch (RuntimeException $exception) {
            $caughtException = $exception;
        }

        $this->assertStringContainsString(
            'exactly two services and six grades',
            $caughtException?->getMessage() ?? '',
        );
        $this->assertDatabaseCount('services', 1);
        $this->assertDatabaseHas('services', ['slug' => 'custom-service']);
        $this->assertDatabaseCount('grades', 0);
    }
}
