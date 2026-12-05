<?php

namespace Database\Factories;

use App\Domain\Shared\Enums\FacilityCategory;
use App\Models\Facility;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Facility> */
class FacilityFactory extends Factory
{
    protected $model = Facility::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'category' => fake()->randomElement(FacilityCategory::cases()),
            'description' => fake()->sentence(),
            'is_active' => false,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }
}
