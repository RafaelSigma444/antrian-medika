<?php

namespace Database\Seeders;

use App\Models\Queue;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@medika.com'],
            [
                'name' => 'Admin Loket 1',
                'password' => Hash::make('password'),
            ]
        );

        Queue::firstOrCreate(
            ['queue_number' => 'A001'],
            [
                'patient_name' => 'Budi Santoso',
                'status' => 'serving',
                'served_by' => $admin->id,
                'called_at' => now(),
            ]
        );

        $patients = ['Siti Aminah', 'Andi Pratama', 'Dewi Lestari', 'Rizky Hidayat'];
        foreach ($patients as $index => $name) {
            $number = 'A' . str_pad($index + 2, 3, '0', STR_PAD_LEFT);

            Queue::firstOrCreate(
                ['queue_number' => $number],
                [
                    'patient_name' => $name,
                    'status' => 'waiting',
                ]
            );
        }
    }
}