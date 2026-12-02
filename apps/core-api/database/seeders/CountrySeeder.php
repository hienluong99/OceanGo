<?php

namespace Database\Seeders;

use App\Domains\MasterData\Models\Country;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['iso2' => 'VN', 'iso3' => 'VNM', 'name' => 'Vietnam', 'dial_code' => '+84', 'is_flag_state' => true, 'paris_mou_status' => 'grey'],
            ['iso2' => 'PA', 'iso3' => 'PAN', 'name' => 'Panama', 'dial_code' => '+507', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'LR', 'iso3' => 'LBR', 'name' => 'Liberia', 'dial_code' => '+231', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'MH', 'iso3' => 'MHL', 'name' => 'Marshall Islands', 'dial_code' => '+692', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'SG', 'iso3' => 'SGP', 'name' => 'Singapore', 'dial_code' => '+65', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'BS', 'iso3' => 'BHS', 'name' => 'Bahamas', 'dial_code' => '+1242', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'MT', 'iso3' => 'MLT', 'name' => 'Malta', 'dial_code' => '+356', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'HK', 'iso3' => 'HKG', 'name' => 'Hong Kong', 'dial_code' => '+852', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'CY', 'iso3' => 'CYP', 'name' => 'Cyprus', 'dial_code' => '+357', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'PH', 'iso3' => 'PHL', 'name' => 'Philippines', 'dial_code' => '+63', 'is_flag_state' => false, 'paris_mou_status' => null],
            ['iso2' => 'IN', 'iso3' => 'IND', 'name' => 'India', 'dial_code' => '+91', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'ID', 'iso3' => 'IDN', 'name' => 'Indonesia', 'dial_code' => '+62', 'is_flag_state' => true, 'paris_mou_status' => 'grey'],
            ['iso2' => 'CN', 'iso3' => 'CHN', 'name' => 'China', 'dial_code' => '+86', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'JP', 'iso3' => 'JPN', 'name' => 'Japan', 'dial_code' => '+81', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'KR', 'iso3' => 'KOR', 'name' => 'South Korea', 'dial_code' => '+82', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'MY', 'iso3' => 'MYS', 'name' => 'Malaysia', 'dial_code' => '+60', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'TH', 'iso3' => 'THA', 'name' => 'Thailand', 'dial_code' => '+66', 'is_flag_state' => true, 'paris_mou_status' => 'grey'],
            ['iso2' => 'NL', 'iso3' => 'NLD', 'name' => 'Netherlands', 'dial_code' => '+31', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'DE', 'iso3' => 'DEU', 'name' => 'Germany', 'dial_code' => '+49', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'GB', 'iso3' => 'GBR', 'name' => 'United Kingdom', 'dial_code' => '+44', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'US', 'iso3' => 'USA', 'name' => 'United States', 'dial_code' => '+1', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'AE', 'iso3' => 'ARE', 'name' => 'United Arab Emirates', 'dial_code' => '+971', 'is_flag_state' => false, 'paris_mou_status' => null],
            ['iso2' => 'EG', 'iso3' => 'EGY', 'name' => 'Egypt', 'dial_code' => '+20', 'is_flag_state' => false, 'paris_mou_status' => null],
            ['iso2' => 'GR', 'iso3' => 'GRC', 'name' => 'Greece', 'dial_code' => '+30', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'NO', 'iso3' => 'NOR', 'name' => 'Norway', 'dial_code' => '+47', 'is_flag_state' => true, 'paris_mou_status' => 'white'],
            ['iso2' => 'AU', 'iso3' => 'AUS', 'name' => 'Australia', 'dial_code' => '+61', 'is_flag_state' => false, 'paris_mou_status' => null],
        ];

        foreach ($countries as $country) {
            Country::updateOrCreate(['iso2' => $country['iso2']], $country);
        }
    }
}
