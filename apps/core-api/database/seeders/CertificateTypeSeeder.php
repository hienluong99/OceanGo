<?php

namespace Database\Seeders;

use App\Domains\MasterData\Models\CertificateType;
use Illuminate\Database\Seeder;

class CertificateTypeSeeder extends Seeder
{
    public function run(): void
    {
        $certs = [
            // Travel Documents
            ['code' => 'PASSPORT', 'name' => 'National Passport', 'category' => 'travel', 'stcw_regulation' => null, 'is_mandatory_all' => true, 'default_validity_months' => 120, 'alert_days_before' => 180],
            ['code' => 'SEAMAN_BOOK', 'name' => 'Seafarer Identity Document (Seaman Book)', 'category' => 'travel', 'stcw_regulation' => 'ILO C185', 'is_mandatory_all' => true, 'default_validity_months' => 60, 'alert_days_before' => 120],

            // Medical
            ['code' => 'MEDICAL_MLC', 'name' => 'Seafarer Medical Fitness Certificate (MLC 2006)', 'category' => 'medical', 'stcw_regulation' => 'I/9', 'is_mandatory_all' => true, 'default_validity_months' => 24, 'alert_days_before' => 60],
            ['code' => 'YELLOW_FEVER', 'name' => 'Yellow Fever Vaccination Certificate', 'category' => 'medical', 'stcw_regulation' => null, 'is_mandatory_all' => false, 'default_validity_months' => null, 'alert_days_before' => 30],

            // Certificates of Competency (CoC)
            ['code' => 'COC_MASTER', 'name' => 'Master Unlimited CoC', 'category' => 'coc', 'stcw_regulation' => 'II/2', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],
            ['code' => 'COC_CM', 'name' => 'Chief Mate Unlimited CoC', 'category' => 'coc', 'stcw_regulation' => 'II/2', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],
            ['code' => 'COC_OOW', 'name' => 'Officer in Charge of a Navigational Watch (OOW)', 'category' => 'coc', 'stcw_regulation' => 'II/1', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],
            ['code' => 'COC_CE', 'name' => 'Chief Engineer (>3000 kW) CoC', 'category' => 'coc', 'stcw_regulation' => 'III/2', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],
            ['code' => 'COC_2E', 'name' => 'Second Engineer (>3000 kW) CoC', 'category' => 'coc', 'stcw_regulation' => 'III/2', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],
            ['code' => 'COC_EOOW', 'name' => 'Officer in Charge of an Engineering Watch (EOOW)', 'category' => 'coc', 'stcw_regulation' => 'III/1', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],
            ['code' => 'GMDSS_GOC', 'name' => 'GMDSS General Operator Certificate', 'category' => 'coc', 'stcw_regulation' => 'IV/2', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],

            // Certificates of Proficiency (CoP) - Mandatory STCW
            ['code' => 'COP_BST', 'name' => 'Basic Safety Training (PST, FPFF, EFA, PSSR)', 'category' => 'cop', 'stcw_regulation' => 'VI/1', 'is_mandatory_all' => true, 'default_validity_months' => 60, 'alert_days_before' => 90],
            ['code' => 'COP_PSCRB', 'name' => 'Proficiency in Survival Craft & Rescue Boats', 'category' => 'cop', 'stcw_regulation' => 'VI/2', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],
            ['code' => 'COP_AFF', 'name' => 'Advanced Fire Fighting', 'category' => 'cop', 'stcw_regulation' => 'VI/3', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],
            ['code' => 'COP_MFA', 'name' => 'Medical First Aid / Medical Care', 'category' => 'cop', 'stcw_regulation' => 'VI/4', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],
            ['code' => 'COP_SSO', 'name' => 'Ship Security Officer / Designated Security Duties', 'category' => 'safety', 'stcw_regulation' => 'VI/5-6', 'is_mandatory_all' => true, 'default_validity_months' => null, 'alert_days_before' => 30],

            // Tanker & Flag Endorsements
            ['code' => 'COP_ADV_OIL', 'name' => 'Advanced Training for Oil Tanker Cargo Operations', 'category' => 'cop', 'stcw_regulation' => 'V/1-1', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],
            ['code' => 'COP_ADV_CHEM', 'name' => 'Advanced Training for Chemical Tanker Cargo Operations', 'category' => 'cop', 'stcw_regulation' => 'V/1-1', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],
            ['code' => 'COP_ADV_GAS', 'name' => 'Advanced Training for Liquefied Gas Tanker Cargo Operations', 'category' => 'cop', 'stcw_regulation' => 'V/1-2', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],
            ['code' => 'FLAG_ENDORSEMENT', 'name' => 'Flag State Recognition Endorsement (CRA/COE)', 'category' => 'flag_endorsement', 'stcw_regulation' => 'I/10', 'is_mandatory_all' => false, 'default_validity_months' => 60, 'alert_days_before' => 90],
        ];

        foreach ($certs as $cert) {
            CertificateType::updateOrCreate(['code' => $cert['code']], $cert);
        }
    }
}
