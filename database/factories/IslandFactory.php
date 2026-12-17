<?php

namespace Database\Factories;

use App\Models\Host;
use Illuminate\Database\Eloquent\Factories\Factory;

class IslandFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true).' Island';
        $listing = fake()->randomElement(['sale', 'rent', 'both']);

        return [
            'host_id' => Host::factory(),
            'title' => ['en' => ucwords($name)],
            'tagline' => ['en' => fake()->sentence(6)],
            'description' => ['en' => fake()->paragraphs(3, true)],
            'listing_type' => $listing,
            'status' => 'live',
            'country_code' => fake()->randomElement(['PH', 'FJ', 'BS', 'BZ', 'MV', 'GR', 'HR', 'PA', 'CA', 'HN']),
            'region' => fake()->state(),
            'lat' => fake()->latitude(-20, 25),
            'lng' => fake()->longitude(-170, 170),
            'nearest_city' => fake()->city(),
            'distance_to_city_km' => fake()->randomFloat(1, 2, 80),
            'area_ha' => fake()->randomFloat(1, 0.5, 400),
            'island_type' => fake()->randomElement(['ocean', 'lake', 'river', 'atoll', 'coastal']),
            'ownership_type' => fake()->randomElement(['freehold', 'torrens_title', 'tax_declaration', 'leasehold', 'corporation']),
            'sale_price' => in_array($listing, ['sale', 'both']) ? fake()->numberBetween(50, 5000) * 1000 : null,
            'rent_price_night' => in_array($listing, ['rent', 'both']) ? fake()->numberBetween(150, 3000) : null,
            'rent_price_week' => in_array($listing, ['rent', 'both']) ? fake()->numberBetween(1000, 15000) : null,
            'min_nights' => 3,
            'max_guests' => fake()->numberBetween(2, 20),
            'bedrooms' => fake()->numberBetween(1, 8),
            'bathrooms' => fake()->numberBetween(1, 6),
            'amenities' => fake()->randomElements(['power', 'solar', 'water', 'wifi', 'dock', 'airstrip', 'villa', 'staff', 'boat'], 4),
            'is_featured' => fake()->boolean(20),
            'verification' => fake()->boolean(60) ? ['documents_seen', 'host_called'] : null, // is_verified follows the checklist
            'published_at' => now(),
        ];
    }
}
