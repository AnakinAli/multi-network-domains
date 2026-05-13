<?php

namespace Database\Factories;

use App\Models\Domain;
use Illuminate\Database\Eloquent\Factories\Factory;

class DomainFactory extends Factory
{
    protected $model = Domain::class;

    public function definition(): array
    {
        return [
            'domain' => fake()->unique()->domainName(),

            'nameserver_1' => fake()->optional()->domainName(),
            'nameserver_2' => fake()->optional()->domainName(),
            'nameserver_3' => fake()->optional()->domainName(),
            'nameserver_4' => fake()->optional()->domainName(),

            'mx_record' => fake()->optional()->domainName(),
            'a_record' => fake()->optional()->domainName(),
        ];
    }
}
