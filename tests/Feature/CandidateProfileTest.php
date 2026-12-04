<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CandidateProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_editor_shows_default_avatar_when_no_photo_is_uploaded(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate']);

        $this->actingAs($candidate)
            ->get(route('candidate.profile.edit'))
            ->assertOk()
            ->assertSee('Default profile avatar')
            ->assertSee('/images/default-avatar.svg', false)
            ->assertSee('id="skill-chip-input"', false)
            ->assertSee('id="add-certification"', false)
            ->assertSee('<select name="location">', false)
            ->assertSee('value="Dhaka"', false)
            ->assertSee('<input id="current-institution" name="institution" type="text"', false)
            ->assertSee('value="Panchagarh"', false);

        $this->assertFileExists(public_path('images/default-avatar.svg'));
        $this->assertCount(64, config('jobsphere.districts'));
    }

    public function test_uploaded_photo_url_is_relative_to_the_current_host(): void
    {
        $candidate = User::factory()->create([
            'role' => 'candidate',
            'photo' => 'candidates/profile.jpg',
        ]);

        $this->assertSame('/storage/candidates/profile.jpg', $candidate->photo_url);
    }

    public function test_modern_cv_uses_the_default_avatar_when_no_photo_is_uploaded(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate']);

        $this->actingAs($candidate)
            ->get(route('candidate.profile.cv', ['template' => 'modern']))
            ->assertOk()
            ->assertSee('mo-layout', false)
            ->assertSee('mo-sidebar', false)
            ->assertSee('src="/images/default-avatar-modern.svg"', false)
            ->assertSee('alt="Default profile avatar"', false);
    }

    public function test_classic_cv_uses_the_default_avatar_when_no_photo_is_uploaded(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate']);

        $this->actingAs($candidate)
            ->get(route('candidate.profile.cv', ['template' => 'classic']))
            ->assertOk()
            ->assertSee('src="/images/default-avatar.svg"', false)
            ->assertSee('alt="Default profile avatar"', false);
    }

    public function test_candidate_sidebar_shows_the_signed_in_users_name_and_email(): void
    {
        $candidate = User::factory()->create([
            'role' => 'candidate',
            'name' => 'Candidate Sidebar Test',
        ]);

        $response = $this->actingAs($candidate)
            ->get(route('candidate.profile.edit'))
            ->assertOk()
            ->assertSee('id="cand-logout"', false)
            ->assertSee('class="co"', false)
            ->assertSee('class="topbar-page-actions"', false)
            ->assertDontSee('aria-label="Open account menu"', false)
            ->assertDontSee('class="av-head-btn"', false)
            ->assertDontSee('>CS</div>', false)
            ->assertSeeText($candidate->name)
            ->assertSeeText($candidate->email);

        $this->assertLessThan(
            strpos($response->getContent(), 'class="co"'),
            strpos($response->getContent(), 'id="cand-logout"')
        );

        $this->get(route('candidate.jobs'))
            ->assertOk()
            ->assertDontSee('href="#i-pin"/></svg> Edit profile', false);

        $this->get(route('candidate.dashboard'))
            ->assertOk()
            ->assertDontSee('href="#i-pin"/></svg> Edit profile', false);
    }

    public function test_profile_normalizes_skill_values_from_the_tag_input(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate']);

        $this->actingAs($candidate)
            ->patch(route('candidate.profile.update'), [
                'name' => $candidate->name,
                'email' => $candidate->email,
                'skills_present' => '1',
                'skills' => 'PHP, Laravel, php',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(['PHP', 'Laravel'], $candidate->fresh()->skills);
    }

    public function test_legacy_hackathon_achievement_is_prepared_as_an_award(): void
    {
        $candidate = User::factory()->create([
            'role' => 'candidate',
            'certifications' => "1st in Hackathon\nLaravel Bootcamp",
        ]);

        $entries = \App\Support\CandidateCertifications::forEditing($candidate);

        $this->assertSame('award', $entries[0]['type']);
        $this->assertSame('1st in Hackathon', $entries[0]['name']);
        $this->assertSame('training', $entries[1]['type']);
    }

    public function test_profile_editor_renders_existing_certification_entries(): void
    {
        $candidate = User::factory()->create([
            'role' => 'candidate',
            'certification_entries' => [[
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'type' => 'training',
                'name' => 'Laravel Bootcamp',
                'organization' => 'JobSphere Academy',
                'year' => '2025',
                'credential_url' => '',
                'credential_id' => '',
                'currently_pursuing' => false,
                'certificate_path' => null,
            ]],
        ]);

        $this->actingAs($candidate)
            ->get(route('candidate.profile.edit'))
            ->assertOk()
            ->assertSee('Laravel Bootcamp')
            ->assertSee('JobSphere Academy');
    }

    public function test_profile_saves_certification_details_and_manages_uploaded_certificate_files(): void
    {
        Storage::fake('public');
        $candidate = User::factory()->create(['role' => 'candidate']);
        $file = UploadedFile::fake()->create('hackathon-award.pdf', 100, 'application/pdf');
        $entry = [
            'type' => 'award',
            'name' => '1st in Hackathon',
            'organization' => 'University Tech Club',
            'year' => '2025',
            'credential_url' => 'https://example.com/award',
            'credential_id' => 'AWARD-001',
            'currently_pursuing' => '1',
            'certificate_file' => $file,
        ];

        $this->actingAs($candidate)
            ->patch(route('candidate.profile.update'), [
                'name' => $candidate->name,
                'email' => $candidate->email,
                'certification_entries_present' => '1',
                'certification_entries' => [$entry],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $candidate->refresh();
        $savedEntry = $candidate->certification_entries[0];
        $this->assertSame('award', $savedEntry['type']);
        $this->assertSame('University Tech Club', $savedEntry['organization']);
        $this->assertSame('2025', (string) $savedEntry['year']);
        $this->assertTrue($savedEntry['currently_pursuing']);
        $this->assertNull($candidate->certifications);
        Storage::disk('public')->assertExists($savedEntry['certificate_path']);

        foreach (['classic', 'modern', 'europass'] as $template) {
            $this->get(route('candidate.profile.cv', ['template' => $template]))
                ->assertOk()
                ->assertSee('1st in Hackathon')
                ->assertSee('Award')
                ->assertSee('University Tech Club')
                ->assertSee('Credential ID: AWARD-001')
                ->assertSee('View certificate');
        }

        $this->patch(route('candidate.profile.update'), [
            'name' => $candidate->name,
            'email' => $candidate->email,
            'certification_entries_present' => '1',
            'certification_entries' => [[
                'id' => $savedEntry['id'],
                'type' => 'award',
                'name' => '1st in Hackathon',
                'organization' => 'University Tech Club',
                'year' => '2025',
                'credential_id' => 'AWARD-001',
                'remove_certificate_file' => '1',
            ]],
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertNull($candidate->fresh()->certification_entries[0]['certificate_path']);
        Storage::disk('public')->assertMissing($savedEntry['certificate_path']);
    }

    public function test_profile_requires_a_name_when_certification_details_are_entered(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate']);

        $this->actingAs($candidate)
            ->from(route('candidate.profile.edit'))
            ->patch(route('candidate.profile.update'), [
                'name' => $candidate->name,
                'email' => $candidate->email,
                'certification_entries_present' => '1',
                'certification_entries' => [[
                    'type' => 'training',
                    'organization' => 'Training provider',
                ]],
            ])
            ->assertSessionHasErrors('certification_entries.0.name');
    }

    public function test_profile_editor_preserves_existing_manual_institution_values(): void
    {
        $candidate = User::factory()->create([
            'role' => 'candidate',
            'institution' => 'Local College',
        ]);

        $this->actingAs($candidate)
            ->get(route('candidate.profile.edit'))
            ->assertOk()
            ->assertSee('value="Local College"', false);
    }

    public function test_profile_result_heading_matches_the_selected_qualification(): void
    {
        $candidate = User::factory()->create([
            'role' => 'candidate',
            'degree' => null,
            'cgpa_scale' => '4',
        ]);

        $this->actingAs($candidate)
            ->get(route('candidate.profile.edit'))
            ->assertOk()
            ->assertSee('GPA / CGPA (out of 4.00)');

        $candidate->update([
            'degree' => 'HSC / Alim',
            'cgpa_scale' => '5',
        ]);

        $this->get(route('candidate.profile.edit'))
            ->assertOk()
            ->assertSee('GPA (out of 5.00)');

        $candidate->update([
            'degree' => "Bachelor's",
            'cgpa_scale' => '4',
        ]);

        $this->get(route('candidate.profile.edit'))
            ->assertOk()
            ->assertSee('CGPA (out of 4.00)');
    }

    public function test_cv_result_labels_use_gpa_for_hsc_and_cgpa_for_university_qualifications(): void
    {
        $candidate = User::factory()->create([
            'role' => 'candidate',
            'degree' => "Bachelor's",
            'cgpa' => '3.50',
            'cgpa_scale' => '4',
            'educations' => [[
                'degree' => 'HSC / Alim',
                'result' => '4.50',
                'scale' => '5',
            ]],
        ]);

        $this->actingAs($candidate)
            ->get(route('candidate.profile.cv'))
            ->assertOk()
            ->assertSee('CGPA: 3.50 / 4.00')
            ->assertSee('GPA: 4.50 / 5');

        $candidate = User::factory()->create([
            'role' => 'candidate',
            'degree' => 'Other',
            'cgpa' => '3.25',
            'cgpa_scale' => '4',
        ]);

        $this->actingAs($candidate)
            ->get(route('candidate.profile.cv'))
            ->assertOk()
            ->assertSee('GPA / CGPA: 3.25 / 4.00');
    }

    public function test_profile_saves_a_gpa_scale_for_each_education_entry(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate']);

        $this->actingAs($candidate)
            ->patch(route('candidate.profile.update'), [
                'name' => $candidate->name,
                'email' => $candidate->email,
                'degree' => "Bachelor's",
                'institution' => 'Example University',
                'major' => 'Computer Science',
                'cgpa' => '3.75',
                'cgpa_scale' => '5',
                'educations' => [[
                    'degree' => 'HSC / Alim',
                    'institution' => 'Example College',
                    'major' => 'Science',
                    'year' => '2020',
                    'result' => '4.50',
                    'scale' => '4',
                ]],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $candidate->refresh();
        $this->assertSame('4.00', $candidate->cgpa_scale);
        $this->assertSame('3.75', $candidate->cgpa);
        $this->assertSame('5', $candidate->educations[0]['scale']);
        $this->assertSame('4.50', $candidate->educations[0]['result']);
    }

    public function test_profile_rejects_a_result_above_automatic_degree_scale(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate']);

        $this->actingAs($candidate)
            ->from(route('candidate.profile.edit'))
            ->patch(route('candidate.profile.update'), [
                'name' => $candidate->name,
                'email' => $candidate->email,
                'degree' => "Bachelor's",
                'cgpa' => '4.20',
                'cgpa_scale' => '5',
            ])
            ->assertSessionHasErrors('cgpa');
    }

    public function test_profile_rejects_previous_result_above_automatic_degree_scale(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate']);

        $this->actingAs($candidate)
            ->from(route('candidate.profile.edit'))
            ->patch(route('candidate.profile.update'), [
                'name' => $candidate->name,
                'email' => $candidate->email,
                'educations' => [[
                    'degree' => 'HSC / Alim',
                    'result' => '5.10',
                    'scale' => '4',
                ]],
            ])
            ->assertSessionHasErrors('educations.0.result');
    }
}
