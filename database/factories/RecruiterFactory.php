<?php

namespace Database\Factories;

use App\Models\Recruiter;
use Illuminate\Database\Eloquent\Factories\Factory;

class RecruiterFactory extends Factory
{
    protected $model = Recruiter::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'job_title' => 'Hiring Manager',
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'password' => bcrypt('password'),
            'company_name' => fake()->company(),
            'registration_no' => fake()->regexify('[A-Z]{2}-[0-9]{4}-[0-9]{3}'),
            'website' => 'https://' . fake()->domainName(),
            'industry' => 'Technology',
            'hq_location' => fake()->city() . ', ' . fake()->country(),
            'verification_status' => 'verified',
            'verified_at' => now(),
            'is_admin' => false,
        ];
    }
}
