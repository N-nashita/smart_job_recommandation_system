<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Interview;
use App\Models\JobPost;
use App\Models\Notification;
use App\Services\MatchScoreService;
use App\Services\ProfileCompletenessService;
use Illuminate\Http\Request;

class CandidateDashboardController extends Controller
{
    public function index(
        Request $request,
        MatchScoreService $match,
        ProfileCompletenessService $profileCompleteness
    )
    {
        $c = $request->user();

        $applications = Application::where('candidate_id', $c->id)
            ->with(['job.recruiter'])->latest()->get();

        $interviews = Interview::whereHas('application', fn ($q) => $q->where('candidate_id', $c->id))
            ->with(['application.job'])->latest()->take(5)->get();

        $upcoming = $interviews->whereNotIn('status', ['cancelled', 'done'])->count();

        $stats = [
            'applications' => $applications->count(),
            'interviews'   => $upcoming,
            'saved'        => $c->savedJobs()->count(),
            'profileViews' => Notification::where('user_id', $c->id)
                ->where('type', 'profile_view')->count(),
        ];

        $recommended = JobPost::open()
            ->whereDoesntHave('applications', fn ($q) => $q->where('candidate_id', $c->id))
            ->where(function ($q) {
                $q->whereNull('risk_score')
                  ->orWhere('risk_score', '<', 50);
            })
            ->where(function ($q) {
                $q->whereNull('is_suspicious')
                  ->orWhere('is_suspicious', false);
            })
            ->with('recruiter')->get()
            ->map(fn ($j) => ['job' => $j, 'score' => $match->score($c, $j)])
            ->sortByDesc('score')
            ->take(6)
            ->values();

        $completeness = $profileCompleteness->calculate($c);

        return view('candidate.dashboard', compact(
            'stats', 'applications', 'interviews', 'recommended', 'completeness'
        ));
    }
}