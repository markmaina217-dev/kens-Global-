<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Currency;
use App\Models\Language;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'KE' => 'Kenya', 'AE' => 'United Arab Emirates', 'SA' => 'Saudi Arabia', 'QA' => 'Qatar',
            'DE' => 'Germany', 'GB' => 'United Kingdom', 'CA' => 'Canada', 'US' => 'United States',
        ] as $code => $name) Country::updateOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);

        foreach ([
            'KES' => ['Kenyan Shilling', 'KSh'], 'AED' => ['UAE Dirham', 'د.إ'], 'SAR' => ['Saudi Riyal', '﷼'],
            'QAR' => ['Qatari Riyal', 'ر.ق'], 'EUR' => ['Euro', '€'], 'GBP' => ['Pound Sterling', '£'],
            'CAD' => ['Canadian Dollar', 'C$'], 'USD' => ['US Dollar', '$'],
        ] as $code => [$name, $symbol]) Currency::updateOrCreate(['code' => $code], ['name' => $name, 'symbol' => $symbol, 'is_active' => true]);

        foreach (['en' => 'English', 'sw' => 'Kiswahili', 'ar' => 'Arabic', 'de' => 'German'] as $code => $name) {
            Language::updateOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }
    }
}
