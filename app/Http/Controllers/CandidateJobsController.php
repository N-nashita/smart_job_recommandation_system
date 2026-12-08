<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\JobPost;
use App\Models\Notification;
use App\Models\JobReport;
use App\Models\User;
use App\Services\MatchScoreService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class CandidateJobsController extends Controller
{
    public function index(Request $request, MatchScoreService $match)
    {
        $c = $request->user();

        $appliedJobIds = Application::where('candidate_id', $c->id)->pluck('job_post_id')->toArray();
        $savedJobIds   = $c->savedJobs()->pluck('job_post_id')->toArray();

        $query = JobPost::open()->with('recruiter');

        $q = $request->string('q')->trim()->toString();
        if ($q) {
            $query->where(function ($qry) use ($q) {
                $qry->where('title', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhereHas('recruiter', fn ($recruiter) => $recruiter
                        ->where('company_name', 'like', "%{$q}%"));
            });
        }

        $location = $request->string('location')->trim()->toString();
        if ($location) {
            $query->where('location', 'like', "%{$location}%");
        }

        $type = $request->string('type')->trim()->toString();
        if ($type) {
            $query->where('type', $type);
        }

        $category = $request->string('category')->trim()->toString();
        if ($category) {
            $query->whereJsonContains('skills', $category);
        }

        $sort = $request->validate([
            'sort' => 'nullable|in:latest,match_score',
        ])['sort'] ?? 'latest';

        if ($sort === 'match_score') {
            $ranked = $query->latest()->get()
                ->map(fn ($job) => ['job' => $job, 'score' => $match->score($c, $job)])
                ->sort(function ($left, $right) {
                    $scoreOrder = $right['score'] <=> $left['score'];
                    if ($scoreOrder !== 0) {
                        return $scoreOrder;
                    }

                    $dateOrder = $right['job']->created_at->getTimestamp()
                        <=> $left['job']->created_at->getTimestamp();

                    return $dateOrder !== 0
                        ? $dateOrder
                        : $right['job']->id <=> $left['job']->id;
                })
                ->values();

            $page = LengthAwarePaginator::resolveCurrentPage();
            $items = $ranked->forPage($page, 12)->map(fn ($item) => $item + [
                'applied' => in_array($item['job']->id, $appliedJobIds, true),
                'saved' => in_array($item['job']->id, $savedJobIds, true),
            ])->values();

            $jobs = new LengthAwarePaginator(
                $items,
                $ranked->count(),
                12,
                $page,
                ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()]
            );
        } else {
            $jobs = $query->latest()->paginate(12)->withQueryString();
            $jobs->getCollection()->transform(fn ($job) => [
                'job' => $job,
                'score' => $match->score($c, $job),
                'applied' => in_array($job->id, $appliedJobIds, true),
                'saved' => in_array($job->id, $savedJobIds, true),
            ]);
        }

        $locations = JobPost::open()->distinct()->pluck('location');
        $districts = config('jobsphere.districts');
        $types = ['Full-time', 'Part-time', 'Contract', 'Internship', 'Remote'];
        $categories = ['Software Development','Web Development','Mobile Development','Frontend Development','Backend Development','Full Stack Development','DevOps','Data Science','Data Engineering','Data Analysis','Machine Learning','AI & ML','Cybersecurity','Cloud Computing','Database Administration','Network Engineering','Quality Assurance','UI/UX Design','Graphic Design','Product Design','Product Management','Project Management','Marketing','Digital Marketing','Content Marketing','SEO','Social Media Marketing','Sales','Business Development','Account Management','Human Resources','Recruitment','Finance','Accounting','Investment','Business Analysis','Operations','Supply Chain','Logistics','Customer Support','Customer Success','Healthcare','Medical','Nursing','Pharmacy','Biotechnology','Research','Science','Engineering','Mechanical Engineering','Electrical Engineering','Civil Engineering','Chemical Engineering','Architecture','Construction','Real Estate','Education','Teaching','Training','Legal','Law','Compliance','Administration','Office Management','Executive','Hospitality','Tourism','Travel','Food & Beverage','Retail','E-commerce','Transportation','Automotive','Aviation','Maritime','Agriculture','Manufacturing','Media','Journalism','Publishing','Broadcasting','Film','Video Production','Animation','Music','Performing Arts','Sports','Fitness','Wellness','Beauty','Fashion','Non-profit','Government','Public Relations','Communications','Writing','Editing','Translation','Language','Religion','Other'];

        return view('candidate.jobs.index', compact(
            'jobs', 'q', 'location', 'type', 'category', 'sort',
            'locations', 'districts', 'types', 'categories'
        ));
    }

    public function show(Request $request, JobPost $job, MatchScoreService $match)
    {
        $c = $request->user();
        $job->load(['recruiter', 'applications' => fn ($q) => $q->where('candidate_id', $c->id)]);

        $applied = $job->applications->isNotEmpty();
        $saved   = $job->savedBy()->where('user_id', $c->id)->exists();
        $score   = $match->score($c, $job);

        return view('candidate.jobs.show', compact('job', 'applied', 'saved', 'score'));
    }

    public function report(Request $request, JobPost $job)
    {
        $c = $request->user();

        $v = $request->validate([
            'reason' => 'required|in:asked_for_money,fake_company,wrong_info,other',
            'note'   => 'nullable|string|max:1000',
        ]);

        JobReport::updateOrCreate(
            ['job_post_id' => $job->id, 'user_id' => $c->id],
            ['reason' => $v['reason'], 'note' => $v['note'] ?? null, 'status' => 'pending']
        );

        // Auto-escalate if report threshold reached
        $reportCount = JobReport::where('job_post_id', $job->id)
            ->where('status', 'pending')
            ->count();

        $threshold = config('fakejob.report_threshold', 3);
        if ($reportCount === $threshold) {
            $recruiter = $job->recruiter;
            $recruiterUser = $recruiter
                ? User::where('email', $recruiter->email)->first()
                : null;

            if ($recruiterUser) {
                Notification::create([
                    'user_id' => $recruiterUser->id,
                    'type'    => 'job_reported',
                    'title'   => 'Multiple job reports received',
                    'body'    => "Your job \"{$job->title}\" has received multiple candidate reports. Please review your post.",
                    'data'    => ['job_id' => $job->id, 'report_count' => $reportCount],
                ]);
            }
        }

        return back()->with('status', 'Thank you. Your report has been submitted.');
    }
}