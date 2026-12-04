<?php

namespace App\Jobs;

use App\Models\JobPost;
use App\Models\Notification;
use App\Models\User;
use App\Services\FakeJobDetectionService;
use Illuminate\Foundation\Bus\Dispatchable;

class CheckJobForFraud
{
    use Dispatchable;

    public function __construct(
        public int $jobId,
        public bool $notify = true,
    ) {}

    public function handle(FakeJobDetectionService $detector): void
    {
        $job = JobPost::find($this->jobId);
        if (! $job) {
            return;
        }

        $result = $detector->check($job);

        $job->update([
            'risk_score'     => $result['score'],
            'risk_level'     => $result['risk_level'],
            'risk_reasons'   => $result['reasons'],
            'model_version'  => $result['model_version'],
            'checked_at'     => now(),
            'review_status'  => 'approved',
            'is_suspicious'  => $result['risk_level'] === 'high',
        ]);

        if ($this->notify) {
            $this->notifyRecruiter($job, $result);
        }
    }

    private function notifyRecruiter(JobPost $job, array $result): void
    {
        $recruiter = $job->recruiter;
        if (! $recruiter) {
            return;
        }

        $user = User::where('email', $recruiter->email)->first();
        if (! $user) {
            return;
        }

        $statusLabel = match ($job->review_status) {
            'pending' => 'under review',
            'approved' => 'approved',
            default => 'reviewed',
        };

        $title = 'Job safety check completed';
        $body = "Your job \"{$job->title}\" has been {$statusLabel}.";

        if ($result['risk_level'] !== 'low' && ! empty($result['reasons'])) {
            $body .= ' Reasons: ' . implode(', ', $result['reasons']) . '.';
        }

        Notification::create([
            'user_id' => $user->id,
            'type'    => 'job_safety_check',
            'title'   => $title,
            'body'    => $body,
            'data'    => [
                'job_id'       => $job->id,
                'risk_level'   => $result['risk_level'],
                'review_status' => $job->review_status,
                'reasons'      => $result['reasons'],
            ],
        ]);
    }
}
