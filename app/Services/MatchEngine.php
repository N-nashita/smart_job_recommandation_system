<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Hybrid matching: asks the Python service (embeddings + skill overlap).
 * If the service is down, falls back to a local PHP calculation so nothing breaks.
 * Returns ['total','semantic','skills','experience','location'] as 0-100 ints.
 */
class MatchEngine
{
    public function breakdown($c, $job): array
    {
        $payload = [
            'candidate'       => ['text' => $this->candidateText($c), 'skills' => $this->arr($c->skills), 'location' => (string) ($c->location ?? '')],
            'job'             => ['text' => trim($job->title.' '.$job->description.' '.implode(' ', $this->arr($job->skills))), 'skills' => $this->arr($job->skills), 'location' => (string) $job->location],
            'candidate_years' => $this->years($c),
            'job_years'       => $this->jobYears($job),
            'remote'          => stripos((string) $job->location, 'remote') !== false || stripos((string) ($job->type ?? ''), 'remote') !== false,
        ];

        if ($url = config('services.matcher.url')) {
            try {
                $r = Http::timeout(3)->post(rtrim($url, '/').'/match', $payload);
                if ($r->ok()) return $r->json();
            } catch (\Throwable $e) {
                Log::warning('Matcher service down, using local fallback: '.$e->getMessage());
            }
        }
        return $this->local($payload);
    }

    /** Same idea without ML: skill overlap + word overlap. */
    private function local(array $p): array
    {
        $norm = fn ($a) => array_values(array_unique(array_map(fn ($s) => strtolower(trim($s)), array_filter($a))));
        $js = $norm($p['job']['skills']); $cs = $norm($p['candidate']['skills']);
        $sk = $js ? count(array_intersect($js, $cs)) / count($js) : 0.7;

        $w = fn ($t) => array_unique(str_word_count(strtolower($t), 1));
        $a = $w($p['candidate']['text']); $b = $w($p['job']['text']);
        $sem = ($a && $b) ? count(array_intersect($a, $b)) / max(1, min(count($a), count($b))) : 0;

        $need = $p['job_years'];
        $ex = (!$need) ? 0.8 : min(1, $p['candidate_years'] / $need);
        $cl = strtolower($p['candidate']['location']); $jl = strtolower($p['job']['location']);
        $lo = $p['remote'] ? 1 : (($cl && $jl) ? ((str_contains($jl, $cl) || str_contains($cl, $jl)) ? 1 : 0.35) : 0.5);

        $t = 0.45 * min(1, $sem) + 0.35 * $sk + 0.10 * $ex + 0.10 * $lo;
        $pc = fn ($x) => (int) round(max(0, min(1, $x)) * 100);
        return ['total' => $pc($t), 'semantic' => $pc($sem), 'skills' => $pc($sk), 'experience' => $pc($ex), 'location' => $pc($lo)];
    }

    /** Skills can be ["PHP","Laravel"], [{"name":"PHP"}], JSON string or "PHP, Laravel". */
    private function arr($v): array
    {
        if (is_string($v)) $v = json_decode($v, true) ?: preg_split('/\s*,\s*/', $v);
        $out = [];
        foreach ((array) $v as $i) {
            if (is_array($i)) $i = $i['name'] ?? $i['skill'] ?? $i['title'] ?? '';
            if (is_scalar($i) && trim((string) $i) !== '') $out[] = trim((string) $i);
        }
        return $out;
    }

    /** Pick the first non-empty scalar key from an array row. */
    private function pick($row, array $keys): string
    {
        if (!is_array($row)) return is_scalar($row) ? (string) $row : '';
        foreach ($keys as $k) {
            if (isset($row[$k]) && is_scalar($row[$k]) && trim((string) $row[$k]) !== '') return trim((string) $row[$k]);
        }
        return '';
    }

    private function candidateText($c): string
    {
        $parts = [$c->category ?? '', $c->summary ?? '', $c->degree ?? '', $c->major ?? '', implode(' ', $this->arr($c->skills))];

        foreach ((array) ($c->experiences ?? []) as $e) {
            $parts[] = $this->pick($e, ['title', 'role', 'position']).' '.$this->pick($e, ['company', 'organization']).' '.$this->pick($e, ['description', 'details']);
        }
        foreach ((array) ($c->projects ?? []) as $p) {
            $tech = is_array($p['tech'] ?? null) ? implode(' ', $p['tech']) : $this->pick($p, ['tech', 'technologies', 'stack']);
            $parts[] = $this->pick($p, ['title', 'name']).' '.$this->pick($p, ['description']).' '.$tech;
        }
        foreach ((array) ($c->educations ?? []) as $ed) {
            $parts[] = $this->pick($ed, ['degree']).' '.$this->pick($ed, ['major', 'field']);
        }
        foreach ((array) ($c->certification_entries ?? []) as $ce) {
            $parts[] = $this->pick($ce, ['name', 'title']);
        }

        return trim(preg_replace('/\s+/', ' ', implode(' ', array_filter(array_map('trim', $parts)))));
    }

    /** Total years from experiences[].start/end; falls back to the `experience` column. */
    private function years($c): float
    {
        $total = 0.0;

        foreach ((array) ($c->experiences ?? []) as $e) {
            $start = $this->pick($e, ['start', 'start_date', 'from']);
            if ($start === '') continue;
            $end = strtolower($this->pick($e, ['end', 'end_date', 'to']));
            $ongoing = !empty($e['current']) || $end === '' || in_array($end, ['present', 'current', 'now'], true);

            try {
                $s  = Carbon::parse($start);
                $en = $ongoing ? now() : Carbon::parse($end);
                if ($en->greaterThan($s)) $total += $s->diffInDays($en) / 365.25;
            } catch (\Throwable $ex) {
                // plain year like "2021"
                $sy = (int) substr($start, 0, 4);
                $ey = $ongoing ? (int) date('Y') : (int) substr($end, 0, 4);
                if ($sy > 1980 && $ey >= $sy) $total += $ey - $sy;
            }
        }

        // fallback: scalar `experience` column ("2", "2 years", "1.5")
        if ($total <= 0 && isset($c->experience) && $c->experience !== '') {
            if (preg_match('/\d+(\.\d+)?/', (string) $c->experience, $m)) $total = (float) $m[0];
        }

        return round(min($total, 50), 1);
    }

    private function jobYears($job): ?float
    {
        $t = ($job->experience ?? '').' '.$job->description;
        return preg_match('/(\d+)\s*\+?\s*(?:years|yrs)/i', $t, $m) ? (float) $m[1] : null;
    }
}