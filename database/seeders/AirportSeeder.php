<?php

namespace Database\Seeders;

use App\Models\Airport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use League\Csv\Reader;

class AirportSeeder extends Seeder
{
    // OurAirports public dataset URL
    const AIRPORTS_CSV_URL = 'https://davidmegginson.github.io/ourairports-data/airports.csv';
    const LOCAL_CSV_PATH   = __DIR__ . '/../data/airports.csv';

    public function run(): void
    {
        $this->command->info('Fetching airport data import from OurAirports...');

        // Try local file first, then download
        if (file_exists(self::LOCAL_CSV_PATH)) {
            $this->command->info('Using local CSV: database/data/airports.csv');
            $this->importFromFile(self::LOCAL_CSV_PATH);
        } else {
            $this->command->info('Downloading from OurAirports...');
            $this->downloadAndImport();
        }
    }

    private function downloadAndImport(): void
    {
        $csv = file_get_contents(self::AIRPORTS_CSV_URL);
        $tmpFile = sys_get_temp_dir() . '/airports_import.csv';
        file_put_contents($tmpFile, $csv);
        $this->importFromFile($tmpFile);
        unlink($tmpFile);
    }

    private function importFromFile(string $path): void
    {
        $handle  = fopen($path, 'r');
        $headers = fgetcsv($handle); // read header row

        $batch   = [];
        $count   = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($headers, $row);

            // Skip heliports and seaplane bases for now
            if (in_array($data['type'], ['heliport', 'seaplane_base', 'balloonport'])) {
                $skipped++;
                continue;
            }

            // Skip records without coordinates
            if (empty($data['latitude_deg']) || empty($data['longitude_deg'])) {
                $skipped++;
                continue;
            }

            $batch[] = [
                'name'          => $data['name'] ?? '',
                'iata_code'     => !empty($data['iata_code']) ? strtoupper($data['iata_code']) : null,
                'icao_code'     => !empty($data['ident']) ? strtoupper($data['ident']) : null,
                'country'       => $data['iso_country'] ?? null,
                'city'          => $data['municipality'] ?? null,
                'continent'     => $data['continent'] ?? null,
                'type'          => $data['type'] ?? 'airport',
                'latitude'      => (float) $data['latitude_deg'],
                'longitude'     => (float) $data['longitude_deg'],
                'elevation_ft'  => !empty($data['elevation_ft']) ? (int) $data['elevation_ft'] : null,
                'wikipedia_link'=> $data['wikipedia_link'] ?? null,
                'home_link'     => $data['home_link'] ?? null,
                'created_at'    => now(),
                'updated_at'    => now(),
            ];

            $count++;

            // Insert in batches of 500 for performance
            if (count($batch) >= 500) {
                Airport::insert($batch);
                $batch = [];
                $this->command->info("  → Imported {$count} airports...");
            }
        }

        // Insert remaining
        if (!empty($batch)) {
            Airport::insert($batch);
        }

        fclose($handle);

        $this->command->info("✅ Import complete! {$count} airports imported. {$skipped} records skipped.");
    }
}