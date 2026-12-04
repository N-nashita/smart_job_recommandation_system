<?php

namespace App\Console\Commands;

use App\Models\JobReport;
use App\Models\JobPost;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class FakeJobExportLabels extends Command
{
    protected $signature = 'fakejob:export-labels {--output=ml/data/admin_labels.csv}';
    protected $description = 'Export admin-confirmed job labels as CSV for ML retraining';

    public function handle(): int
    {
        $output = $this->option('output');

        $labels = JobReport::where('status', 'confirmed')
            ->where('reviewed_by', '!=', null)
            ->with('job.recruiter')
            ->get()
            ->map(function ($report) {
                $job = $report->job;
                return [
                    'job_id' => $job->id,
                    'title' => $job->title,
                    'description' => $job->description ?? '',
                    'company_profile' => '',
                    'location' => $job->location ?? '',
                    'admin_label' => $report->status === 'confirmed' ? 'fake' : 'real',
                    'reviewed_by' => $report->reviewed_by,
                    'reviewed_at' => $report->reviewed_at?->toISOString(),
                    'reason' => $report->reason,
                    'note' => $report->note ?? '',
                ];
            });

        if ($labels->isEmpty()) {
            $this->warn('No confirmed labels to export.');
            return 0;
        }

        $headers = ['job_id','title','description','company_profile','location','admin_label','reviewed_by','reviewed_at','reason','note'];
        $rows = [];
        $rows[] = $headers;
        foreach ($labels as $l) {
            $rows[] = array_values($l);
        }

        $csv = collect($rows)->map(fn ($row) => collect($row)->map(fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"')->implode(','))->implode("\n");

        // Ensure directory exists
        $dir = dirname($output);
        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        file_put_contents($output, $csv);

        $this->info("Exported " . $labels->count() . " labels to {$output}");
        return 0;
    }
}
