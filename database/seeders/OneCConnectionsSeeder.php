<?php

namespace Database\Seeders;

use App\Domain\Integration\OneC\Models\OneCConnection;
use Illuminate\Database\Seeder;

class OneCConnectionsSeeder extends Seeder
{
    public function run(): void
    {
        $connections = [
            [
                'project_code' => 'aurora_residence',
                'project_name' => 'ЖК Аврора Резиденс',
                'base_url' => env('ONEC_AURORA_URL', 'http://1c-aurora.local:8080'),
                'username' => env('ONEC_AURORA_USERNAME', 'crm_aurora_user'),
                'password' => env('ONEC_AURORA_PASSWORD', 'aurora_password_123'),
                'timeout' => 30,
                'is_active' => true,
            ],
            [
                'project_code' => 'green_park',
                'project_name' => 'ЖК Грин Парк',
                'base_url' => env('ONEC_GREEN_PARK_URL', 'http://1c-greenpark.local:8080'),
                'username' => env('ONEC_GREEN_PARK_USERNAME', 'crm_greenpark_user'),
                'password' => env('ONEC_GREEN_PARK_PASSWORD', 'greenpark_password_456'),
                'timeout' => 30,
                'is_active' => true,
            ],
            [
                'project_code' => 'downtown_plaza',
                'project_name' => 'ЖК Даунтаун Плаза',
                'base_url' => env('ONEC_DOWNTOWN_URL', 'http://1c-downtown.local:8080'),
                'username' => env('ONEC_DOWNTOWN_USERNAME', 'crm_downtown_user'),
                'password' => env('ONEC_DOWNTOWN_PASSWORD', 'downtown_password_789'),
                'timeout' => 30,
                'is_active' => false, // Проект временно отключен
            ],
        ];

        foreach ($connections as $connectionData) {
            OneCConnection::updateOrCreate(
                ['project_code' => $connectionData['project_code']],
                $connectionData
            );
        }

        $this->command->info('1C connections seeded successfully');
    }
}
