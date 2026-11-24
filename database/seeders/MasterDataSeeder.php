<?php

namespace Database\Seeders;

use App\Models\Classification;
use App\Models\Customer;
use App\Models\DisposalSite;
use App\Models\Operator;
use App\Models\WasteCode;
use Illuminate\Database\Seeder;

/**
 * Vorbelegung der Stammdaten aus docs/stammdaten/*.csv (Trennzeichen ;).
 *
 * Darf mehrfach laufen: Vorhandene Einträge werden NICHT überschrieben,
 * damit spätere Änderungen in der App (z. B. Adressen) erhalten bleiben.
 * Platzhalter wie "[ADRESSE VON MIKE]" werden als leeres Feld übernommen.
 */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedClassifications();
        $this->seedDisposalSites();
        $this->seedInternalCustomer();
        $this->seedWasteCodes();
    }

    private function seedClassifications(): void
    {
        foreach ($this->readCsv('einstufungen.csv') as $row) {
            Classification::firstOrCreate(
                ['name' => $row['bezeichnung']],
                ['rank' => (int) $row['rang'], 'is_active' => true],
            );
        }
    }

    private function seedDisposalSites(): void
    {
        foreach ($this->readCsv('entsorgungsstellen.csv') as $row) {
            $operator = Operator::firstOrCreate(['name' => $row['betreiber']]);
            $units = array_map('trim', explode(',', $row['mengeneinheiten']));

            DisposalSite::firstOrCreate(
                ['name' => $row['name']],
                [
                    'operator_id' => $operator->id,
                    'type' => $row['typ'],
                    'street' => null, // Adresse trägt Mike später nach
                    'max_classification_id' => Classification::where('name', $row['max_einstufung'])->value('id'),
                    'is_own' => ($row['eigen'] ?? '') === 'ja',
                    'requires_ve' => $row['ve_erforderlich'] === 'ja',
                    'requires_analysis' => $row['analytik_erforderlich'] === 'ja',
                    'unit_tonnes' => in_array('t', $units, true),
                    'unit_cubic_meters' => in_array('m³', $units, true),
                    'notes' => $this->placeholderToNull($row['bemerkung']),
                ],
            );
        }
    }

    /** Kunde für interne Vorgänge, z. B. Störstoffe aus der eigenen Brecheranlage (Kap. 4.1) */
    private function seedInternalCustomer(): void
    {
        Customer::firstOrCreate(
            ['is_internal' => true],
            ['name' => 'Kieswerk Rauscheröd (intern)'],
        );
    }

    /**
     * AVV-Schlüssel: nur aus docs/stammdaten/avv.csv (Spalten: schluessel;bezeichnung;gefaehrlich).
     * Die Datei wird erst befüllt, wenn Quelle und Schlüssel mit Mike geklärt sind.
     */
    private function seedWasteCodes(): void
    {
        foreach ($this->readCsv('avv.csv') as $row) {
            WasteCode::firstOrCreate(
                ['code' => trim($row['schluessel'])],
                ['description' => $row['bezeichnung'], 'is_hazardous' => $row['gefaehrlich'] === 'ja'],
            );
        }
    }

    /** CSV-Datei als Liste von Zeilen (Spaltenname => Wert); fehlt sie, leere Liste */
    private function readCsv(string $file): array
    {
        $path = base_path('docs/stammdaten/'.$file);
        if (! is_file($path)) {
            return [];
        }

        $lines = array_filter(
            preg_split('/\r\n|\n|\r/', file_get_contents($path)),
            fn ($line) => trim($line) !== '' && ! str_starts_with(trim($line), '#'),
        );
        $header = str_getcsv(array_shift($lines), ';', '"', '');

        $rows = [];
        foreach ($lines as $line) {
            $values = str_getcsv($line, ';', '"', '');
            $rows[] = array_combine($header, array_pad($values, count($header), ''));
        }

        return $rows;
    }

    private function placeholderToNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || str_starts_with($value, '[') ? null : $value;
    }
}
