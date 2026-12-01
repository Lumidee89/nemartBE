<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Banner> */
class BannerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'subtitle' => fake()->sentence(6),
            'cta_label' => 'Shop now',
            'link_type' => 'none',
            'theme' => 'dark',
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
