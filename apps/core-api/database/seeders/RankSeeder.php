<?php

namespace Database\Seeders;

use App\Domains\MasterData\Models\Rank;
use Illuminate\Database\Seeder;

class RankSeeder extends Seeder
{
    public function run(): void
    {
        $ranks = [
            // Deck Department
            ['code' => 'MST', 'name' => 'Master', 'department' => 'deck', 'level' => 'management', 'is_officer' => true, 'sort_order' => 10],
            ['code' => 'CO', 'name' => 'Chief Officer', 'department' => 'deck', 'level' => 'management', 'is_officer' => true, 'sort_order' => 20],
            ['code' => '2O', 'name' => 'Second Officer', 'department' => 'deck', 'level' => 'operational', 'is_officer' => true, 'sort_order' => 30],
            ['code' => '3O', 'name' => 'Third Officer', 'department' => 'deck', 'level' => 'operational', 'is_officer' => true, 'sort_order' => 40],
            ['code' => 'DC', 'name' => 'Deck Cadet', 'department' => 'deck', 'level' => 'support', 'is_officer' => false, 'sort_order' => 50],
            ['code' => 'BSN', 'name' => 'Bosun', 'department' => 'deck', 'level' => 'support', 'is_officer' => false, 'sort_order' => 60],
            ['code' => 'AB', 'name' => 'Able Seaman', 'department' => 'deck', 'level' => 'support', 'is_officer' => false, 'sort_order' => 70],
            ['code' => 'OS', 'name' => 'Ordinary Seaman', 'department' => 'deck', 'level' => 'support', 'is_officer' => false, 'sort_order' => 80],

            // Engine Department
            ['code' => 'CE', 'name' => 'Chief Engineer', 'department' => 'engine', 'level' => 'management', 'is_officer' => true, 'sort_order' => 110],
            ['code' => '2E', 'name' => 'Second Engineer', 'department' => 'engine', 'level' => 'management', 'is_officer' => true, 'sort_order' => 120],
            ['code' => '3E', 'name' => 'Third Engineer', 'department' => 'engine', 'level' => 'operational', 'is_officer' => true, 'sort_order' => 130],
            ['code' => '4E', 'name' => 'Fourth Engineer', 'department' => 'engine', 'level' => 'operational', 'is_officer' => true, 'sort_order' => 140],
            ['code' => 'ETO', 'name' => 'Electro-Technical Officer', 'department' => 'engine', 'level' => 'operational', 'is_officer' => true, 'sort_order' => 150],
            ['code' => 'EC', 'name' => 'Engine Cadet', 'department' => 'engine', 'level' => 'support', 'is_officer' => false, 'sort_order' => 160],
            ['code' => 'OLR', 'name' => 'Oiler / Motorman', 'department' => 'engine', 'level' => 'support', 'is_officer' => false, 'sort_order' => 170],
            ['code' => 'WPR', 'name' => 'Wiper', 'department' => 'engine', 'level' => 'support', 'is_officer' => false, 'sort_order' => 180],

            // Catering Department
            ['code' => 'CCK', 'name' => 'Chief Cook', 'department' => 'catering', 'level' => 'support', 'is_officer' => false, 'sort_order' => 210],
            ['code' => 'MSM', 'name' => 'Messman', 'department' => 'catering', 'level' => 'support', 'is_officer' => false, 'sort_order' => 220],
        ];

        foreach ($ranks as $rank) {
            Rank::updateOrCreate(['code' => $rank['code']], $rank);
        }
    }
}
