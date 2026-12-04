<?php

namespace Database\Seeders;

use App\Models\JobPost;
use App\Models\Recruiter;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FakeJobDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $recruiter = Recruiter::firstOrCreate(['email' => 'fakejob-demo@example.com'], [
            'name' => 'Demo Recruiter', 'job_title' => 'Hiring Manager',
            'company_name' => 'Demo Corp Ltd', 'password' => bcrypt('password'),
            'phone' => '+880-1700-000000', 'industry' => 'Technology',
            'hq_location' => 'Dhaka, Bangladesh', 'verification_status' => 'verified',
            'verified_at' => now(), 'registration_no' => 'DC-2024-001',
            'website' => 'https://democorp.example.com',
        ]);

        $admin = Recruiter::firstOrCreate(['email' => 'admin@example.com'], [
            'name' => 'Admin User', 'job_title' => 'System Admin',
            'company_name' => 'JobSphere Admin', 'password' => bcrypt('password'),
            'phone' => '+880-1700-000001', 'industry' => 'Technology',
            'hq_location' => 'Dhaka, Bangladesh', 'verification_status' => 'verified',
            'verified_at' => now(), 'registration_no' => 'AD-2024-001',
            'website' => 'https://jobsphere.example.com', 'is_admin' => true,
        ]);

        // LOW risk job — legitimate posting
        JobPost::firstOrCreate(['title' => 'Senior PHP Developer', 'recruiter_id' => $recruiter->id], [
            'status' => 'open', 'location' => 'Dhaka, Bangladesh', 'type' => 'Full-time',
            'salary_min' => 80000, 'salary_max' => 120000,
            'description' => 'We are looking for a Senior PHP Developer with 3+ years of Laravel experience. Join our engineering team in Dhaka. Competitive salary and benefits.',
            'skills' => ['PHP', 'Laravel', 'MySQL'], 'published_at' => now(),
            'is_suspicious' => false, 'risk_level' => 'low', 'risk_score' => 10,
            'risk_reasons' => [], 'review_status' => 'approved', 'model_version' => 'demo',
        ]);

        // MEDIUM risk job — unverified recruiter + some scam indicators
        JobPost::firstOrCreate(['title' => 'Data Entry - Urgent', 'recruiter_id' => $recruiter->id], [
            'status' => 'open', 'location' => 'Dhaka, Bangladesh', 'type' => 'Part-time',
            'salary_min' => 30000, 'salary_max' => 50000,
            'description' => 'Urgent data entry work from home. No experience needed. Contact us on WhatsApp for details. Pay small registration fee to start.',
            'skills' => ['Data Entry', 'Typing'], 'published_at' => now(),
            'is_suspicious' => false, 'risk_level' => 'medium', 'risk_score' => 55,
            'risk_reasons' => ['Asks for money / fee / deposit', 'Unrealistic earning claims', 'Contact only via WhatsApp/Telegram'],
            'review_status' => 'pending', 'model_version' => 'demo',
        ]);

        // HIGH risk job — blocked, needs admin review
        JobPost::firstOrCreate(['title' => 'Earn $5000 per day', 'recruiter_id' => $recruiter->id], [
            'status' => 'open', 'location' => 'Dhaka, Bangladesh', 'type' => 'Full-time',
            'salary_min' => 100000, 'salary_max' => 500000,
            'description' => 'Make $5000 per day from home. No investment required. Pay processing fee of $100 to join. WhatsApp only contact. Government job guarantee.',
            'skills' => [], 'published_at' => now(),
            'is_suspicious' => true, 'risk_level' => 'high', 'risk_score' => 92,
            'risk_reasons' => ['Asks for money / fee / deposit', 'Unrealistic earning claims', 'Contact only via WhatsApp/Telegram', 'Recruiter company not verified'],
            'review_status' => 'pending', 'model_version' => 'demo',
        ]);

        echo "Seeded: fake job demo jobs (low/medium/high risk) and admin recruiter.\n";
    }
}
