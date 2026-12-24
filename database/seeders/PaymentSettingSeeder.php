<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PaymentSetting; // Pastikan model sudah di-import

class PaymentSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        PaymentSetting::insert([
            [
                'gateway_code' => 'qris', 
                'name' => 'QRIS All Payment', 
                'account_number' => 'QRIS-MERCHANT-01', 
                'account_holder' => 'GiftSaaS Official', 
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'gateway_code' => 'bca', 
                'name' => 'Bank BCA', 
                'account_number' => '1234567890', 
                'account_holder' => 'PT GiftSaaS Indonesia', 
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'gateway_code' => 'mandiri', 
                'name' => 'Bank Mandiri', 
                'account_number' => '0987654321', 
                'account_holder' => 'PT GiftSaaS Indonesia', 
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'gateway_code' => 'dana', 
                'name' => 'DANA / GoPay', 
                'account_number' => '081234567890', 
                'account_holder' => 'GiftSaaS Official', 
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}