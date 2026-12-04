<?php

namespace Tests\Feature;

use App\Models\JobPost;
use App\Models\Recruiter;
use App\Models\User;
use App\Jobs\CheckJobForFraud;
use App\Services\FakeJobDetectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FakeJobDetectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    private function makeRecruiter(array $overrides = []): Recruiter
    {
        $recruiter = Recruiter::create(array_merge([
            'name' => 'Test Recruiter',
            'job_title' => 'Hiring Manager',
            'email' => 'hr' . fake()->unique()->numberBetween(1, 99999) . '@example.com',
            'password' => bcrypt('password'),
            'company_name' => 'Test Corp',
            'phone' => '+1-555-0200',
            'industry' => 'Technology',
            'hq_location' => 'New York, NY',
            'verification_status' => 'verified',
            'verified_at' => now(),
            'registration_no' => 'TC-' . fake()->unique()->numberBetween(1000, 9999),
            'website' => 'https://example.com',
            'is_admin' => false,
        ], $overrides));

        // Create linked User record so notifications (user_id -> users table) work
        User::create([
            'name' => $recruiter->name,
            'email' => $recruiter->email,
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
            'role' => 'candidate',
            'phone' => '+1-555-' . fake()->unique()->numberBetween(1000, 9999),
        ]);

        return $recruiter;
    }

    /** Recruiter receives a score in the response without a queue worker */
    public function test_recruiter_post_calculates_score_synchronously(): void
    {
        $recruiter = $this->makeRecruiter(['verification_status' => 'verified']);

        $this->withoutMiddleware();
        Http::fake([
            '*' => Http::response([
                'score' => 92,
                'risk_level' => 'high',
                'reasons' => ['Suspicious job terms'],
                'model_version' => 'test',
                'ml_probability' => 0.92,
                'rule_score' => 80,
            ]),
        ]);

        $response = $this
            ->actingAs($recruiter, 'recruiter')
            ->postJson('/recruiter/jobs', [
                'title' => 'Senior PHP Developer',
                'location' => 'Dhaka, Bangladesh',
                'type' => 'Full-time',
                'salary_min' => 80000,
                'salary_max' => 120000,
                'description' => 'We are looking for a Laravel developer with 3+ years experience. Office in Dhaka.',
                'skills' => 'PHP, Laravel, MySQL',
                'publish' => true,
            ]);

        $response->assertOk();
        $response->assertJsonPath('job.risk_score', 92);
        $response->assertJsonPath('job.risk_level', 'high');

        $job = JobPost::first();
        $this->assertSame(92, $job->risk_score);
        $this->assertSame('approved', $job->review_status);
    }

    /** Low risk job appears in candidate browse jobs */
    public function test_low_risk_job_visible_to_candidates(): void
    {
        $recruiter = $this->makeRecruiter(['verification_status' => 'verified']);

        $job = JobPost::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Senior PHP Developer',
            'status' => 'open',
            'location' => 'Dhaka, Bangladesh',
            'type' => 'Full-time',
            'description' => 'Legitimate job posting.',
            'risk_level' => 'low',
            'risk_score' => 10,
            'review_status' => 'approved',
            'is_suspicious' => false,
        ]);

        $candidate = User::factory()->create(['role' => 'candidate']);

        $response = $this
            ->actingAs($candidate)
            ->get('/candidate/jobs');

        $response->assertOk();
        $response->assertSee($job->title);
    }

    /** High risk jobs remain visible with their score */
    public function test_high_risk_job_visible_with_fake_risk_score(): void
    {
        $recruiter = $this->makeRecruiter(['verification_status' => 'verified']);

        $job = JobPost::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Earn $5000 per day',
            'status' => 'open',
            'location' => 'Dhaka',
            'type' => 'Full-time',
            'description' => 'Scam job.',
            'risk_level' => 'high',
            'risk_score' => 92,
            'review_status' => 'pending',
            'is_suspicious' => true,
        ]);

        $candidate = User::factory()->create(['role' => 'candidate']);

        $response = $this
            ->actingAs($candidate)
            ->get('/candidate/jobs');

        $response->assertOk();
        $response->assertSee($job->title);
        $response->assertSee('Fake risk score: 92%');
    }

    /** Medium-risk jobs with pending review status are still visible */
    public function test_medium_risk_pending_job_visible_with_score(): void
    {
        $recruiter = $this->makeRecruiter(['verification_status' => 'verified']);

        JobPost::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Data Entry Urgent',
            'status' => 'open',
            'location' => 'Dhaka',
            'type' => 'Part-time',
            'description' => 'Medium risk job.',
            'risk_level' => 'medium',
            'risk_score' => 55,
            'review_status' => 'pending',
            'is_suspicious' => false,
        ]);

        $candidate = User::factory()->create(['role' => 'candidate']);

        $response = $this
            ->actingAs($candidate)
            ->get('/candidate/jobs');

        $response->assertOk();
        $response->assertSee('Data Entry Urgent');
        $response->assertSee('Fake risk score: 55%');
    }

    /** Candidate can see a newly posted job before its score is ready */
    public function test_unscored_job_is_visible_with_checking_label(): void
    {
        $recruiter = $this->makeRecruiter(['verification_status' => 'verified']);

        $job = JobPost::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Newly Posted Job',
            'status' => 'open',
            'location' => 'Dhaka',
            'type' => 'Full-time',
            'description' => 'A newly published job waiting for its automated risk score.',
            'review_status' => 'approved',
        ]);

        $candidate = User::factory()->create(['role' => 'candidate']);

        $response = $this
            ->actingAs($candidate)
            ->get('/candidate/jobs');

        $response->assertOk();
        $response->assertSee($job->title);
        $response->assertSee('Fake risk score: checking');
        $response->assertDontSee('Fake risk score: 0%');
    }

    /** Approved medium-risk jobs remain visible with the score */
    public function test_approved_medium_risk_job_visible_with_score(): void
    {
        $recruiter = $this->makeRecruiter(['verification_status' => 'verified']);

        JobPost::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Data Entry Urgent',
            'status' => 'open',
            'location' => 'Dhaka',
            'type' => 'Part-time',
            'description' => 'Medium risk job.',
            'risk_level' => 'medium',
            'risk_score' => 55,
            'review_status' => 'approved',
            'is_suspicious' => false,
        ]);

        $candidate = User::factory()->create(['role' => 'candidate']);

        $response = $this
            ->actingAs($candidate)
            ->get('/candidate/jobs');

        $response->assertOk();
        $response->assertSee('Data Entry Urgent');
        $response->assertSee('Fake risk score: 55%');
    }

    public function test_high_risk_job_details_are_visible_with_score(): void
    {
        $recruiter = $this->makeRecruiter(['verification_status' => 'verified']);
        $job = JobPost::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'High Risk Job Details',
            'status' => 'open',
            'location' => 'Dhaka',
            'type' => 'Full-time',
            'description' => 'A high-risk job description shown for transparency.',
            'risk_level' => 'high',
            'risk_score' => 92,
            'review_status' => 'pending',
            'is_suspicious' => true,
        ]);
        $candidate = User::factory()->create(['role' => 'candidate']);

        $response = $this
            ->actingAs($candidate)
            ->get('/candidate/jobs/' . $job->id);

        $response->assertOk();
        $response->assertSee($job->title);
        $response->assertSee('Fake risk score: 92%');
    }

    public function test_high_risk_job_is_in_candidate_dashboard_recommendations(): void
    {
        $recruiter = $this->makeRecruiter(['verification_status' => 'verified']);
        $job = JobPost::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Dashboard High Risk Job',
            'status' => 'open',
            'location' => 'Dhaka',
            'type' => 'Full-time',
            'description' => 'A high-risk job still listed in candidate recommendations.',
            'risk_level' => 'high',
            'risk_score' => 92,
            'review_status' => 'pending',
            'is_suspicious' => true,
        ]);
        $candidate = User::factory()->create(['role' => 'candidate']);

        $response = $this
            ->actingAs($candidate)
            ->get('/candidate/dashboard');

        $response->assertOk();
        $response->assertSee($job->title);
        $response->assertSee('Fake risk score: 92%');
    }

    /** API down fallback - service returns fallback rules result */
    public function test_api_down_uses_fallback_rules(): void
    {
        Http::fake([
            '*' => Http::response('', 500),
        ]);

        $recruiter = $this->makeRecruiter([
            'verification_status' => 'pending',
            'email' => 'scammer@gmail.com',
        ]);

        $service = app(FakeJobDetectionService::class);
        $job = JobPost::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Earn $5000 per day',
            'status' => 'open',
            'location' => 'Dhaka',
            'type' => 'Full-time',
            'description' => 'Pay registration fee to join. WhatsApp only.',
        ]);

        $result = $service->check($job);

        $this->assertEquals('fallback-rules', $result['model_version']);
        $this->assertGreaterThan(40, $result['score']); // rules catch the scam
        $this->assertSame('high', $result['risk_level']);
    }

    /** Candidate can report a job */
    public function test_candidate_can_report_job(): void
    {
        $recruiter = $this->makeRecruiter(['verification_status' => 'verified']);
        $job = JobPost::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Test Job',
            'status' => 'open',
            'location' => 'Dhaka',
            'type' => 'Full-time',
            'description' => 'Test.',
            'review_status' => 'approved',
        ]);

        $candidate = User::factory()->create(['role' => 'candidate']);

        $response = $this
            ->actingAs($candidate)
            ->post('/candidate/jobs/' . $job->id . '/report', [
                'reason' => 'asked_for_money',
                'note' => 'They asked for money.',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('job_reports', [
            'job_post_id' => $job->id,
            'user_id' => $candidate->id,
            'reason' => 'asked_for_money',
            'status' => 'pending',
        ]);
    }

    /** Duplicate report prevented by unique constraint */
    public function test_duplicate_report_prevented(): void
    {
        $recruiter = $this->makeRecruiter(['verification_status' => 'verified']);
        $job = JobPost::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Test Job',
            'status' => 'open',
            'location' => 'Dhaka',
            'type' => 'Full-time',
            'description' => 'Test.',
            'review_status' => 'approved',
        ]);

        $candidate = User::factory()->create(['role' => 'candidate']);

        $this->actingAs($candidate)
            ->post('/candidate/jobs/' . $job->id . '/report', [
                'reason' => 'asked_for_money',
            ]);

        $response = $this
            ->actingAs($candidate)
            ->post('/candidate/jobs/' . $job->id . '/report', [
                'reason' => 'fake_company',
            ]);

        $response->assertRedirect();
        $this->assertCount(1, \App\Models\JobReport::where('job_post_id', $job->id)
            ->where('user_id', $candidate->id)->get());
    }

    public function test_fake_job_admin_review_route_is_removed(): void
    {
        $admin = $this->makeRecruiter(['verification_status' => 'verified', 'is_admin' => true]);

        $response = $this
            ->actingAs($admin, 'recruiter')
            ->get('/admin/fake-job-review');

        $response->assertNotFound();
    }

    /** Queue worker processes CheckJobForFraud */
    public function test_check_job_for_fraud_runs(): void
    {
        $this->withoutExceptionHandling();
        $this->withoutExceptionHandling();

        $recruiter = $this->makeRecruiter(['verification_status' => 'verified']);

        $job = JobPost::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'Test Job',
            'status' => 'open',
            'location' => 'Dhaka',
            'type' => 'Full-time',
            'description' => 'We are hiring a PHP developer.',
        ]);

        (new CheckJobForFraud($job->id, notify: false))
            ->handle(app(FakeJobDetectionService::class));

        $job = JobPost::find($job->id);
        $this->assertNotNull($job->risk_score);
        $this->assertNotNull($job->risk_level);
        $this->assertNotNull($job->review_status);
    }

    public function test_high_risk_job_does_not_require_admin_approval(): void
    {
        $recruiter = $this->makeRecruiter(['verification_status' => 'verified']);
        $job = JobPost::create([
            'recruiter_id' => $recruiter->id,
            'title' => 'High Risk Job',
            'status' => 'open',
            'location' => 'Dhaka',
            'type' => 'Full-time',
            'description' => 'A job that the detector identifies as high risk.',
        ]);

        $detector = \Mockery::mock(FakeJobDetectionService::class);
        $detector->shouldReceive('check')->once()->andReturn([
            'score' => 92,
            'risk_level' => 'high',
            'reasons' => ['Suspicious job terms'],
            'model_version' => 'test',
        ]);

        (new CheckJobForFraud($job->id, notify: false))->handle($detector);

        $this->assertDatabaseHas('job_posts', [
            'id' => $job->id,
            'review_status' => 'approved',
            'risk_level' => 'high',
            'risk_score' => 92,
            'is_suspicious' => true,
        ]);
    }
}
