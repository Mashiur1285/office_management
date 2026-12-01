<?php

namespace Database\Seeders;

use App\Models\Airline;
use App\Models\AirlineTicket;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class AirlineSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Biman Bangladesh Airlines',
            'US-Bangla Airlines',
            'Air Astra',
            'NOVOAIR',
            'Emirates',
            'Qatar Airways',
            'Etihad Airways',
            'flydubai',
            'Air Arabia',
            'Saudia',
            'Oman Air',
            'Kuwait Airways',
            'Gulf Air',
            'Turkish Airlines',
            'Singapore Airlines',
            'Malaysia Airlines',
            'Thai Airways',
            'IndiGo',
            'SriLankan Airlines',
            'British Airways',
            'Lufthansa',
            'KLM',
            'Air India',
            'Vistara',
            'Cathay Pacific',
            'China Southern Airlines',
            'Thai AirAsia',
            'AirAsia',
        ];

        // Keep names already used by existing tickets available after the
        // master table is introduced.
        if (Schema::hasTable('airline_tickets')) {
            $names = array_merge(
                $names,
                AirlineTicket::query()
                    ->whereNotNull('airline_name')
                    ->where('airline_name', '!=', '')
                    ->distinct()
                    ->pluck('airline_name')
                    ->all()
            );
        }

        foreach (array_unique(array_map('trim', $names)) as $name) {
            if ($name !== '') Airline::firstOrCreate(['name' => $name]);
        }
    }
}
