<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company().' EO';

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'logo_path' => null,
            'google_sheets_credentials' => null,
        ];
    }

    public function withGoogleSheetsCredentials(): static
    {
        return $this->state(fn (array $attributes) => [
            'google_sheets_credentials' => json_encode([
                'type' => 'service_account',
                'client_email' => 'sync@example.iam.gserviceaccount.com',
                'private_key' => '-----BEGIN PRIVATE KEY-----\nFAKE\n-----END PRIVATE KEY-----',
            ]),
        ]);
    }
}
