<?php

namespace App\Services;

use App\Models\JobPost;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FakeJobDetectionService
{
    public function check(JobPost $job): array
    {
        $apiResult = $this->callApi($job);

        if ($apiResult !== null) {
            return [
                'score'          => (int) $apiResult['score'],
                'risk_level'     => $apiResult['risk_level'],
                'reasons'        => is_array($apiResult['reasons']) ? $apiResult['reasons'] : [],
                'model_version'  => $apiResult['model_version'] ?? 'unknown',
                'ml_probability' => $apiResult['ml_probability'] ?? null,
                'rule_score'     => $apiResult['rule_score'] ?? null,
                'sources'        => $apiResult['sources'] ?? ['api'],
            ];
        }

        // Fallback: simple PHP rule check, do NOT block the recruiter
        Log::warning('Fake job detection API unavailable, using fallback rules', [
            'job_id' => $job->id,
        ]);

        return $this->fallbackCheck($job);
    }

    private function callApi(JobPost $job): ?array
    {
        $config = config('fakejob');

        try {
            $response = Http::timeout($config['timeout'])
                ->withHeaders([
                    'X-CSRF-TOKEN' => '',
                    'X-API-KEY'    => $config['api_key'],
                    'Accept'       => 'application/json',
                ])
                ->post($config['api_url'] . '/predict', [
                    'title'               => $job->title,
                    'description'         => $job->description ?? '',
                    'company_profile'     => '',
                    'website'             => optional($job->recruiter)->website ?? '',
                    'email'               => optional($job->recruiter)->email ?? '',
                    'location'            => $job->location ?? '',
                    'salary_min'          => $job->salary_min,
                    'salary_max'          => $job->salary_max,
                    'has_company_logo'    => false,
                    'recruiter_verified'  => optional($job->recruiter)->verification_status === 'verified',
                ]);

            if (! $response->successful()) {
                return null;
            }

            return $response->json();
        } catch (\Throwable $e) {
            Log::warning('Fake job detection API error: ' . $e->getMessage(), [
                'job_id' => $job->id,
            ]);
            return null;
        }
    }

    private function fallbackCheck(JobPost $job): array
    {
        $text = Str::lower((string) $job->description . ' ' . $job->title);
        $score = 0;
        $reasons = [];

        $moneyWords = ['registration fee', 'processing fee', 'deposit', 'pay to join',
                       'training fee', 'security deposit', 'joining fee', 'upfront payment'];
        foreach ($moneyWords as $w) {
            if (Str::contains($text, $w)) {
                $score += 35;
                $reasons[] = 'Asks for money / fee / deposit';
                break;
            }
        }

        $earnWords = ['earn per day', 'earn $5000', 'earn 5000', 'no experience needed',
                      'work from home', 'urgent hiring', 'daily income'];
        foreach ($earnWords as $w) {
            if (Str::contains($text, $w)) {
                $score += 30;
                $reasons[] = 'Unrealistic earning claims';
                break;
            }
        }

        $contactWords = ['whatsapp', 'telegram', 'whatsapp only', 'telegram only'];
        foreach ($contactWords as $w) {
            if (Str::contains($text, $w)) {
                $score += 20;
                $reasons[] = 'Contact only via WhatsApp/Telegram';
                break;
            }
        }

        $email = optional($job->recruiter)->email ?? '';
        $freeDomains = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com', 'live.com'];
        foreach ($freeDomains as $d) {
            if (Str::endsWith($email, '@' . $d)) {
                $score += 15;
                $reasons[] = 'Free email domain';
                break;
            }
        }

        if (optional($job->recruiter)->verification_status !== 'verified') {
            $score += 12;
            $reasons[] = 'Recruiter company not verified';
        }

        $score = min(100, $score);

        return [
            'score'          => $score,
            'risk_level'     => $this->riskLevel($score),
            'reasons'        => array_unique($reasons),
            'model_version'  => 'fallback-rules',
            'ml_probability' => null,
            'rule_score'     => $score,
            'sources'        => ['fallback-rules'],
        ];
    }

    private function riskLevel(int $score): string
    {
        $config = config('fakejob');
        if ($score >= $config['high_threshold']) {
            return 'high';
        }
        if ($score >= $config['medium_threshold']) {
            return 'medium';
        }
        return 'low';
    }
}
