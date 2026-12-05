<?php

namespace Database\Seeders;

use App\Domain\Shared\Services\CatalogueCache;
use App\Models\Facility;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['name' => 'Professional Clippers', 'category' => 'tool', 'description' => 'Precision clippers used for fades and haircuts.', 'sort_order' => 1],
            ['name' => 'Barber Chair', 'category' => 'furniture', 'description' => 'Comfortable salon seating for grooming sessions.', 'sort_order' => 1],
            ['name' => 'Waiting Area', 'category' => 'amenity', 'description' => 'Customer seating and waiting facilities.', 'sort_order' => 1],
            ['name' => 'Tool Sterilizer', 'category' => 'hygiene', 'description' => 'Equipment used to sanitize professional grooming tools.', 'sort_order' => 1],
        ];

        foreach ($items as $item) {
            Facility::updateOrCreate(
                ['name' => $item['name']],
                [...$item, 'is_active' => true]
            );
        }

        CatalogueCache::bust('facilities');
    }
}
