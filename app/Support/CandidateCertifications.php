<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CandidateCertifications
{
    public static function forEditing(User $candidate): array
    {
        $entries = $candidate->certification_entries ?? [];
        if ($entries !== []) {
            return array_values(array_filter($entries, 'is_array'));
        }

        return collect(preg_split('/\r\n|\r|\n/', (string) $candidate->certifications))
            ->map(fn ($name) => trim($name))
            ->filter()
            ->map(fn (string $name) => [
                'id' => (string) Str::uuid(),
                'type' => self::legacyType($name),
                'name' => $name,
                'organization' => '',
                'year' => '',
                'credential_url' => '',
                'credential_id' => '',
                'currently_pursuing' => false,
                'certificate_path' => null,
            ])
            ->values()
            ->all();
    }

    public static function forDisplay(User $candidate): Collection
    {
        $types = config('jobsphere.certification_types', []);

        return collect(self::forEditing($candidate))
            ->map(function (array $entry) use ($types) {
                $type = $entry['type'] ?? 'certification';
                $path = $entry['certificate_path'] ?? null;

                $entry['type_label'] = $types[$type] ?? 'Certification';
                $entry['certificate_url'] = $path ? Storage::disk('public')->url($path) : null;
                $entry['display_details'] = collect([
                    $entry['organization'] ?? null,
                    $entry['year'] ?? null,
                    ! empty($entry['currently_pursuing']) ? 'Currently pursuing' : null,
                ])->filter()->implode(' · ');

                return $entry;
            })
            ->values();
    }

    private static function legacyType(string $name): string
    {
        if (preg_match('/\b(?:1st|2nd|3rd|winner|award|place)\b/i', $name)) {
            return 'award';
        }

        return stripos($name, 'hackathon') !== false ? 'hackathon' : 'training';
    }
}
