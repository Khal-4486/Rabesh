<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use App\Models\VehicleMake;
use App\Models\VehicleModel;
use App\Models\VinEntry;
use Illuminate\Database\Seeder;

/**
 * Vehicle identity graph + the localized VIN decode matrix (SRS §2.8.3).
 *
 * The VIN matrix is a manually seeded prototype of "Smart Matching": each
 * 17-char sample VIN maps to one seeded {@see Vehicle}. Testers can paste any
 * VIN from {@see VIN_MATRIX} into `GET /api/v1/vin/{vin}` (UC-03 / FR-3) to
 * decode a vehicle and receive ranked compatible parts.
 *
 * VIN format note: 17 chars, uppercase, excluding I/O/Q (ISO 3779). These are
 * plausible sample VINs for demo/testing only — not tied to real registrations.
 */
class VehicleSeeder extends Seeder
{
    /**
     * make => [country, [model => [[year, engine, body_type], ...]]]
     *
     * @var array<string, array{0: string, 1: array<string, list<array{0: int, 1: string, 2: string}>>}>
     */
    private const CATALOG = [
        'Toyota' => ['Japan', [
            'Corolla' => [[2015, '1.6L', 'Sedan'], [2018, '1.8L', 'Sedan'], [2021, '2.0L', 'Sedan']],
            'Camry' => [[2016, '2.5L', 'Sedan'], [2020, '2.5L', 'Sedan']],
            'Hilux' => [[2017, '2.8L Diesel', 'Pickup'], [2020, '2.4L Diesel', 'Pickup']],
            'Land Cruiser' => [[2016, '4.6L', 'SUV'], [2019, '4.0L', 'SUV']],
        ]],
        'Hyundai' => ['South Korea', [
            'Elantra' => [[2016, '1.6L', 'Sedan'], [2019, '2.0L', 'Sedan']],
            'Sonata' => [[2015, '2.4L', 'Sedan'], [2018, '2.0L', 'Sedan']],
            'Tucson' => [[2017, '2.0L', 'SUV'], [2020, '1.6L Turbo', 'SUV']],
        ]],
        'Kia' => ['South Korea', [
            'Sportage' => [[2016, '2.0L', 'SUV'], [2019, '1.6L Turbo', 'SUV']],
            'Optima' => [[2015, '2.4L', 'Sedan'], [2018, '2.0L', 'Sedan']],
            'Rio' => [[2017, '1.4L', 'Hatchback']],
        ]],
        'Nissan' => ['Japan', [
            'Altima' => [[2016, '2.5L', 'Sedan'], [2019, '2.5L', 'Sedan']],
            'Patrol' => [[2017, '5.6L', 'SUV'], [2020, '4.0L', 'SUV']],
            'Sunny' => [[2018, '1.5L', 'Sedan']],
        ]],
        'Mercedes-Benz' => ['Germany', [
            'C-Class' => [[2016, '2.0L Turbo', 'Sedan'], [2019, '1.5L Turbo', 'Sedan']],
            'E-Class' => [[2017, '2.0L Turbo', 'Sedan']],
            'GLE' => [[2018, '3.0L', 'SUV']],
        ]],
        'BMW' => ['Germany', [
            '3 Series' => [[2016, '2.0L Turbo', 'Sedan'], [2019, '2.0L Turbo', 'Sedan']],
            '5 Series' => [[2017, '3.0L Turbo', 'Sedan']],
            'X5' => [[2018, '3.0L', 'SUV']],
        ]],
        'Mitsubishi' => ['Japan', [
            'Lancer' => [[2015, '1.6L', 'Sedan'], [2017, '2.0L', 'Sedan']],
            'Pajero' => [[2016, '3.0L', 'SUV'], [2019, '3.2L Diesel', 'SUV']],
        ]],
        'Honda' => ['Japan', [
            'Civic' => [[2016, '1.5L Turbo', 'Sedan'], [2019, '2.0L', 'Sedan']],
            'Accord' => [[2017, '2.4L', 'Sedan'], [2020, '1.5L Turbo', 'Sedan']],
            'CR-V' => [[2018, '1.5L Turbo', 'SUV']],
        ]],
    ];

    /**
     * 15 sample VINs → [make, model, year, engine] key used to resolve the
     * seeded Vehicle. Documented so testers can exercise VIN search.
     *
     * @var array<string, array{0: string, 1: string, 2: int, 3: string, 4: string}>
     */
    private const VIN_MATRIX = [
        'JTDBR32E160123456' => ['Toyota', 'Corolla', 2015, '1.6L', 'Toyota Corolla 2015 1.6L (Japan build)'],
        'JTNB11HK803654789' => ['Toyota', 'Camry', 2020, '2.5L', 'Toyota Camry 2020 2.5L'],
        'MR0FR22G901234567' => ['Toyota', 'Hilux', 2017, '2.8L Diesel', 'Toyota Hilux 2017 diesel pickup'],
        'JTMHY05J904455667' => ['Toyota', 'Land Cruiser', 2019, '4.0L', 'Toyota Land Cruiser 2019'],
        'KMHD84LF5JU778899' => ['Hyundai', 'Elantra', 2019, '2.0L', 'Hyundai Elantra 2019 2.0L'],
        'KMHE341GBHA334455' => ['Hyundai', 'Sonata', 2018, '2.0L', 'Hyundai Sonata 2018'],
        'KM8J3CA46LU667788' => ['Hyundai', 'Tucson', 2020, '1.6L Turbo', 'Hyundai Tucson 2020 turbo'],
        'KNDPM3AC5K7112233' => ['Kia', 'Sportage', 2019, '1.6L Turbo', 'Kia Sportage 2019 turbo'],
        'KNAGM4AD5F5556677' => ['Kia', 'Optima', 2015, '2.4L', 'Kia Optima 2015'],
        '1N4AL3AP8GC223344' => ['Nissan', 'Altima', 2016, '2.5L', 'Nissan Altima 2016'],
        'JN8AY2NF5L9445566' => ['Nissan', 'Patrol', 2020, '4.0L', 'Nissan Patrol 2020'],
        'WDDWF4KB5HR990011' => ['Mercedes-Benz', 'C-Class', 2019, '1.5L Turbo', 'Mercedes C-Class 2019'],
        'WBA8E3C50GK778811' => ['BMW', '3 Series', 2016, '2.0L Turbo', 'BMW 3 Series 2016'],
        'JMBSRCS3AHZ556644' => ['Mitsubishi', 'Pajero', 2016, '3.0L', 'Mitsubishi Pajero 2016'],
        '2HGFC2F53KH883322' => ['Honda', 'Civic', 2019, '2.0L', 'Honda Civic 2019'],
    ];

    public function run(): void
    {
        $makeCount = 0;
        $modelCount = 0;
        $vehicleCount = 0;

        // Index built as we insert so the VIN matrix can resolve vehicle ids.
        /** @var array<string, Vehicle> $index  key: "make|model|year|engine" */
        $index = [];

        foreach (self::CATALOG as $makeName => [$country, $models]) {
            $make = VehicleMake::updateOrCreate(
                ['name' => $makeName],
                ['country' => $country],
            );
            $makeCount++;

            foreach ($models as $modelName => $variants) {
                $model = VehicleModel::updateOrCreate(
                    ['make_id' => $make->id, 'name' => $modelName],
                );
                $modelCount++;

                foreach ($variants as [$year, $engine, $bodyType]) {
                    $vehicle = Vehicle::updateOrCreate(
                        [
                            'make_id' => $make->id,
                            'model_id' => $model->id,
                            'year' => $year,
                            'engine' => $engine,
                        ],
                        ['body_type' => $bodyType],
                    );
                    $vehicleCount++;

                    $index[$this->key($makeName, $modelName, $year, $engine)] = $vehicle;
                }
            }
        }

        $vinCount = 0;
        foreach (self::VIN_MATRIX as $vin => [$makeName, $modelName, $year, $engine, $notes]) {
            $vehicle = $index[$this->key($makeName, $modelName, $year, $engine)] ?? null;

            if ($vehicle === null) {
                // Defensive: keep the matrix and catalog in lock-step.
                continue;
            }

            VinEntry::updateOrCreate(
                ['vin' => $vin],
                ['vehicle_id' => $vehicle->id, 'notes' => $notes],
            );
            $vinCount++;
        }

        $this->command?->info(sprintf(
            '  Vehicles seeded: %d makes, %d models, %d vehicles, %d VIN-matrix entries.',
            $makeCount,
            $modelCount,
            $vehicleCount,
            $vinCount,
        ));
    }

    private function key(string $make, string $model, int $year, string $engine): string
    {
        return "$make|$model|$year|$engine";
    }
}
