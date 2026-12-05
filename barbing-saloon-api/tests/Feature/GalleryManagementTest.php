<?php

use App\Models\Barber;
use App\Models\Gallery;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('lets a barber upload and manage only their own gallery items', function () {
    Storage::fake('public');

    $owner = User::factory()->barber()->create();
    $ownerBarber = Barber::factory()->create(['user_id' => $owner->id]);
    $otherBarberUser = User::factory()->barber()->create();
    $otherBarber = Barber::factory()->create(['user_id' => $otherBarberUser->id]);

    $response = $this->actingAs($owner)
        ->postJson('/api/v1/gallery', [
            'title' => '  Professional Clipper Set  ',
            'description' => 'Cordless clippers for precision work.',
            'category' => 'shop-equipment',
            'barber_id' => $otherBarber->id,
            'image' => UploadedFile::fake()->image('clippers.jpg', 600, 400),
        ])
        ->assertCreated()
        ->assertJsonPath('data.title', 'Professional Clipper Set')
        ->assertJsonPath('data.category', 'shop-equipment')
        ->assertJsonPath('data.barber_id', $ownerBarber->id);

    $galleryId = $response->json('data.id');

    $this->actingAs($owner)
        ->putJson("/api/v1/gallery/{$galleryId}", ['title' => 'Updated Clipper Set'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Updated Clipper Set');

    $this->actingAs($otherBarberUser)
        ->putJson("/api/v1/gallery/{$galleryId}", ['title' => 'Other Barber Edit'])
        ->assertForbidden();

    $this->actingAs($otherBarberUser)
        ->deleteJson("/api/v1/gallery/{$galleryId}")
        ->assertForbidden();

    $this->actingAs($owner)
        ->deleteJson("/api/v1/gallery/{$galleryId}")
        ->assertOk();
});

it('allows admins and super-admins to manage any gallery item', function () {
    Storage::fake('public');

    $barberUser = User::factory()->barber()->create();
    $barber = Barber::factory()->create(['user_id' => $barberUser->id]);
    $gallery = Gallery::create([
        'title' => 'Barber Upload',
        'image_path' => '/storage/uploads/gallery/barber-upload.webp',
        'category' => 'shop-equipment',
        'barber_id' => $barber->id,
    ]);

    foreach ([User::factory()->admin()->create(), User::factory()->superAdmin()->create()] as $administrator) {
        $this->actingAs($administrator)
            ->putJson("/api/v1/gallery/{$gallery->id}", ['title' => 'Admin Managed Item'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Admin Managed Item');
    }

    $this->actingAs(User::factory()->admin()->create())
        ->deleteJson("/api/v1/gallery/{$gallery->id}")
        ->assertOk();
});

it('allows customers and guests to view gallery items but not write them', function () {
    $gallery = Gallery::create([
        'title' => 'Visible Equipment',
        'image_path' => '/storage/uploads/gallery/visible.webp',
        'category' => 'shop-equipment',
    ]);
    $customer = User::factory()->customer()->create();

    $this->getJson('/api/v1/gallery?category=shop-equipment')
        ->assertOk()
        ->assertJsonPath('data.0.title', 'Visible Equipment');

    $this->postJson('/api/v1/gallery', [
        'title' => 'Unauthorized Upload',
        'category' => 'shop-equipment',
    ])->assertUnauthorized();

    $this->putJson("/api/v1/gallery/{$gallery->id}", ['title' => 'Unauthorized Edit'])
        ->assertUnauthorized();

    $this->deleteJson("/api/v1/gallery/{$gallery->id}")
        ->assertUnauthorized();

    $this->actingAs($customer)
        ->getJson('/api/v1/gallery?category=shop-equipment')
        ->assertOk()
        ->assertJsonPath('data.0.title', 'Visible Equipment');

    $this->postJson('/api/v1/gallery', [
        'title' => 'Unauthorized Upload',
        'category' => 'shop-equipment',
    ])->assertForbidden();

    $this->putJson("/api/v1/gallery/{$gallery->id}", ['title' => 'Unauthorized Edit'])
        ->assertForbidden();

    $this->deleteJson("/api/v1/gallery/{$gallery->id}")
        ->assertForbidden();
});

it('validates trimmed Shop Equipment titles and rejects filename-like titles', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $invalidTitles = [
        '   ',
        'AB',
        str_repeat('T', 81),
        '123456',
        'IMG_1234',
        'DSC_1234.JPG',
    ];

    foreach ($invalidTitles as $title) {
        $this->actingAs($admin)
            ->postJson('/api/v1/gallery', [
                'title' => $title,
                'category' => 'shop-equipment',
                'image' => UploadedFile::fake()->image('equipment.jpg', 600, 400),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);
    }
});
