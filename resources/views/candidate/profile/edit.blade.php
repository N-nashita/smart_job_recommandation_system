@extends('layouts.candidate')

@section('title', 'Profile — JobSphere')

@section('page-eyebrow', 'Candidate portal')
@section('page-title', 'Profile')
@section('page-sub', 'Edit your profile details. Your CV is generated from this information.')

@section('page-actions')
    <a href="{{ route('candidate.dashboard') }}" class="btn ghost sm">
        <svg class="ic"><use href="#i-arrow-r"/></svg> Back to dashboard
    </a>
    <a href="{{ route('candidate.profile.cv') }}" class="btn primary">
        <svg class="ic"><use href="#i-file"/></svg> Generate CV
    </a>
@endsection

@php
    $skillValues = old('skills_present') !== null ? old('skills', []) : ($c->skills ?? []);
    if (is_string($skillValues)) {
        $skillValues = preg_split('/,/', $skillValues);
    }
    $skillEntries = collect(is_array($skillValues) ? $skillValues : [])
        ->map(fn ($skill) => trim((string) $skill))
        ->filter()
        ->unique(fn ($skill) => mb_strtolower($skill))
        ->values()
        ->all();
@endphp

@section('main')
<!-- Completeness bar -->
<div class="glass card reveal comp-card">
    <div class="card-head comp-head">
        <div>
            <h3 style="margin:0; font-size:1rem; font-weight:700; font-family:var(--head); text-transform:uppercase; letter-spacing:.08em; color:var(--accent-deep)">Profile completeness</h3>
            <p class="sub" style="margin-top:6px; font-size:0.82rem">Fill in your details to improve job matches and CV quality.</p>
        </div>
        <div class="tp-actions">
            <b class="comp-pct">{{ $completeness }}%</b>
        </div>
    </div>
    <div class="score-fill" style="margin-top:14px"><span style="width:{{ $completeness }}%"></span></div>
    <p class="sub" style="margin-top:8px; font-size:0.82rem; color:var(--ink)">
        {{ $completeness === 100 ? 'Complete!' : 'Keep going — a complete profile gets more visibility.' }}
    </p>
</div>
@if (session('success'))
    <div class="glass reveal" style="background:var(--mint); border-color:transparent; color:var(--accent-deep); padding:12px 16px; border-radius:14px; margin-bottom:16px">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="glass reveal" style="background:#fdecea; border-color:transparent; color:var(--accent-deep); padding:12px 16px; border-radius:14px; margin-bottom:16px">
        <ul style="margin:0; padding-left:18px; font-size:0.88rem">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Profile form -->
<section class="glass card reveal">
    <form method="POST" action="{{ route('candidate.profile.update') }}" enctype="multipart/form-data">
        @csrf @method('PATCH')

        {{-- Section 1: Personal info --}}
        <div style="padding:22px 22px 0; border-bottom:1px solid var(--line);">
            <h3 style="font-size:1.1rem; font-weight:700; font-family:var(--head); text-transform:uppercase; letter-spacing:.08em; color:var(--accent-deep); margin-bottom:16px">Personal information</h3>
            <div class="pf-photo">
                <div class="pf-photo-box">
                    <img id="photo-img"
                         alt="{{ $c->photo_url ? 'Profile photo' : 'Default profile avatar' }}"
                         src="{{ $c->photo_url ?: '/images/default-avatar.svg' }}">
                </div>
                <div style="min-width:0; flex:1">
                    <label class="input-label">Profile photo <small>(JPG, PNG or WEBP, max 2MB)</small></label>
                    <input type="file" name="photo" id="photo-input" accept="image/png,image/jpeg,image/webp">
                    @error('photo') <span class="msg-err">{{ $message }}</span> @enderror
                    @if ($c->photo)
                        <label style="display:inline-flex; align-items:center; gap:8px; margin-top:10px; font-size:.84rem; color:var(--muted); cursor:pointer">
                            <input type="checkbox" name="remove_photo" value="1" style="width:16px; height:16px; padding:0; accent-color:var(--accent-deep)">
                            Remove current photo
                        </label>
                    @endif
                </div>
            </div>
            <div class="tools row" style="gap:12px; flex-wrap:wrap">
                <div class="f {{ $errors->has('name') ? 'err' : '' }}" style="flex:1 1 260px; min-width:220px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label">Full name <span style="color:var(--accent-deep)">*</span></label>
                    <input name="name" type="text" value="{{ old('name', $c->name) }}" required>
                    @error('name') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
                <div class="f {{ $errors->has('email') ? 'err' : '' }}" style="flex:1 1 260px; min-width:220px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label">Email <span style="color:var(--accent-deep)">*</span></label>
                    <input name="email" type="email" value="{{ old('email', $c->email) }}" required>
                    @error('email') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
                <div class="f {{ $errors->has('phone') ? 'err' : '' }}" style="flex:1 1 220px; min-width:200px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label">Phone</label>
                    <input name="phone" type="tel" value="{{ old('phone', $c->phone) }}" placeholder="+880 1xxx xxxxxx">
                    @error('phone') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
                <div class="f {{ $errors->has('location') ? 'err' : '' }}" style="flex:1 1 220px; min-width:200px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label">Location</label>
                    @php
                        $districts = config('jobsphere.districts', []);
                        $profileLocation = old('location', $c->location);
                    @endphp
                    <select name="location">
                        <option value="">Select your district</option>
                        @if (filled($profileLocation) && !in_array($profileLocation, $districts, true))
                            <option value="{{ $profileLocation }}" selected>Current location: {{ $profileLocation }}</option>
                        @endif
                        @foreach ($districts as $district)
                            <option value="{{ $district }}" {{ $profileLocation === $district ? 'selected' : '' }}>{{ $district }}</option>
                        @endforeach
                    </select>
                    @error('location') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
                <div class="f {{ $errors->has('languages') ? 'err' : '' }}" style="flex:1 1 220px; min-width:200px; display:flex; flex-direction:column; gap:8px">
                    
                    <label class="input-label">Languages<small style="color:var(--muted); font-weight:400; margin-left:6px">(separate with commas)</small></label>
                    <input name="languages" type="text" value="{{ old('languages', $c->languages) }}" placeholder="e.g. Bangla, English">
                    @error('languages') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        @php
            $currentDegree = old('degree', $c->degree);
            $degreeOptions = config('jobsphere.degrees', []);
            $currentDegreeType = in_array($currentDegree, $degreeOptions, true) && $currentDegree !== 'Other'
                ? $currentDegree
                : ($currentDegree ? 'Other' : '');
            $currentCustomDegree = $currentDegreeType === 'Other' && $currentDegree !== 'Other' ? $currentDegree : '';
            $currentScale = in_array($currentDegreeType, ['SSC / Dakhil', 'HSC / Alim'], true) ? 5 : 4;
            $currentResultName = in_array($currentDegreeType, ['SSC / Dakhil', 'HSC / Alim'], true)
                ? 'GPA'
                : (in_array($currentDegreeType, ['Diploma', "Bachelor's", "Master's", 'PhD'], true) ? 'CGPA' : 'GPA / CGPA');
            $currentInstitution = old('institution', $c->institution);
        @endphp

        {{-- Section 2: Current education --}}
        <div style="padding:22px; border-bottom:1px solid var(--line);">
            <h3 style="font-size:1.1rem; font-weight:700; font-family:var(--head); text-transform:uppercase; letter-spacing:.08em; color:var(--accent-deep); margin-bottom:16px">Current education</h3>
            <div class="tools row" style="gap:12px; flex-wrap:wrap">
                <div class="f {{ $errors->has('degree') ? 'err' : '' }}" style="flex:1 1 220px; min-width:200px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label" for="current-degree-type">Degree / qualification</label>
                    <select id="current-degree-type">
                        <option value="">Select degree</option>
                        @foreach ($degreeOptions as $option)
                            @if ($option !== 'Other')
                                <option value="{{ $option }}" {{ $currentDegreeType === $option ? 'selected' : '' }}>{{ $option }}</option>
                            @endif
                        @endforeach
                        <option value="Other" {{ $currentDegreeType === 'Other' ? 'selected' : '' }}>Other</option>
                    </select>
                    <input id="current-degree-custom" type="text" value="{{ $currentCustomDegree }}" placeholder="Enter degree / qualification" {{ $currentDegreeType === 'Other' ? '' : 'hidden' }}>
                    <input id="current-degree" type="hidden" name="degree" value="{{ $currentDegree }}">
                    @error('degree') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
                <div class="f {{ $errors->has('institution') ? 'err' : '' }}" style="flex:1 1 220px; min-width:200px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label" id="current-institution-label" for="current-institution">Institution</label>
                    <input id="current-institution" name="institution" type="text" value="{{ $currentInstitution }}" placeholder="Enter university, college or school name">
                    @error('institution') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
                <div class="f {{ $errors->has('major') ? 'err' : '' }}" style="flex:1 1 200px; min-width:180px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label" id="current-major-label" for="current-major">Major / department</label>
                    <input id="current-major" name="major" type="text" value="{{ old('major', $c->major) }}" placeholder="Enter group, major or department">
                    @error('major') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
                <div class="f {{ $errors->has('grad_year') ? 'err' : '' }}" style="flex:1 1 160px; min-width:140px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label">Grad year</label>
                    <input name="grad_year" type="number" min="1900" max="2100" value="{{ old('grad_year', $c->grad_year) }}">
                    @error('grad_year') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
                <div class="f {{ $errors->has('cgpa') ? 'err' : '' }}" style="flex:1 1 160px; min-width:140px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label" id="current-result-label" for="current-cgpa">{{ $currentResultName }} (out of {{ number_format((float) $currentScale, 2) }})</label>
                    <input id="current-scale" type="hidden" name="cgpa_scale" value="{{ $currentScale }}">
                    <input id="current-cgpa" name="cgpa" type="number" min="0" max="{{ $currentScale }}" step="0.01" value="{{ old('cgpa', $c->cgpa) }}">
                    @error('cgpa') <span class="msg-err">{{ $message }}</span> @enderror
                    @error('cgpa_scale') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        {{-- Section 2b: Job preferences --}}
        <div style="padding:22px; border-bottom:1px solid var(--line);">
            <h3 style="font-size:1.1rem; font-weight:700; font-family:var(--head); text-transform:uppercase; letter-spacing:.08em; color:var(--accent-deep); margin-bottom:16px">Job preferences</h3>
            <div class="tools row" style="gap:12px; flex-wrap:wrap">
                <div class="f {{ $errors->has('category') ? 'err' : '' }}" style="flex:1 1 200px; min-width:180px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label">Preferred category</label>
                    <select name="category" class="sel">
                        <option value="" {{ old('category', $c->category ?? '') === '' ? 'selected' : '' }}>Select job category</option>
                        @foreach (config('jobsphere.categories') as $cat)
                            <option value="{{ $cat }}" {{ old('category', $c->category ?? '') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                    @error('category') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        {{-- Section 2c: Previous education --}}
        <div style="padding:22px; border-bottom:1px solid var(--line);">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:6px">
                <h3 style="font-size:1.1rem; font-weight:700; font-family:var(--head); text-transform:uppercase; letter-spacing:.08em; color:var(--accent-deep); margin:0">Previous education</h3>
                <button type="button" class="btn ghost sm" id="add-edu">+ Add education</button>
            </div>
            <p class="sub" style="color:var(--muted); font-size:.82rem; margin:0 0 14px">Enter the institution name manually. GPA scale is set by qualification: SSC / HSC out of 5, others out of 4. Scores are not converted.</p>
            <div id="edu-list" style="display:grid; gap:12px"></div>
        </div>

        {{-- Section 2d: Awards / Achievements --}}
        <div style="padding:22px; border-bottom:1px solid var(--line);">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px">
                <h3 style="font-size:1.1rem; font-weight:700; font-family:var(--head); text-transform:uppercase; letter-spacing:.08em; color:var(--accent-deep); margin:0">Awards &amp; Achievements</h3>
                <button type="button" class="btn ghost sm" id="add-award">+ Add award</button>
            </div>
            <p class="sub" style="color:var(--muted); font-size:.82rem; margin:0 0 14px">List your awards, competition wins, recognitions, and achievements. Add specific rank, number of participants, and what you built.</p>
            <div id="award-list" style="display:grid; gap:12px"></div>
        </div>

        {{-- Section 3: Online profiles --}}
        <div style="padding:22px; border-bottom:1px solid var(--line);">
            <h3 style="font-size:1.1rem; font-weight:700; font-family:var(--head); text-transform:uppercase; letter-spacing:.08em; color:var(--accent-deep); margin-bottom:16px">Online profiles</h3>
            <div class="tools row" style="gap:12px; flex-wrap:wrap">
                <div class="f {{ $errors->has('linkedin') ? 'err' : '' }}" style="flex:1 1 220px; min-width:200px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label">LinkedIn</label>
                    <input name="linkedin" type="url" value="{{ old('linkedin', $c->linkedin) }}" placeholder="https://linkedin.com/in/...">
                    @error('linkedin') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
                <div class="f {{ $errors->has('github') ? 'err' : '' }}" style="flex:1 1 220px; min-width:200px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label">GitHub</label>
                    <input name="github" type="url" value="{{ old('github', $c->github) }}" placeholder="https://github.com/...">
                    @error('github') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
                <div class="f {{ $errors->has('portfolio') ? 'err' : '' }}" style="flex:1 1 220px; min-width:200px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label">Portfolio</label>
                    <input name="portfolio" type="url" value="{{ old('portfolio', $c->portfolio) }}" placeholder="https://...">
                    @error('portfolio') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        {{-- Section 4: Skills --}}
        <div style="padding:22px; border-bottom:1px solid var(--line);">
            <h3 style="font-size:1.1rem; font-weight:700; font-family:var(--head); text-transform:uppercase; letter-spacing:.08em; color:var(--accent-deep); margin-bottom:16px">Skills</h3>
            <div class="f {{ $errors->has('skills') ? 'err' : '' }}" style="display:flex; flex-direction:column; gap:8px">
                <label class="input-label" id="skills-label">Skills</label>
                <input type="hidden" name="skills_present" value="1">
                <div class="skill-chip-input" id="skill-chip-input" role="group" aria-labelledby="skills-label">
                    @foreach ($skillEntries as $skill)
                        <span class="skill-chip">
                            <span>{{ $skill }}</span>
                            <input type="hidden" name="skills[]" value="{{ $skill }}">
                            <button type="button" class="skill-chip-remove" aria-label="Remove {{ $skill }}">×</button>
                        </span>
                    @endforeach
                    <input id="skill-entry" type="text" autocomplete="off" placeholder="Type a skill and press Enter">
                </div>
                <small class="sub">Press Enter or comma to add a skill. Select × to remove one; up to 30 skills.</small>
                <span class="msg-err" id="skills-feedback" aria-live="polite"></span>
            </div>
        </div>

        {{-- Section 6: Summary --}}
        <div style="padding:22px; border-bottom:1px solid var(--line);">
            <h3 style="font-size:1.1rem; font-weight:700; font-family:var(--head); text-transform:uppercase; letter-spacing:.08em; color:var(--accent-deep); margin-bottom:16px">Summary / About you</h3>
            <div class="tools row" style="gap:12px; flex-wrap:wrap">
                <div class="f {{ $errors->has('summary') ? 'err' : '' }}" style="flex:1 1 100%; min-width:260px; display:flex; flex-direction:column; gap:8px">
                    <label class="input-label">Summary</label>
                    <textarea name="summary" rows="4" maxlength="1000" placeholder="2-3 lines about yourself, strengths, career goal">{{ old('summary', $c->summary) }}</textarea>
                    @error('summary') <span class="msg-err">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        {{-- Section 7: Work experience --}}
        <div style="padding:22px; border-bottom:1px solid var(--line);">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px">
                <h3 style="font-size:1.1rem; font-weight:700; font-family:var(--head); text-transform:uppercase; letter-spacing:.08em; color:var(--accent-deep); margin:0">Work experience</h3>
                <button type="button" class="btn ghost sm" id="add-exp">+ Add experience</button>
            </div>
            <div id="exp-list" style="display:grid; gap:12px"></div>
        </div>

        {{-- Section 8: Projects --}}
        <div style="padding:22px;">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px">
                <h3 style="font-size:1.1rem; font-weight:700; font-family:var(--head); text-transform:uppercase; letter-spacing:.08em; color:var(--accent-deep); margin:0">Projects</h3>
                <button type="button" class="btn ghost sm" id="add-proj">+ Add project</button>
            </div>
            <div id="proj-list" style="display:grid; gap:12px"></div>
        </div>

        <div style="padding:22px; display:flex; gap:10px; flex-wrap:wrap; justify-content:flex-end">
            <a href="{{ route('candidate.dashboard') }}" class="btn ghost sm">Cancel</a>
            <button class="btn primary" type="submit">Save changes</button>
        </div>
    </form>
</section>
@push('scripts')
@php
    $cvData = [
        'educations'  => old('educations', $c->educations ?? []),
        'experiences' => old('experiences', $c->experiences ?? []),
        'projects'    => old('projects', $c->projects ?? []),
        'awards'      => old('awards', $c->awards ?? []),
        'degrees'     => config('jobsphere.degrees', []),
        'skills' => $skillEntries,
    ];
@endphp
<script>
window.__cvData = @json($cvData);
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }
        });
    }

    const field = (label, name, value, opts = {}) => {
        const wrap = document.createElement('div');
        if (opts.full) wrap.className = 'full';
        const l = document.createElement('label'); l.textContent = label;
        const el = document.createElement(opts.area ? 'textarea' : 'input');
        if (opts.area) el.rows = 3; else el.type = opts.type || 'text';
        el.name = name; el.value = value || ''; el.placeholder = opts.ph || '';
        wrap.append(l, el);
        return wrap;
    };

    const makeList = (listId, addId, prefix, build, items) => {
        const list = document.getElementById(listId);
        const addBtn = document.getElementById(addId);
        if (!list || !addBtn) return;
        let i = 0;
        const add = (data = {}) => {
            const row = document.createElement('div');
            row.className = 'pf-row';
            build(row, `${prefix}[${i++}]`, data);
            const del = document.createElement('button');
            del.type = 'button'; del.className = 'btn danger mini pf-del'; del.textContent = 'Remove';
            del.addEventListener('click', () => row.remove());
            row.append(del);
            list.append(row);
        };
        addBtn.addEventListener('click', () => add());
        (items || []).forEach(add);
    };

    const skillChipInput = document.getElementById('skill-chip-input');
    const skillEntry = document.getElementById('skill-entry');
    const skillFeedback = document.getElementById('skills-feedback');
    if (skillChipInput && skillEntry) {
        const currentSkills = () => Array.from(skillChipInput.querySelectorAll('input[name="skills[]"]'))
            .map(input => input.value.toLocaleLowerCase());
        const addSkill = value => {
            const skill = String(value || '').trim();
            if (!skill) return;
            if (currentSkills().includes(skill.toLocaleLowerCase())) {
                if (skillFeedback) skillFeedback.textContent = '';
                return;
            }
            if (skillChipInput.querySelectorAll('.skill-chip').length >= 30) {
                if (skillFeedback) skillFeedback.textContent = 'You can add up to 30 skills.';
                return;
            }

            const chip = document.createElement('span');
            chip.className = 'skill-chip';
            const text = document.createElement('span');
            text.textContent = skill;
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'skills[]';
            hidden.value = skill;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'skill-chip-remove';
            remove.setAttribute('aria-label', `Remove ${skill}`);
            remove.textContent = '×';
            chip.append(text, hidden, remove);
            skillChipInput.insertBefore(chip, skillEntry);
            if (skillFeedback) skillFeedback.textContent = '';
        };
        const addSkills = value => String(value || '').split(',').forEach(addSkill);

        skillChipInput.addEventListener('click', event => {
            const remove = event.target.closest('.skill-chip-remove');
            if (remove) remove.closest('.skill-chip').remove();
        });
        skillEntry.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ',') {
                event.preventDefault();
                addSkills(skillEntry.value);
                skillEntry.value = '';
            } else if (event.key === 'Backspace' && !skillEntry.value) {
                const chips = skillChipInput.querySelectorAll('.skill-chip');
                if (chips.length) chips[chips.length - 1].remove();
            }
        });
        skillEntry.addEventListener('input', () => {
            if (!skillEntry.value.includes(',')) return;
            const parts = skillEntry.value.split(',');
            parts.slice(0, -1).forEach(addSkill);
            skillEntry.value = parts[parts.length - 1].trimStart();
        });
        if (form) {
            form.addEventListener('submit', () => {
                addSkills(skillEntry.value);
                skillEntry.value = '';
            });
        }
    }

    const degrees = (window.__cvData.degrees || []).filter(degree => degree !== 'Other');
    const degreeKind = value => {
        const degree = String(value || '').toLowerCase();
        if (degree.includes('ssc') || degree.includes('dakhil')) return 'school';
        if (degree.includes('hsc') || degree.includes('alim')) return 'college';
        if (degree.includes('diploma')) return 'polytechnic';
        if (degree.includes('bachelor') || degree.includes('master') || degree.includes('phd')) return 'university';
        return 'institution';
    };
    const defaultScale = degree => ['SSC / Dakhil', 'HSC / Alim'].includes(String(degree || '').trim()) ? 5 : 4;
    const resultName = degree => {
        const value = String(degree || '').trim();
        if (['SSC / Dakhil', 'HSC / Alim'].includes(value)) return 'GPA';
        if (['Diploma', "Bachelor's", "Master's", 'PhD'].includes(value)) return 'CGPA';
        return 'GPA / CGPA';
    };
    const updateEducationLabels = (degree, institutionLabel, majorLabel) => {
        const kind = degreeKind(degree);
        const institutionTypes = {
            school: 'School / madrasa',
            college: 'College / madrasa',
            polytechnic: 'Polytechnic / institute',
            university: 'University',
            institution: 'Institution'
        };
        institutionLabel.textContent = `Institution (${institutionTypes[kind]})`;
        majorLabel.textContent = ['school', 'college'].includes(kind)
            ? 'Group'
            : kind === 'polytechnic' ? 'Trade / department' : kind === 'university' ? 'Major / department' : 'Field of study';
    };
    const resultNumber = value => {
        const match = String(value ?? '').match(/\d+(?:\.\d+)?/);
        return match ? match[0] : '';
    };
    const makeDegreeSelect = selected => {
        const select = document.createElement('select');
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Select qualification';
        select.append(placeholder);
        degrees.forEach(degree => {
            const option = document.createElement('option');
            option.value = degree;
            option.textContent = degree;
            select.append(option);
        });
        const other = document.createElement('option');
        other.value = 'Other';
        other.textContent = 'Other';
        select.append(other);
        select.value = degrees.includes(selected) ? selected : selected ? 'Other' : '';
        return select;
    };

    const currentDegreeSelect = document.getElementById('current-degree-type');
    const currentDegreeCustom = document.getElementById('current-degree-custom');
    const currentDegreeValue = document.getElementById('current-degree');
    const currentInstitutionLabel = document.getElementById('current-institution-label');
    const currentMajorLabel = document.getElementById('current-major-label');
    const currentScaleValue = document.getElementById('current-scale');
    const currentCgpa = document.getElementById('current-cgpa');
    const currentResultLabel = document.getElementById('current-result-label');
    const applyCurrentScale = () => {
        const scale = defaultScale(currentDegreeValue.value || currentDegreeSelect.value);
        currentScaleValue.value = scale.toFixed(2);
        currentCgpa.max = scale;
        currentResultLabel.textContent = `${resultName(currentDegreeValue.value || currentDegreeSelect.value)} (out of ${scale.toFixed(2)})`;
    };
    const syncCurrentDegree = () => {
        const isOther = currentDegreeSelect.value === 'Other';
        currentDegreeCustom.hidden = !isOther;
        currentDegreeValue.value = isOther ? currentDegreeCustom.value.trim() : currentDegreeSelect.value;
        updateEducationLabels(currentDegreeValue.value || currentDegreeSelect.value, currentInstitutionLabel, currentMajorLabel);
        applyCurrentScale();
    };
    if (currentDegreeSelect) {
        syncCurrentDegree();
        currentDegreeSelect.addEventListener('change', syncCurrentDegree);
        currentDegreeCustom.addEventListener('input', syncCurrentDegree);
    }

    const photoImg = document.getElementById('photo-img');
    if (photoImg) {
        photoImg.addEventListener('error', () => {
            if (photoImg.dataset.defaultAvatar === 'true') return;
            photoImg.dataset.defaultAvatar = 'true';
            photoImg.src = '/images/default-avatar.svg';
            photoImg.alt = 'Default profile avatar';
        });
    }

    const photoInput = document.getElementById('photo-input');
    if (photoInput) {
        photoInput.addEventListener('change', () => {
            const f = photoInput.files[0];
            if (!f) return;
            const img = photoImg;
            const ph = document.getElementById('photo-ph');
            img.dataset.defaultAvatar = 'false';
            img.src = URL.createObjectURL(f);
            img.hidden = false;
            if (ph) ph.hidden = true;
        });
    }

    makeList('edu-list', 'add-edu', 'educations', (row, n, d) => {
        const degreeField = document.createElement('div');
        degreeField.className = 'f';
        const degreeLabel = document.createElement('label');
        degreeLabel.textContent = 'Degree / qualification';
        const degreeSelect = makeDegreeSelect(d.degree);
        const degreeCustom = document.createElement('input');
        degreeCustom.type = 'text';
        degreeCustom.placeholder = 'Enter degree / qualification';
        degreeCustom.value = degrees.includes(d.degree) || !d.degree || d.degree === 'Other' ? '' : d.degree;
        degreeCustom.hidden = degreeSelect.value !== 'Other';
        const degreeValue = document.createElement('input');
        degreeValue.type = 'hidden';
        degreeValue.name = `${n}[degree]`;
        degreeField.append(degreeLabel, degreeSelect, degreeCustom, degreeValue);

        const institution = field('Institution', `${n}[institution]`, d.institution, { ph: 'Enter university, college or school name' });
        const institutionLabel = institution.querySelector('label');
        const major = field('Field of study', `${n}[major]`, d.major, { ph: 'Enter group, major or department' });
        const majorLabel = major.querySelector('label');

        const year = field('Passing year', `${n}[year]`, d.year, { type: 'text', ph: 'e.g. 2020' });
        const resultField = document.createElement('div');
        resultField.className = 'f full';
        const resultLabel = document.createElement('label');
        const scaleValue = document.createElement('input');
        scaleValue.type = 'hidden';
        scaleValue.name = `${n}[scale]`;
        const result = document.createElement('input');
        result.type = 'number';
        result.name = `${n}[result]`;
        result.min = '0';
        result.step = '0.01';
        result.value = resultNumber(d.result);
        resultField.append(resultLabel, scaleValue, result);

        const updateResultScale = () => {
            const scale = defaultScale(degreeValue.value || degreeSelect.value);
            scaleValue.value = scale.toFixed(2);
            result.max = scale;
            resultLabel.textContent = `${resultName(degreeValue.value || degreeSelect.value)} (out of ${scale.toFixed(2)})`;
        };
        const updateDegree = () => {
            const isOther = degreeSelect.value === 'Other';
            degreeCustom.hidden = !isOther;
            degreeValue.value = isOther ? degreeCustom.value.trim() : degreeSelect.value;
            updateEducationLabels(degreeValue.value || degreeSelect.value, institutionLabel, majorLabel);
            updateResultScale();
        };
        updateDegree();
        degreeSelect.addEventListener('change', updateDegree);
        degreeCustom.addEventListener('input', updateDegree);
        row.append(degreeField, institution, major, year, resultField);
    }, window.__cvData.educations);

    makeList('award-list', 'add-award', 'awards', (row, n, d) => {
        row.append(
            field('Title', `${n}[title]`, d.title, { ph: 'e.g. 1st Place, Champion, Best Project, Dean\'s List' }),
            field('Event / Organization', `${n}[organization]`, d.organization, { ph: 'e.g. Hackathon name, University, Company' }),
            field('Year', `${n}[year]`, d.year, { type: 'text', ph: 'e.g. 2025' }),
            field('Description', `${n}[description]`, d.description, { area: true, ph: 'What was the competition and what did you build or achieve?', rows: 2 }),
            field('Proof link', `${n}[proof_url]`, d.proof_url, { type: 'url', ph: 'https://...' }),
        );
    }, window.__cvData.awards);

    makeList('exp-list', 'add-exp', 'experiences', (row, n, d) => {
        row.append(
            field('Company', `${n}[company]`, d.company, { ph: 'e.g. ABC Ltd' }),
            field('Job title', `${n}[title]`, d.title, { ph: 'e.g. Junior Developer' }),
            field('Start', `${n}[start]`, d.start, { ph: 'Jan 2024' }),
            field('End', `${n}[end]`, d.end, { ph: 'Present' }),
            field('Description', `${n}[description]`, d.description, { area: true, full: true, ph: 'Describe your work' })
        );
    }, window.__cvData.experiences);

    makeList('proj-list', 'add-proj', 'projects', (row, n, d) => {
        row.append(
            field('Project title', `${n}[title]`, d.title, { ph: 'e.g. JobSphere' }),
            field('Link', `${n}[link]`, d.link, { type: 'url', ph: 'https://github.com/...' }),
            field('Description', `${n}[description]`, d.description, { area: true, full: true, ph: 'What you built, which tech stack' })
        );
    }, window.__cvData.projects);
});
</script>
<style>
    body.candidate .input-label {
        display: block;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--ink);
        margin-bottom: 6px;
        letter-spacing: 0.02em;
    }
    body.candidate .input-label small {
        font-weight: 400;
        font-size: 0.72rem;
        color: var(--muted);
        margin-left: 6px;
    }

    body.candidate input,
    body.candidate textarea,
    body.candidate select {
        width: 100%;
        font: inherit;
        font-size: 0.92rem;
        padding: 11px 16px;
        border: 1.5px solid var(--line);
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.85);
        color: var(--ink);
        outline: none;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }
    body.candidate input:focus,
    body.candidate textarea:focus,
    body.candidate select:focus {
        border-color: var(--accent-deep);
        box-shadow: 0 0 0 4px rgba(150, 23, 26, 0.1);
        background: #fff;
    }
    body.candidate textarea {
        resize: vertical;
        min-height: 100px;
    }

    body.candidate .f {
        display: flex;
        flex-direction: column;
        gap: 6px;
        min-width: 0;
    }

    body.candidate .msg-err {
        color: #c0392b;
        font-size: 0.78rem;
        margin-top: 2px;
        display: block;
    }

    /* error state on inputs */
    body.candidate .f.err input,
    body.candidate .f.err textarea,
    body.candidate .f.err select {
        border-color: #c0392b;
        box-shadow: 0 0 0 4px rgba(192, 57, 43, 0.1);
    }

    body.candidate .pf-area, body.candidate .pf-row input, body.candidate .pf-row textarea {
        width: 100%; font: inherit; font-size: .9rem; padding: 10px 14px;
        border: 1.5px solid var(--line); border-radius: 14px; background: #fff; color: var(--ink);
        outline: none; transition: border-color .2s ease, box-shadow .2s ease;
    }
    body.candidate .pf-area:focus, body.candidate .pf-row input:focus, body.candidate .pf-row textarea:focus {
        border-color: var(--accent-deep);
        box-shadow: 0 0 0 4px rgba(150, 23, 26, 0.1);
        background: #fff;
    }
    body.candidate .pf-area { resize: vertical; min-height: 80px; }
    body.candidate .pf-photo { display: flex; gap: 18px; align-items: center; flex-wrap: wrap; margin-bottom: 18px; }
    body.candidate .pf-photo-box {
        flex: 0 0 96px; width: 96px; height: 96px; border-radius: 24px; overflow: hidden;
        background: var(--mint); color: var(--accent-deep); border: 1px solid var(--line);
        display: grid; place-items: center; font-family: var(--head); font-weight: 700; font-size: 1.8rem;
    }
    body.candidate .pf-photo-box img { width: 100%; height: 100%; object-fit: cover; }
    body.candidate .pf-photo input[type="file"] { padding: 9px 12px; }
    body.candidate .pf-row {
        display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;
        padding: 16px; border: 1px solid var(--line); border-radius: 18px; background: rgba(255,255,255,.6);
    }
    body.candidate .pf-row .full { grid-column: 1 / -1; }
    body.candidate .pf-row label { display: block; font-size: .78rem; font-weight: 700; color: var(--muted); margin-bottom: 4px; }
    body.candidate .pf-row .pf-del { grid-column: 1 / -1; justify-self: end; }
    @media (max-width: 640px) { body.candidate .pf-row { grid-template-columns: 1fr; } }

    body.candidate .skill-chip-input {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        min-height: 54px;
        padding: 8px 10px;
        border: 1.5px solid var(--line);
        border-radius: 14px;
        background: rgba(255, 255, 255, .85);
    }
    body.candidate .skill-chip-input:focus-within {
        border-color: var(--accent-deep);
        box-shadow: 0 0 0 4px rgba(150, 23, 26, .1);
        background: #fff;
    }
    body.candidate .skill-chip-input > input {
        flex: 1 1 160px;
        width: auto;
        min-width: 140px;
        padding: 8px 6px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        box-shadow: none;
    }
    body.candidate .skill-chip-input > input:focus { box-shadow: none; }
    body.candidate .skill-chip {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        max-width: 100%;
        padding: 5px 8px 5px 11px;
        border-radius: 999px;
        background: var(--mint);
        color: var(--accent-deep);
        font-size: .84rem;
        overflow-wrap: anywhere;
    }
    body.candidate .skill-chip-remove {
        display: grid;
        flex: 0 0 20px;
        width: 20px;
        height: 20px;
        place-items: center;
        padding: 0;
        border: 0;
        border-radius: 50%;
        background: rgba(150, 23, 26, .1);
        color: var(--accent-deep);
        font-size: 1rem;
        line-height: 1;
        cursor: pointer;
    }

    /* Bigger beautiful percentage on edit page */
    body.candidate .comp-card .card-head { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; }
    body.candidate .comp-pct {
        font-size: 2.2rem; font-weight: 800; font-family: var(--head); color: var(--accent-deep);
        line-height: 1.1;
    }
    body.candidate .score-fill span {
        height: 10px; border-radius: 6px; background: var(--accent-deep);
    }
    body.candidate .comp-head h3 { margin:0; font-size:1rem; font-weight:700; font-family:var(--head); text-transform:uppercase; letter-spacing:.08em; color:var(--accent-deep); }
</style>
@endpush
@endsection
