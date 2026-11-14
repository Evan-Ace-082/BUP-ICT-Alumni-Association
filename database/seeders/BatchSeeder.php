<?php

namespace Database\Seeders;

use App\Models\Batch;
use Illuminate\Database\Seeder;

class BatchSeeder extends Seeder
{
    /**
     * Seeds Batch 01 through Batch 08 as real, structural batch records
     * (the association's currently-covered batches). This is NOT alumni
     * data — no individual alumni are created here. Session/graduation
     * year values are left null since the real academic session data
     * was not provided; an admin can fill these in later, and this
     * seeder can simply be edited or extended (not the codebase) when
     * Batch 09+ needs to be added ahead of the future admin UI.
     */
    public function run(): void
    {
        $officialBatches = [
            1 => ['admission' => 2015, 'graduation' => 2018, 'reason' => null],
            2 => ['admission' => 2016, 'graduation' => 2019, 'reason' => null],
            3 => ['admission' => 2017, 'graduation' => 2020, 'reason' => null],
            4 => ['admission' => 2018, 'graduation' => 2021, 'reason' => null],
            5 => ['admission' => 2019, 'graduation' => 2022, 'reason' => null],
            6 => ['admission' => 2020, 'graduation' => 2023, 'reason' => null],
            7 => ['admission' => 2021, 'graduation' => 2024, 'reason' => null],
            8 => ['admission' => 2022, 'graduation' => 2025, 'reason' => null],
        ];

        foreach ($officialBatches as $number => $data) {
            $code = str_pad((string) $number, 2, '0', STR_PAD_LEFT);

            Batch::updateOrCreate(
                ['batch_code' => "B{$code}"],
                [
                    'batch_name' => "Batch {$code}",
                    'session' => $data['admission'] . '-' . ($data['admission'] + 1),
                    'admission_year' => $data['admission'],
                    'graduation_year' => $data['graduation'],
                    'duration_exception_reason' => $data['reason'],
                    'description' => null,
                    'status' => 'active',
                ]
            );
        }

        // Real official batch identifiers from Master Excel (BICE-2015 through BICE-2019)
        $biceBatches = [
            'BICE-2015' => ['admission' => 2015, 'graduation' => 2018],
            'BICE-2016' => ['admission' => 2016, 'graduation' => 2019],
            'BICE-2017' => ['admission' => 2017, 'graduation' => 2020],
            'BICE-2018' => ['admission' => 2018, 'graduation' => 2021],
            'BICE-2019' => ['admission' => 2019, 'graduation' => 2022],
        ];

        foreach ($biceBatches as $code => $data) {
            Batch::updateOrCreate(
                ['batch_code' => $code],
                [
                    'batch_name' => str_replace('-', ' ', $code),
                    'session' => $data['admission'] . '-' . ($data['admission'] + 1),
                    'admission_year' => $data['admission'],
                    'graduation_year' => $data['graduation'],
                    'duration_exception_reason' => null,
                    'description' => null,
                    'status' => 'active',
                ]
            );
        }
    }
}
