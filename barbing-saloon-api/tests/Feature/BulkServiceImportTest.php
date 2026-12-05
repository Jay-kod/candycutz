<?php

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;

function bulkServicePayload(int $categoryId, string $name = 'Classic Haircut'): array
{
    return [
        'name' => $name,
        'category_id' => $categoryId,
        'description' => 'A classic haircut and finish.',
        'price' => 2500,
        'duration_minutes' => 30,
        'is_active' => true,
    ];
}

it('allows admins to import services as approved services in one request', function () {
    $admin = User::factory()->admin()->create();
    $category = ServiceCategory::factory()->create();

    $response = $this->actingAs($admin)->postJson('/api/v1/services/bulk', [
        'services' => [
            bulkServicePayload($category->id, 'Classic Haircut'),
            bulkServicePayload($category->id, 'Beard Trim'),
        ],
    ]);

    $response->assertCreated()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.approval_status', 'approved');

    expect(Service::query()->count())->toBe(2)
        ->and(Service::query()->where('approved_by', $admin->id)->count())->toBe(2)
        ->and(Service::query()->pluck('display_order')->unique())->toHaveCount(2);
});

it('rejects duplicate names in the bulk import without creating any services', function () {
    $admin = User::factory()->admin()->create();
    $category = ServiceCategory::factory()->create();

    $this->actingAs($admin)
        ->postJson('/api/v1/services/bulk', [
            'services' => [
                bulkServicePayload($category->id, 'Classic Haircut'),
                bulkServicePayload($category->id, ' classic haircut '),
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['services.0.name', 'services.1.name']);

    expect(Service::query()->count())->toBe(0);
});

it('rejects names already present in the service catalogue', function () {
    $admin = User::factory()->admin()->create();
    $category = ServiceCategory::factory()->create();
    Service::factory()->create([
        'category_id' => $category->id,
        'name' => 'Classic Haircut',
    ]);

    $this->actingAs($admin)
        ->postJson('/api/v1/services/bulk', [
            'services' => [bulkServicePayload($category->id, 'classic haircut')],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['services.0.name']);

    expect(Service::query()->count())->toBe(1);
});

it('rejects invalid bulk rows and denies non-admin imports', function () {
    $admin = User::factory()->admin()->create();
    $barber = User::factory()->barber()->create();
    $category = ServiceCategory::factory()->create();

    $this->actingAs($admin)
        ->postJson('/api/v1/services/bulk', [
            'services' => [
                bulkServicePayload($category->id),
                array_merge(bulkServicePayload($category->id, 'Invalid Duration'), ['duration_minutes' => 999]),
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['services.1.duration_minutes']);

    $this->actingAs($barber)
        ->postJson('/api/v1/services/bulk', ['services' => [bulkServicePayload($category->id)]])
        ->assertForbidden();

    expect(Service::query()->count())->toBe(0);
});
