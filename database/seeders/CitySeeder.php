<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Shared\Models\City;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cities = [
            [
                'name' => 'Худжанд',
                'region' => 'Согдийская область',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Душанбе',
                'region' => 'Столица',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Бохтар',
                'region' => 'Хатлонская область',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Истаравшан',
                'region' => 'Согдийская область',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'Вахдат',
                'region' => 'Город республиканского подчинения',
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'name' => 'Турсунзаде',
                'region' => 'Город республиканского подчинения',
                'sort_order' => 6,
                'is_active' => true,
            ],
            [
                'name' => 'Куляб',
                'region' => 'Хатлонская область',
                'sort_order' => 7,
                'is_active' => true,
            ],
            [
                'name' => 'Истиклол',
                'region' => 'Согдийская область',
                'sort_order' => 8,
                'is_active' => true,
            ],
            [
                'name' => 'Пенджикент',
                'region' => 'Согдийская область',
                'sort_order' => 9,
                'is_active' => true,
            ],
            [
                'name' => 'Гиссар',
                'region' => 'Город республиканского подчинения',
                'sort_order' => 10,
                'is_active' => true,
            ],
            [
                'name' => 'Бустон',
                'region' => 'Согдийская область',
                'sort_order' => 11,
                'is_active' => true,
            ],
            [
                'name' => 'Нурек',
                'region' => 'Хатлонская область',
                'sort_order' => 12,
                'is_active' => true,
            ],
            [
                'name' => 'Гулистон',
                'region' => 'Согдийская область',
                'sort_order' => 13,
                'is_active' => true,
            ],
            [
                'name' => 'Сарбанд',
                'region' => 'Хатлонская область',
                'sort_order' => 14,
                'is_active' => true,
            ],
            [
                'name' => 'Рогун',
                'region' => 'Горно-Бадахшанская автономная область',
                'sort_order' => 15,
                'is_active' => true,
            ],
            [
                'name' => 'Хорог',
                'region' => 'Горно-Бадахшанская автономная область',
                'sort_order' => 16,
                'is_active' => true,
            ],
            [
                'name' => 'Канибадам',
                'region' => 'Согдийская область',
                'sort_order' => 17,
                'is_active' => true,
            ],
            [
                'name' => 'Исфара',
                'region' => 'Согдийская область',
                'sort_order' => 18,
                'is_active' => true,
            ],
        ];

        foreach ($cities as $cityData) {
            City::updateOrCreate(
                ['name' => $cityData['name']],
                $cityData
            );
        }
    }
}
