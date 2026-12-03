<?php

namespace Database\Seeders;

use App\Models\Grade;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CoreDataSeeder extends Seeder
{
    /**
     * Seed foundational services and grades without deleting existing records.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $services = [
                'preparatory' => [
                    'name' => 'Preparatory',
                    'description' => 'إعدادي',
                    'grades' => [
                        1 => 'أولى إعدادي',
                        2 => 'تانية إعدادي',
                        3 => 'تالتة إعدادي',
                    ],
                ],
                'secondary' => [
                    'name' => 'Secondary',
                    'description' => 'ثانوي',
                    'grades' => [
                        1 => 'أولى ثانوي',
                        2 => 'تانية ثانوي',
                        3 => 'تالتة ثانوي',
                    ],
                ],
            ];

            foreach ($services as $slug => $serviceData) {
                $service = Service::query()->updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $serviceData['name'],
                        'description' => $serviceData['description'],
                    ],
                );

                foreach ($serviceData['grades'] as $level => $name) {
                    Grade::query()->updateOrCreate(
                        [
                            'service_id' => $service->id,
                            'level' => $level,
                        ],
                        ['name' => $name],
                    );
                }
            }

            if (Service::query()->count() !== 2 || Grade::query()->count() !== 6) {
                throw new RuntimeException(
                    'Core seeding requires exactly two services and six grades. Existing extra records were not changed.'
                );
            }
        });
    }
}
