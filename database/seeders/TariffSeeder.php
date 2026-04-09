<?php

namespace Database\Seeders;

use App\Models\Tariff\Tariff;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TariffSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::table('tariffs')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $tariffs = [
            [
                'name' => 'Первый',
                'price' => 0,
                'max_employees' => 10,
                'max_departments' => 7,
                'max_invites' => 2,
                'editable' => 1,
                'description' => '',
                'modules' => null,
            ],[
                'name' => 'Старт',
                'price' => 1990,
                'max_employees' => 50,
                'max_departments' => 50,
                'max_invites' => 50,
                'editable' => 0,
                'description' => '',
                'modules' => null,
            ],[
                'name' => 'Старт+',
                'price' => 2590,
                'max_employees' => 50,
                'max_departments' => 50,
                'max_invites' => 50,
                'editable' => 1,
                'description' => '',
                'modules' => null,
            ],[
                'name' => 'Бизнес',
                'price' => 3990,
                'max_employees' => 100,
                'max_departments' => 100,
                'max_invites' => 100,
                'editable' => 0,
                'description' => '',
                'modules' => null,
            ],[
                'name' => 'Бизнес+',
                'price' => 4590,
                'max_employees' => 100,
                'max_departments' => 100,
                'max_invites' => 100,
                'editable' => 1,
                'description' => '',
                'modules' => null,
            ],[
                'name' => 'Премиум',
                'price' => 7990,
                'max_employees' => 200,
                'max_departments' => 200,
                'max_invites' => 200,
                'editable' => 0,
                'description' => '',
                'modules' => null,
            ],[
                'name' => 'Премиум+',
                'price' => 8590,
                'max_employees' => 200,
                'max_departments' => 200,
                'max_invites' => 200,
                'editable' => 1,
                'description' => '',
                'modules' => null,
            ],[
                'name' => 'Корпоративный',
                'price' => 12990,
                'max_employees' => 500,
                'max_departments' => 500,
                'max_invites' => 500,
                'editable' => 1,
                'description' => '',
                'modules' => null,
            ],[
                'name' => 'Enterprise',
                'price' => 0,
                'max_employees' => 1000,
                'max_departments' => 1000,
                'max_invites' => 1000,
                'editable' => 1,
                'description' => '',
                'modules' => null,
            ],
        ];
        foreach ($tariffs as $tariff) {
            Tariff::create($tariff);
        }
    }
}
