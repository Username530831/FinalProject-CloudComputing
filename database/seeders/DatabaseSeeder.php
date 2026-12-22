<?php

namespace Database\Seeders;

use App\Models\ShortLink;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'umkm@pendekin.local'],
            [
                'name' => 'Pemilik UMKM',
                'password' => Hash::make('pendekin-demo-password'),
            ]
        );

        $umkm = ShortLink::updateOrCreate(
            ['code' => 'umkm01'],
            [
                'user_id' => $owner->id,
                'original_url' => 'https://example.com/katalog-umkm',
                'is_active' => true,
                'expires_at' => null,
            ]
        );

        ShortLink::updateOrCreate(
            ['code' => 'promo-off'],
            [
                'user_id' => $owner->id,
                'original_url' => 'https://example.com/promo-nonaktif',
                'is_active' => false,
                'expires_at' => null,
            ]
        );

        ShortLink::updateOrCreate(
            ['code' => 'promo-expired'],
            [
                'user_id' => $owner->id,
                'original_url' => 'https://example.com/promo-kedaluwarsa',
                'is_active' => true,
                'expires_at' => '2020-01-01 00:00:00',
            ]
        );

        if ($umkm->clicks()->count() === 0) {
            $umkm->clicks()->create(['clicked_at' => now()]);
        }
    }
}