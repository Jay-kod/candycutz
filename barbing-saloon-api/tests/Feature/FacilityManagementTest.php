<?php

use App\Models\Facility;

it('retires the facilities API without deleting existing facility data', function () {
    $facility = Facility::create([
        'name' => 'Preserved Chair',
        'category' => 'amenity',
        'description' => 'Retained while the Gallery takes over the public feature.',
        'is_active' => true,
    ]);

    $this->getJson('/api/v1/facilities')
        ->assertNotFound();

    $this->getJson('/api/v1/admin/facilities')
        ->assertNotFound();

    expect(Facility::find($facility->id)?->name)->toBe('Preserved Chair');
});
