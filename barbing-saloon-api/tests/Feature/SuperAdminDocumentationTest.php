<?php

declare(strict_types=1);

use App\Models\User;

it('restricts system documentation endpoints strictly to super_admin', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    $barber = User::factory()->create(['role' => 'barber']);
    $admin = User::factory()->create(['role' => 'admin']);
    $superAdmin = User::factory()->create(['role' => 'super_admin']);

    $this->getJson('/api/v1/superadmin/docs')->assertUnauthorized();
    $this->getJson('/api/v1/superadmin/docs/readme')->assertUnauthorized();
    $this->getJson('/api/v1/superadmin/docs/openapi')->assertUnauthorized();

    $this->actingAs($customer)->getJson('/api/v1/superadmin/docs')->assertForbidden();
    $this->actingAs($barber)->getJson('/api/v1/superadmin/docs')->assertForbidden();
    $this->actingAs($admin)->getJson('/api/v1/superadmin/docs')->assertForbidden();
    $this->actingAs($admin)->getJson('/api/v1/superadmin/docs/security')->assertForbidden();

    $response = $this->actingAs($superAdmin)->getJson('/api/v1/superadmin/docs');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.catalog_total', 14);

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    expect($response->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow');
});

it('serves searchable markdown, sanitized html, and openapi exclusively to super_admin', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);

    $searchResponse = $this->actingAs($superAdmin)
        ->getJson('/api/v1/superadmin/docs?search=Paystack');

    $searchResponse->assertOk();
    expect($searchResponse->json('data.total'))->toBeGreaterThan(0);

    $docResponse = $this->actingAs($superAdmin)
        ->getJson('/api/v1/superadmin/docs/system-documentation');

    $docResponse->assertOk()
        ->assertJsonPath('data.slug', 'system-documentation')
        ->assertJsonPath('data.source_path', 'docs/SYSTEM-DOCUMENTATION.md');

    expect($docResponse->json('data.html'))->toContain('<h1');
    expect($docResponse->json('data.markdown'))->not->toBeEmpty();
    expect($docResponse->json('data.headings'))->not->toBeEmpty();
    expect($docResponse->headers->get('Cache-Control'))->toContain('no-store');
    expect($docResponse->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow');

    $openApiResponse = $this->actingAs($superAdmin)
        ->getJson('/api/v1/superadmin/docs/openapi');

    $openApiResponse->assertOk()
        ->assertJsonPath('data.openapi', '3.0.3');

    $this->actingAs($superAdmin)
        ->getJson('/api/v1/superadmin/docs/nonexistent')
        ->assertNotFound()
        ->assertJsonPath('error.code', 'DOC_NOT_FOUND');

    $this->actingAs($superAdmin)
        ->getJson('/api/v1/superadmin/docs/..')
        ->assertNotFound();
});

it('does not expose openapi.json in the public web root', function () {
    expect(file_exists(public_path('openapi.json')))->toBeFalse();
});
