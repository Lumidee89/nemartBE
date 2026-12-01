<?php

namespace Database\Factories;

use App\Enums\AvailabilityStatus;
use App\Enums\ComplianceStatus;
use App\Enums\PublicationStatus;
use App\Enums\RegulatoryClass;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Default state: a published, in-stock, standard (non-regulated) product.
 *
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true));

        return [
            'sku' => 'T-'.Str::upper(Str::random(8)),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'model' => Str::upper(Str::random(6)),
            'cost_price' => '70000.00',
            'price' => '100000.00',
            'availability' => AvailabilityStatus::IN_STOCK,
            'regulatory_class' => RegulatoryClass::STANDARD,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Product $product) {
            $product->forceFill([
                'stock_quantity' => $product->stock_quantity ?: 50,
                'publication_status' => PublicationStatus::PUBLISHED,
                'published_at' => now(),
            ]);
        });
    }

    public function withStock(int $qty): static
    {
        return $this->afterMaking(fn (Product $p) => $p->forceFill(['stock_quantity' => $qty]));
    }

    public function draft(): static
    {
        return $this->afterMaking(fn (Product $p) => $p->forceFill(['publication_status' => PublicationStatus::DRAFT]));
    }

    public function regulated(ComplianceStatus $status = ComplianceStatus::PENDING_REVIEW, RegulatoryClass $class = RegulatoryClass::CONTROLLED): static
    {
        return $this->state(['regulatory_class' => $class])
            ->afterMaking(fn (Product $p) => $p->forceFill(['compliance_status' => $status]));
    }

    public function availability(AvailabilityStatus $status): static
    {
        return $this->state(['availability' => $status]);
    }
}
