<?php

namespace Database\Seeders;

use App\Enums\CardStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (CardStatus::seedValues() as $status) {
            DB::table('status')->updateOrInsert(
                ['tipo' => $status],
                ['updated_at' => now(), 'created_at' => now()]
            );
        }
    }
}
