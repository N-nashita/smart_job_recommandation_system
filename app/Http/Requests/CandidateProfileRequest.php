<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CandidateProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $skills = $this->input('skills');
        if (is_string($skills)) {
            $this->merge([
                'skills' => collect(explode(',', $skills))
                    ->map(fn ($skill) => trim($skill))
                    ->filter()
                    ->values()
                    ->all(),
            ]);
        }

        $degreeScale = static function (?string $degree): string {
            return in_array($degree, ['SSC / Dakhil', 'HSC / Alim'], true) ? '5' : '4';
        };

        $this->merge(['cgpa_scale' => $degreeScale($this->input('degree'))]);

        $educations = $this->input('educations', []);
        if (! is_array($educations)) {
            $educations = [];
        }
        foreach ($educations as $index => $education) {
            if (! is_array($education)) {
                continue;
            }
            $degree = $education['degree'] ?? null;
            $educations[$index]['scale'] = $degreeScale(is_string($degree) ? $degree : null);
        }
        $this->merge(['educations' => $educations]);
    }

    public function authorize(): bool
    {
        return $this->user()?->isCandidate() ?? false;
    }

    public function rules(): array
    {
        return [
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'max:255', 'unique:users,email,'.$this->user()->id],
            'phone'      => ['nullable', 'string', 'max:20', 'unique:users,phone,'.$this->user()->id],
            'category'   => ['nullable', 'string', 'max:255'],
            'degree'     => ['nullable', 'string', 'max:50'],
            'institution'=> ['nullable', 'string', 'max:255'],
            'major'      => ['nullable', 'string', 'max:255'],
            'grad_year'  => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'cgpa'       => ['nullable', 'numeric', 'min:0', 'max:9.99', 'lte:cgpa_scale'],
            'cgpa_scale' => ['nullable', 'numeric', 'min:0.01', 'max:9.99'],

            // CV fields
            'summary'        => ['nullable', 'string', 'max:1000'],
            'location'       => ['nullable', 'string', 'max:150'],
            'linkedin'       => ['nullable', 'url', 'max:255'],
            'github'         => ['nullable', 'url', 'max:255'],
            'portfolio'      => ['nullable', 'url', 'max:255'],
            'languages'      => ['nullable', 'string', 'max:200'],
            'certifications' => ['nullable', 'string', 'max:1000'],
            'skills_present' => ['nullable', 'boolean'],
            'skills'         => ['nullable', 'array', 'max:30'],
            'skills.*'       => ['required', 'string', 'max:100'],

            'experiences'               => ['nullable', 'array', 'max:10'],
            'experiences.*.company'     => ['nullable', 'string', 'max:120'],
            'experiences.*.title'       => ['nullable', 'string', 'max:120'],
            'experiences.*.start'       => ['nullable', 'string', 'max:30'],
            'experiences.*.end'         => ['nullable', 'string', 'max:30'],
            'experiences.*.description' => ['nullable', 'string', 'max:600'],

            'projects'                  => ['nullable', 'array', 'max:10'],
            'projects.*.title'          => ['nullable', 'string', 'max:120'],
            'projects.*.link'           => ['nullable', 'string', 'max:255', 'starts_with:http://,https://'],
            'projects.*.description'    => ['nullable', 'string', 'max:600'],

            'educations'               => ['nullable', 'array', 'max:10'],
            'educations.*.degree'      => ['nullable', 'string', 'max:120'],
            'educations.*.institution' => ['nullable', 'string', 'max:150'],
            'educations.*.major'       => ['nullable', 'string', 'max:120'],
            'educations.*.year'        => ['nullable', 'string', 'max:20'],
            'educations.*.result'      => ['nullable', 'numeric', 'min:0', 'max:9.99', 'lte:educations.*.scale'],
            'educations.*.scale'       => ['nullable', 'numeric', 'min:0.01', 'max:9.99'],

            'awards'                  => ['nullable', 'array', 'max:20'],
            'awards.*.title'          => ['required', 'string', 'max:255'],
            'awards.*.organization'   => ['required', 'string', 'max:255'],
            'awards.*.year'           => ['required', 'integer', 'min:1900', 'max:2100'],
            'awards.*.description'    => ['nullable', 'string', 'max:200'],
            'awards.*.proof_url'      => ['nullable', 'url', 'starts_with:http://,https://', 'max:255'],

            'photo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }
}