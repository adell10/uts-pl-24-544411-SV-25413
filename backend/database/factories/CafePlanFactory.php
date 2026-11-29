<?php

namespace Database\Factories;

use App\Models\Cafe;
use App\Models\CafePlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CafePlan>
 */
class CafePlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cafe_id' => Cafe::factory(), // kafe wishlist baru (dibuat hanya kalau tidak di-override)
            'user_id' => fn (array $attributes) => Cafe::find($attributes['cafe_id'])->user_id,
            'planned_on' => today()->addDays(fake()->unique()->numberBetween(1, 300))->toDateString(),
            'note' => null,
        ];
    }

    /** Rencana untuk kafe wishlist baru milik $user */
    public function forUser(User $user): static
    {
        return $this->state(fn () => [
            'cafe_id' => Cafe::factory()->for($user),
            'user_id' => $user->id,
        ]);
    }
}
