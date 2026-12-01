<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\ImportBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportBatch>
 */
class ImportBatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'file_name' => 'daftar-tamu-'.fake()->numerify('###').'.xlsx',
            'total_rows' => 10,
            'success_rows' => 10,
            'failed_rows' => 0,
            'errors' => [],
        ];
    }
}
