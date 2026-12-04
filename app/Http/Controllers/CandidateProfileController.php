<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Requests\CandidateProfileRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class CandidateProfileController extends Controller
{
    public function edit(Request $request)
    {
        $c = $request->user();
        $completeness = $this->completeness($c);

        return view('candidate.profile.edit', compact('c', 'completeness'));
    }

    public function update(CandidateProfileRequest $request)
    {
        $c = $request->user();
        $v = $request->validated();

        $skillsSubmitted = $request->boolean('skills_present') || array_key_exists('skills', $v);
        $v['skills'] = collect($skillsSubmitted ? ($v['skills'] ?? []) : ($c->skills ?? []))
            ->flatMap(fn ($skill) => preg_split('/,/', (string) $skill))
            ->map(fn ($skill) => trim($skill))
            ->filter()
            ->unique(fn ($skill) => mb_strtolower($skill))
            ->take(30)
            ->values()
            ->all();

        // faka row baad dao
        $v['experiences'] = collect($v['experiences'] ?? [])
            ->filter(fn ($e) => filled($e['company'] ?? null) || filled($e['title'] ?? null))
            ->values()->all();

        $v['projects'] = collect($v['projects'] ?? [])
            ->filter(fn ($p) => filled($p['title'] ?? null))
            ->values()->all();

        $v['educations'] = collect($v['educations'] ?? [])
            ->filter(fn ($e) => filled($e['degree'] ?? null) || filled($e['institution'] ?? null))
            ->values()->all();

        $v['awards'] = collect($v['awards'] ?? [])
            ->filter(fn ($a) => filled($a['title'] ?? null) || filled($a['organization'] ?? null))
            ->map(fn ($a) => [
                'title'       => trim($a['title'] ?? ''),
                'organization'=> trim($a['organization'] ?? ''),
                'year'        => $a['year'] ?? null,
                'description' => trim($a['description'] ?? ''),
                'proof_url'   => $a['proof_url'] ?? null,
            ])
            ->values()->all();

        // Photo upload / remove
        if ($request->boolean('remove_photo') && $c->photo) {
            Storage::disk('public')->delete($c->photo);
            $v['photo'] = null;
        }

        if ($request->hasFile('photo')) {
            if ($c->photo) {
                Storage::disk('public')->delete($c->photo);
            }
            $v['photo'] = $request->file('photo')->store('candidates', 'public');
        }

        unset($v['remove_photo']);

        $c->update([
            'name'       => $v['name'],
            'email'      => $v['email'],
            'phone'      => $v['phone'] ?? null,
            'category'   => $v['category'] ?? null,
            'degree'     => $v['degree'] ?? null,
            'institution'=> $v['institution'] ?? null,
            'major'      => $v['major'] ?? null,
            'grad_year'  => $v['grad_year'] ?? null,
            'cgpa'       => $v['cgpa'] ?? null,
            'cgpa_scale' => $v['cgpa_scale'] ?? null,
            'summary'        => $v['summary'] ?? null,
            'location'       => $v['location'] ?? null,
            'linkedin'       => $v['linkedin'] ?? null,
            'github'         => $v['github'] ?? null,
            'portfolio'      => $v['portfolio'] ?? null,
            'languages'      => $v['languages'] ?? null,
            'certs'          => $v['certs'],
            'skills'         => $v['skills'],
            'experiences'    => $v['experiences'],
            'projects'       => $v['projects'],
            'educations'     => $v['educations'],
            'awards'         => $v['awards'],
            'photo'          => $v['photo'] ?? $c->photo,
        ]);

        return back()->with('success', 'Profile updated.');
    }

    public function cv(Request $request)
    {
        $c = $request->user()->load(['applications.job.recruiter']);
        $completeness = $this->completeness($c);

        $template = $request->query('template', $c->cv_template ?: 'classic');
        if (! in_array($template, ['classic', 'modern', 'europass'], true)) {
            $template = 'classic';
        }
        if ($c->cv_template !== $template) {
            $c->update(['cv_template' => $template]);
        }

        return view('candidate.profile.cv', compact('c', 'completeness', 'template'));
    }

    public function password(Request $request)
    {
        $c = $request->user();
        return view('candidate.profile.password', compact('c'));
    }

    public function passwordUpdate(Request $request)
    {
        $c = $request->user();

        $request->validate([
            'current_password' => ['required', function ($attr, $val, $fail) use ($c) {
                if (! Hash::check($val, $c->password)) {
                    $fail('Current password is incorrect.');
                }
            }],
            'password'         => ['required', 'string', 'min:8', 'max:255', 'confirmed', 'different:current_password'],
        ]);

        $c->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Password changed successfully.');
    }

    private function completeness(User $c): int
    {
        $fields = [
            'name', 'email', 'phone', 'category', 'experience',
            'degree', 'institution', 'major', 'grad_year', 'cgpa',
            'summary', 'location', 'skills', 'languages',
            'linkedin', 'github', 'portfolio',
        ];
        $filled = 0;
        foreach ($fields as $f) {
            $val = $c->{$f};
            if ($val !== null && $val !== '' && $val !== false) {
                $filled++;
            }
        }
        return (int) round(($filled / count($fields)) * 100);
    }
}