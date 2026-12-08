<?php

namespace Tests\Feature;

use App\Models\JobPost;
use App\Models\Recruiter;
use App\Models\User;
use App\Services\MatchScoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CandidateJobFilteringTest extends TestCase
{
    use RefreshDatabase;

    private function makeRecruiter(string $companyName): Recruiter
    {
        return Recruiter::create([
            'name' => 'Test Recruiter',
            'job_title' => 'Hiring Manager',
            'email' => fake()->unique()->safeEmail(),
            'password' => bcrypt('password'),
            'company_name' => $companyName,
            'phone' => '+1-555-0200',
            'industry' => 'Technology',
            'hq_location' => 'Dhaka',
            'verification_status' => 'verified',
            'verified_at' => now(),
            'registration_no' => 'TC-' . fake()->unique()->numberBetween(1000, 9999),
            'website' => 'https://example.com',
            'is_admin' => false,
        ]);
    }

    private function makeJob(Recruiter $recruiter, string $title, string $location, array $skills): JobPost
    {
        return JobPost::create([
            'recruiter_id' => $recruiter->id,
            'title' => $title,
            'status' => 'open',
            'location' => $location,
            'type' => 'Full-time',
            'description' => 'A role with enough description for candidate listings.',
            'skills' => $skills,
        ]);
    }

    public function test_search_category_and_location_filters_work_together(): void
    {
        $recruiter = $this->makeRecruiter('Acme Hiring');
        $otherRecruiter = $this->makeRecruiter('Other Company');
        $target = $this->makeJob($recruiter, 'Engineer', 'Dhaka', ['Software Development']);
        $this->makeJob($recruiter, 'Designer', 'Dhaka', ['Graphic Design']);
        $this->makeJob($recruiter, 'Remote Engineer', 'Chattogram', ['Software Development']);
        $this->makeJob($otherRecruiter, 'Other Engineer', 'Dhaka', ['Software Development']);

        $response = $this->actingAs(User::factory()->create(['role' => 'candidate']))
            ->get('/candidate/jobs?q=Acme%20Hiring&category=Software%20Development&location=Dhaka');

        $response->assertOk()
            ->assertSee($target->title)
            ->assertDontSee('Designer')
            ->assertDontSee('Remote Engineer')
            ->assertDontSee('Other Engineer');
    }

    public function test_matching_score_sort_ranks_before_paginating_and_keeps_sort_query(): void
    {
        $recruiter = $this->makeRecruiter('Acme Hiring');
        $jobs = collect(range(1, 13))->map(function ($number) use ($recruiter) {
            $job = $this->makeJob($recruiter, sprintf('Ranked job %02d', $number), 'Dhaka', ['PHP']);
            DB::table('job_posts')->where('id', $job->id)
                ->update(['created_at' => now()->startOfSecond()->subDays(14 - $number)]);
            return $job;
        });

        $this->mock(MatchScoreService::class, function ($mock) {
            $mock->shouldReceive('score')->andReturnUsing(
                fn (User $candidate, JobPost $job) => 100 - $job->id
            );
        });

        $response = $this->actingAs(User::factory()->create(['role' => 'candidate']))
            ->get('/candidate/jobs?sort=match_score&page=2');

        $response->assertOk()
            ->assertSee($jobs->last()->title)
            ->assertDontSee($jobs->first()->title)
            ->assertSee('sort=match_score');
    }

    public function test_latest_is_the_default_job_sort_and_matching_score_option_is_available(): void
    {
        $recruiter = $this->makeRecruiter('Acme Hiring');
        $older = $this->makeJob($recruiter, 'Older job', 'Dhaka', ['PHP']);
        $newer = $this->makeJob($recruiter, 'Newer job', 'Dhaka', ['PHP']);
        DB::table('job_posts')->where('id', $older->id)
            ->update(['created_at' => now()->startOfSecond()->subDay()]);

        $this->mock(MatchScoreService::class, function ($mock) use ($older, $newer) {
            $mock->shouldReceive('score')->andReturnUsing(
                fn (User $candidate, JobPost $job) => $job->id === $older->id ? 100 : 10
            );
        });

        $response = $this->actingAs(User::factory()->create(['role' => 'candidate']))
            ->get('/candidate/jobs');

        $response->assertOk()
            ->assertSeeInOrder([$newer->title, $older->title])
            ->assertSee('Latest')
            ->assertSee('Matching score')
            ->assertSee('All types')
            ->assertSee('Part-time');
    }

    public function test_dashboard_shows_six_latest_jobs_not_highest_match_jobs(): void
    {
        $recruiter = $this->makeRecruiter('Acme Hiring');
        $jobs = collect(range(1, 7))->map(function ($number) use ($recruiter) {
            $job = $this->makeJob($recruiter, sprintf('Dashboard job %02d', $number), 'Dhaka', ['PHP']);
            DB::table('job_posts')->where('id', $job->id)
                ->update(['created_at' => now()->startOfSecond()->subDays(8 - $number)]);
            return $job;
        });

        $this->mock(MatchScoreService::class, function ($mock) {
            $mock->shouldReceive('score')->andReturnUsing(
                fn (User $candidate, JobPost $job) => 100 - $job->id
            );
        });

        $response = $this->actingAs(User::factory()->create(['role' => 'candidate']))
            ->get('/candidate/dashboard');

        $response->assertOk()
            ->assertSeeInOrder($jobs->slice(1)->reverse()->pluck('title')->all())
            ->assertDontSee($jobs->first()->title);
    }
}
