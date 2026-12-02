<?php

namespace Database\Seeders;

use App\Domains\MasterData\Models\Port;
use Illuminate\Database\Seeder;

class PortSeeder extends Seeder
{
    public function run(): void
    {
        $ports = [
            // Vietnam Major Ports
            ['unlocode' => 'VNSGN', 'country_iso2' => 'VN', 'name' => 'Ho Chi Minh City', 'timezone' => 'Asia/Ho_Chi_Minh', 'latitude' => 10.762622, 'longitude' => 106.706944, 'is_eca_zone' => false],
            ['unlocode' => 'VNHPH', 'country_iso2' => 'VN', 'name' => 'Hai Phong', 'timezone' => 'Asia/Ho_Chi_Minh', 'latitude' => 20.864810, 'longitude' => 106.683450, 'is_eca_zone' => false],
            ['unlocode' => 'VNVUT', 'country_iso2' => 'VN', 'name' => 'Vung Tau / Cai Mep', 'timezone' => 'Asia/Ho_Chi_Minh', 'latitude' => 10.411400, 'longitude' => 107.136200, 'is_eca_zone' => false],
            ['unlocode' => 'VNDAD', 'country_iso2' => 'VN', 'name' => 'Da Nang', 'timezone' => 'Asia/Ho_Chi_Minh', 'latitude' => 16.098000, 'longitude' => 108.221000, 'is_eca_zone' => false],
            ['unlocode' => 'VNQNH', 'country_iso2' => 'VN', 'name' => 'Quy Nhon', 'timezone' => 'Asia/Ho_Chi_Minh', 'latitude' => 13.776500, 'longitude' => 109.247000, 'is_eca_zone' => false],
            // Asia-Pacific Hubs
            ['unlocode' => 'SGSIN', 'country_iso2' => 'SG', 'name' => 'Singapore', 'timezone' => 'Asia/Singapore', 'latitude' => 1.264400, 'longitude' => 103.822000, 'is_eca_zone' => false],
            ['unlocode' => 'MYPKG', 'country_iso2' => 'MY', 'name' => 'Port Klang', 'timezone' => 'Asia/Kuala_Lumpur', 'latitude' => 3.000000, 'longitude' => 101.400000, 'is_eca_zone' => false],
            ['unlocode' => 'THLCH', 'country_iso2' => 'TH', 'name' => 'Laem Chabang', 'timezone' => 'Asia/Bangkok', 'latitude' => 13.083300, 'longitude' => 100.883300, 'is_eca_zone' => false],
            ['unlocode' => 'CNSHA', 'country_iso2' => 'CN', 'name' => 'Shanghai', 'timezone' => 'Asia/Shanghai', 'latitude' => 31.230400, 'longitude' => 121.473700, 'is_eca_zone' => true],
            ['unlocode' => 'CNNGB', 'country_iso2' => 'CN', 'name' => 'Ningbo-Zhoushan', 'timezone' => 'Asia/Shanghai', 'latitude' => 29.868300, 'longitude' => 121.544000, 'is_eca_zone' => true],
            ['unlocode' => 'HKHKG', 'country_iso2' => 'HK', 'name' => 'Hong Kong', 'timezone' => 'Asia/Hong_Kong', 'latitude' => 22.319300, 'longitude' => 114.169400, 'is_eca_zone' => true],
            ['unlocode' => 'KRPUS', 'country_iso2' => 'KR', 'name' => 'Busan', 'timezone' => 'Asia/Seoul', 'latitude' => 35.102800, 'longitude' => 129.040300, 'is_eca_zone' => true],
            ['unlocode' => 'JPYOK', 'country_iso2' => 'JP', 'name' => 'Yokohama', 'timezone' => 'Asia/Tokyo', 'latitude' => 35.443700, 'longitude' => 139.638000, 'is_eca_zone' => false],
            ['unlocode' => 'PHMNL', 'country_iso2' => 'PH', 'name' => 'Manila', 'timezone' => 'Asia/Manila', 'latitude' => 14.599500, 'longitude' => 120.984200, 'is_eca_zone' => false],
            // Middle East, Suez & Panama
            ['unlocode' => 'AEJEA', 'country_iso2' => 'AE', 'name' => 'Jebel Ali', 'timezone' => 'Asia/Dubai', 'latitude' => 25.011300, 'longitude' => 55.061200, 'is_eca_zone' => false],
            ['unlocode' => 'EGPSD', 'country_iso2' => 'EG', 'name' => 'Port Said (Suez North)', 'timezone' => 'Africa/Cairo', 'latitude' => 31.265300, 'longitude' => 32.301900, 'is_eca_zone' => false],
            ['unlocode' => 'PABLB', 'country_iso2' => 'PA', 'name' => 'Balboa (Panama Canal)', 'timezone' => 'America/Panama', 'latitude' => 8.950000, 'longitude' => -79.566700, 'is_eca_zone' => false],
            // Europe & North America (ECA Zones)
            ['unlocode' => 'NLRTM', 'country_iso2' => 'NL', 'name' => 'Rotterdam', 'timezone' => 'Europe/Amsterdam', 'latitude' => 51.924400, 'longitude' => 4.477700, 'is_eca_zone' => true],
            ['unlocode' => 'DEHAM', 'country_iso2' => 'DE', 'name' => 'Hamburg', 'timezone' => 'Europe/Berlin', 'latitude' => 53.548800, 'longitude' => 9.987200, 'is_eca_zone' => true],
            ['unlocode' => 'GBFXT', 'country_iso2' => 'GB', 'name' => 'Felixstowe', 'timezone' => 'Europe/London', 'latitude' => 51.954200, 'longitude' => 1.351100, 'is_eca_zone' => true],
            ['unlocode' => 'USLAX', 'country_iso2' => 'US', 'name' => 'Los Angeles', 'timezone' => 'America/Los_Angeles', 'latitude' => 33.740500, 'longitude' => -118.272000, 'is_eca_zone' => true],
            ['unlocode' => 'USNYC', 'country_iso2' => 'US', 'name' => 'New York / New Jersey', 'timezone' => 'America/New_York', 'latitude' => 40.668100, 'longitude' => -74.045100, 'is_eca_zone' => true],
            ['unlocode' => 'AUSYD', 'country_iso2' => 'AU', 'name' => 'Sydney', 'timezone' => 'Australia/Sydney', 'latitude' => -33.868800, 'longitude' => 151.209300, 'is_eca_zone' => false],
        ];

        foreach ($ports as $port) {
            Port::updateOrCreate(['unlocode' => $port['unlocode']], $port);
        }
    }
}
