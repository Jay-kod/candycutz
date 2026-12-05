<?php

use App\Models\BlogPost;
use App\Models\User;

it('requires login before a user can react to an article', function () {
    $post = BlogPost::factory()->published()->create();

    $this->postJson("/api/v1/customer/blog/{$post->id}/react", [
        'type' => 'love',
    ])->assertUnauthorized();

    $this->assertDatabaseCount('blog_reactions', 0);
});

it('rejects the same reaction and allows switching to a different one', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    $post = BlogPost::factory()->published()->create();
    $endpoint = "/api/v1/customer/blog/{$post->id}/react";

    $this->actingAs($customer)->postJson($endpoint, [
        'type' => 'love',
    ])->assertOk()
        ->assertJsonPath('data.user_reaction', 'love')
        ->assertJsonPath('data.loves_count', 1)
        ->assertJsonPath('data.dislikes_count', 0);

    $this->actingAs($customer)->postJson($endpoint, [
        'type' => 'love',
    ])->assertStatus(409)
        ->assertJsonPath('error.code', 'BLOG_REACTION_ALREADY_SET');

    $this->actingAs($customer)->postJson($endpoint, [
        'type' => 'dislike',
    ])->assertOk()
        ->assertJsonPath('data.user_reaction', 'dislike')
        ->assertJsonPath('data.loves_count', 0)
        ->assertJsonPath('data.dislikes_count', 1);

    $this->actingAs($customer)->deleteJson($endpoint)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'BLOG_REACTION_CANNOT_BE_REMOVED');

    $this->assertDatabaseCount('blog_reactions', 1);
    $this->assertDatabaseHas('blog_reactions', [
        'post_id' => $post->id,
        'customer_id' => $customer->id,
        'reaction_type' => 'dislike',
    ]);

    $this->actingAs($customer)->getJson("/api/v1/blog/{$post->slug}")
        ->assertOk()
        ->assertJsonPath('data.user_reaction', 'dislike');
});

it('rejects reaction types outside the supported choices', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    $post = BlogPost::factory()->published()->create();

    $this->actingAs($customer)->postJson("/api/v1/customer/blog/{$post->id}/react", [
        'type' => 'clap',
    ])->assertUnprocessable();

    $this->assertDatabaseCount('blog_reactions', 0);
});
