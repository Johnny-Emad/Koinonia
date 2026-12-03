<?php

namespace Database\Factories;

use App\Models\Grade;
use App\Models\Service;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'grade_id' => static function (): int {
                $service = Service::query()->firstOrCreate(
                    ['slug' => 'preparatory'],
                    ['name' => 'Preparatory'],
                );
                $grade = Grade::query()->firstOrCreate(
                    [
                        'service_id' => $service->id,
                        'level' => 1,
                    ],
                    ['name' => 'أولى إعدادي'],
                );

                return $grade->id;
            },
            'full_name' => fake()->name(),
            'birth_date' => fake()->dateTimeBetween('-50 years', 'today')->format('Y-m-d'),
            'phone' => fake()->numerify('000-000-####'),
            'guardian_phone' => fake()->numerify('000-000-####'),
            'email' => fake()->optional()->safeEmail(),
            'address' => fake()->optional()->address(),
        ];
    }
}
