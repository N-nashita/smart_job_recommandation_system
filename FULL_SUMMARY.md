# Smart Job Recommendation System — Complete Summary

## Overview

This document summarizes the **Candidate Workflow** and **Fake Job Detection** features of the Smart Job Recommendation System. It covers everything a candidate can do, how jobs are recommended, and how fake/scam jobs are detected and displayed.

---

## Part 1: Candidate Workflow

### 1. Authentication

| Feature | Route | Description |
|---------|-------|-------------|
| Login | `GET /candidate/login` | Candidate login page |
| Register | `GET /candidate/register` | Registration with phone validation (`+880 1XXXXXXXXX` format) |
| Logout | Sidebar → Log out | Session logout |

### 2. Profile Management

**URL:** `GET /candidate/profile` — `resources/views/candidate/profile/edit.blade.php`

**Sections:**

| Section | Fields | Notes |
|---------|--------|-------|
| Personal Info | Name, Email, Phone | Core identity fields |
| Job Preferences | Preferred category | Dropdown from 33 configured categories (`config/jobsphere.categories`) |
| Education | Degree, Institution, Major, Year, Result | Repeater: "+ Add education" |
| Online Profiles | LinkedIn, GitHub, Portfolio | URL fields |
| Skills | Chip-based input | Max 30 skills |
| Summary | Text area | Max 1000 characters |
| Work Experience | Company, Title, Start/End, Description | Repeater: "+ Add experience" |
| Projects | Title, Link, Description | Repeater: "+ Add project" |

**Profile Completeness:**
- Displayed as a percentage progress bar
- 18 tracked fields (name, email, phone, category, degree, institution, major, grad_year, cgpa, summary, location, skills, languages, certifications, linkedin, github, portfolio)
- Formula: `(filled / 18) * 100`

### 3. Job Browsing

**URL:** `GET /candidate/jobs` — `resources/views/candidate/jobs/index.blade.php`

**Filters:**
- Search (title, company, city)
- Category (dropdown)
- Location (all 64 Bangladesh districts from `config/jobsphere.districts`)
- Job Type (Full-time, Part-time, Contract, Internship, **Remote**)
- Search / Reset buttons

**Job Cards Display:**
- Company avatar (initials-based, color-coded)
- Job title → clickable link to details page
- Company name + Location
- Match score bar (0-100%)
- Fake risk score chip
- Apply button (or "Applied" if already applied)
- Verified company badge

**Pagination:** 12 jobs per page, job count summary

### 4. Job Details

**URL:** `GET /candidate/jobs/{job}` — `resources/views/candidate/jobs/show.blade.php`

- Job title, company, location, type
- Salary displayed as `TK X – TK Y`
- Full job description
- Required skills (chips)
- Match score percentage
- Fake risk score chip
- "Apply now" button
- Verified company badge
- "Report job" button → opens report modal

### 5. Applications

**URL:** `GET /candidate/applications` — `resources/views/candidate/applications/index.blade.php`

- Table of all job applications
- Columns: Job, Company, Status, Applied date, Actions
- Empty state: "No applications yet. Browse jobs and apply."
- Delete application option

### 6. Saved Jobs

**URL:** `GET /candidate/saved` — `resources/views/candidate/saved/index.blade.php`

- Grid of saved/bookmarked jobs
- Toggle save/unsave on job cards

### 7. Interviews

**URL:** `GET /candidate/interviews` — `resources/views/candidate/interviews/index.blade.php`

- List of interview invitations
- Each shows: Job, Company, Status, Scheduled date
- **Accept / Reject** buttons per interview
- Notification sent to recruiter on accept/reject
- Statuses: pending, accepted, rejected, cancelled, done

### 8. Notifications

**URL:** `GET /candidate/notifications` — `resources/views/candidate/notifications/index.blade.php`

- List of all notifications
- Mark as read per notification
- Types: job_safety_check, profile_view, job_reported, interview updates

### 9. CV Generation

**URL:** `GET /candidate/profile/cv` — `resources/views/candidate/profile/cv.blade.php`

**Templates:**
| Template | Description |
|----------|-------------|
| Classic | Two-column layout, suitable for any job |
| Modern | Banner + timeline design |
| Europass | Formal layout for international roles |

**CV Sections:**
- Header: Name, Contact (phone, email, location, LinkedIn, GitHub, Portfolio)
- Summary / About me
- Experience (timeline)
- Projects (cards)
- Education
- Awards & Achievements
- Skills (chips)
- Languages
- Certifications
- Links

**Features:**
- Template picker (switch Classic/Modern/Europass)
- Print / Save as PDF button
- Edit profile link
- Default avatar SVG fallback if no photo
- Print-optimized CSS (hides header/picker on print)

### 10. Dashboard

**URL:** `GET /candidate/dashboard` — `resources/views/candidate/dashboard.blade.php`

**Stats Cards:**
- Applications count
- Upcoming interviews count
- Saved jobs count
- Profile views count

**Applications Table:** Recent applications with status

**Recommended Jobs:**
- Up to 6 jobs ranked by match score
- Each card: title, company, location, match score bar, risk chip, apply button
- Clicking job title opens details page (`candidate.jobs.show`)
- "View all jobs" link

### 11. Password Change

**URL:** `GET /candidate/password`, `PATCH /candidate/password` — `resources/views/candidate/profile/password.blade.php`

- Accessible from sidebar → name/email box → "Change password"
- Fields: Current password, New password (min 8 chars), Confirm new password
- Validates current password is correct
- Validates new password differs from current
- Success message on change

### 12. Sidebar Navigation

**File:** `resources/views/partials/candidate-sidebar.blade.php`

| Nav Item | Route | Icon |
|----------|-------|------|
| Dashboard | `candidate.dashboard` | i-home |
| Jobs | `candidate.jobs` | i-brief |
| Applications | `candidate.applications` | i-users |
| Saved Jobs | `candidate.saved` | i-heart |
| Interviews | `candidate.interviews` | i-cal |
| Profile | `candidate.profile.edit` | i-user |
| Change password | `candidate.password` | i-lock |
| Log out | — | i-logout |

**Sidebar Bottom:**
- Logo: JobSphere
- Pending application count badge (Applications)
- Pending interview count badge (Interviews)
- Name + email box (clickable → Change password page)

### 13. Theme & Design

- **Primary color:** Crimson `#96171A` (`--accent-deep`)
- **CSS paths:** Hardcoded `/style/` (not `asset()`) for APP_URL compatibility
- **Responsive:** Mobile-first grid/timeline layouts
- **Print optimization:** CV templates print cleanly
- **Language:** All UI text in English (no Bangla/Banglish)
- **Default avatar:** SVG fallback across CV templates and profile

---

## Part 2: Fake Job Detection

### 1. Architecture

```
Laravel App → FakeJobDetectionService → FastAPI (port 8001) → ML model + Rule layer
                              ↳ Fallback PHP rules (if API down)
```

### 2. Three-Layer Detection

| Layer | What it catches | Implementation |
|-------|----------------|----------------|
| **ML Model** | Global scam patterns from EMSCAD dataset | `ml/train.py` → LogisticRegression/SVC/RandomForest + TF-IDF |
| **Rule Layer** | Bangladesh scams (fees, WhatsApp, free email, unverified recruiter) | `ml/rules.py` + Laravel `fallbackCheck()` |
| **Human Review** | Admin-confirmed candidate reports | `JobReport` model → export labels → retraining |

**Key principle:** Jobs are **never blocked or hidden** based on risk score. The score is informational only. High-risk jobs remain visible so candidates can decide.

### 3. ML Layer (Python / FastAPI)

**Files:**

| File | Purpose |
|------|---------|
| `ml/train.py` | Preprocessing, TF-IDF + handcrafted features, training, threshold tuning, saves `model.joblib` + `metadata.json` |
| `ml/rules.py` | Rule-based scam detector (0-100 score + reasons) |
| `ml/api.py` | FastAPI microservice: `/health`, `/predict` |
| `ml/evaluate.py` | Smoke test: 10 real + 10 fake samples |
| `ml/requirements.txt` | Python dependencies |
| `ml/run-ml.bat` | Windows one-click: venv → pip install → train → uvicorn |
| `ml/data/local_scams.csv` | Bangladesh-style scam examples |
| `ml/artifacts/` | Saved model + metadata (gitignored) |

**Setup:**
```powershell
ml\run-ml.bat
# or manually:
python -m venv .venv
.venv\Scripts\Activate.ps1
pip install -r ml/requirements.txt
python ml\train.py --data ml/data/DataSet.csv --out ml/artifacts
.venv\Scripts\uvicorn ml.api:app --port 8001
```

**API Endpoints:**
- `GET /health` — Service health + model status
- `POST /predict` — Job fields → `score`, `risk_level`, `reasons`, `model_version`
- Auth: `X-API-KEY` header

**Scoring:**
```
final_score = 0.60 * ML_score + 0.40 * rule_score   (when ML available)
final_score = rule_score                             (fallback)

risk_level:
  >= high_threshold (70)  → "high"
  >= medium_threshold (40) → "medium"
  otherwise               → "low"
```

### 4. Laravel Integration

**Config:** `config/fakejob.php`
- `api_url`, `api_key`, `timeout`
- `medium_threshold` (40), `high_threshold` (70)
- `report_threshold` (3)

**Service:** `app/Services/FakeJobDetectionService.php`
- `check(JobPost $job)` — calls FastAPI `/predict`, falls back to PHP rules if API down
- Returns: score, risk_level, reasons, model_version, ml_probability, rule_score, sources

**Job:** `app/Jobs/CheckJobForFraud.php`
- Dispatched synchronously (`dispatchSync`) on job create/update
- Saves: `risk_score`, `risk_level`, `risk_reasons`, `model_version`, `checked_at`, `review_status`, `is_suspicious`
- Notifies recruiter

**Controller:** `app/Http/Controllers/RecruiterJobsController.php`
- `store()` / `update()` → `CheckJobForFraud::dispatchSync()` → returns risk score in JSON response

**Migrations:** `database/migrations/2026_12_13_000000_add_fake_job_detection_columns.php`

**job_posts additions:**
| Column | Type | Description |
|--------|------|-------------|
| risk_score | TINYINT UNSIGNED | 0-100 fake risk score |
| risk_level | ENUM(low,medium,high) | Risk classification |
| risk_reasons | JSON | Array of triggered reasons |
| review_status | ENUM(pending,approved,rejected) | Default 'approved' |
| model_version | VARCHAR | ML model version |
| checked_at | TIMESTAMP | Last detection time |

**job_reports table (new):**
| Column | Type | Description |
|--------|------|-------------|
| job_post_id | foreignId → job_posts | Reported job |
| user_id | foreignId → users | Candidate who reported |
| reason | ENUM(asked_for_money,fake_company,wrong_info,other) | Report reason |
| note | TEXT | Free-text note |
| status | ENUM(pending,confirmed,dismissed) | Default 'pending' |
| reviewed_by | foreignId → recruiters | Who reviewed |
| unique(job_post_id, user_id) | — | One report per user per job |

### 5. Recruiter Flow

1. Recruiter posts a job (title, location, type, salary, description, skills)
2. `CheckJobForFraud::dispatchSync()` runs detection synchronously
3. FastAPI `/predict` called (or fallback PHP rules if API down)
4. Risk score saved to job, recruiter notified
5. Job immediately visible — **not blocked** by risk score
6. Response includes `job.risk_score` and `job.risk_level`

### 6. Candidate Flow — Fake Job Detection

**Job Browsing:**
- Every job card shows risk chip: `Fake risk score: X%` (or "checking" if unscored)
- High-risk jobs **not hidden** — score shown for transparency

**Job Details:**
- Risk score chip shown prominently
- "Report job" button → report modal

**Dashboard Recommendations:**
- Up to 6 jobs ranked by match score
- **Fake jobs excluded**: `risk_score >= 50` OR `is_suspicious = true` filtered out
- Clicking job title opens details page

**Reporting a Job:**
1. Candidate clicks "Report job"
2. Modal: reason options (asked_for_money, fake_company, wrong_info, other) + optional note
3. `POST /candidate/jobs/{job}/report` → creates `JobReport` (status = 'pending')
4. **Auto-escalation:** when report count reaches `report_threshold` (default 3), recruiter notified

**Risk Chip Colors:**
- `low` → green/teal
- `medium` → amber/orange
- `high` → crimson red (`#96171A`)

---

## Part 3: Database Schema (Risk Columns)

**Migration:** `2026_12_13_000000_add_fake_job_detection_columns.php`

Added to `job_posts`:
- `risk_score` — TINYINT UNSIGNED, nullable
- `risk_level` — ENUM('low','medium','high'), nullable
- `risk_reasons` — JSON, nullable
- `review_status` — ENUM('pending','approved','rejected'), default 'approved'
- `model_version` — VARCHAR, nullable
- `checked_at` — TIMESTAMP, nullable

New table `job_reports` for candidate reports.

---

## Part 4: Admin Label Export for Retraining

**Command:** `php artisan fakejob:export-labels --output=ml/data/admin_labels.csv`

`app/Console/Commands/FakeJobExportLabels.php`

Exports confirmed `JobReport` records as CSV:
- Columns: job_id, title, description, company_profile, location, admin_label, reviewed_by, reviewed_at, reason, note
- `admin_label` = 'fake' for confirmed reports
- Output can be merged into `ml/data/local_scams.csv` for ML retraining

---

## Part 5: Environment Variables

Add to `.env`:
```env
FAKEJOB_API_URL=http://localhost:8001
FAKEJOB_API_KEY=dev-key-change-me
FAKEJOB_API_TIMEOUT=5
FAKEJOB_MEDIUM_THRESHOLD=40
FAKEJOB_HIGH_THRESHOLD=70
FAKEJOB_REPORT_THRESHOLD=3
```

---

## Part 6: Testing

### Laravel Tests — `tests/Feature/FakeJobDetectionTest.php`

13 tests covering:
- Recruiter post calculates score synchronously (no queue worker)
- Low-risk jobs visible to candidates
- High-risk jobs visible with score chip
- Medium-risk pending jobs visible with score
- Unscored jobs show "checking" label
- High-risk job details visible with score
- High-risk jobs in dashboard recommendations
- API down uses fallback rules
- Candidate can report a job
- Duplicate report prevented
- No admin review route (jobs not blocked)
- CheckJobForFraud job executes
- High-risk job does not require admin approval

**Run:** `php artisan test --filter=FakeJobDetectionTest`

### ML Tests — `ml/tests/`
- `test_rules.py` — Unit tests for `evaluate_rules()`
- `test_api.py` — Tests for `/health` and `/predict`
- `test_train.py` — Tests for `train.py`

**Run:** `pytest ml/tests/`

### Smoke Test
```powershell
python ml/evaluate.py
```

---

## Part 7: Complete Route Summary (Candidate)

| Method | URI | Name | Controller |
|--------|-----|------|------------|
| GET | `/candidate/dashboard` | `candidate.dashboard` | CandidateDashboardController |
| GET | `/candidate/jobs` | `candidate.jobs` | CandidateJobsController |
| GET | `/candidate/jobs/{job}` | `candidate.jobs.show` | CandidateJobsController |
| POST | `/candidate/jobs/{job}/apply` | `candidate.applications.store` | CandidateApplicationsController |
| POST | `/candidate/jobs/{job}/save` | `candidate.saved.toggle` | CandidateSavedJobsController |
| GET | `/candidate/saved` | `candidate.saved` | CandidateSavedJobsController |
| GET | `/candidate/applications` | `candidate.applications` | CandidateApplicationsController |
| DELETE | `/candidate/applications/{application}` | `candidate.applications.destroy` | CandidateApplicationsController |
| GET | `/candidate/interviews` | `candidate.interviews` | CandidateInterviewsController |
| POST | `/candidate/interviews/{interview}/accept` | `candidate.interviews.accept` | CandidateInterviewsController |
| POST | `/candidate/interviews/{interview}/reject` | `candidate.interviews.reject` | CandidateInterviewsController |
| POST | `/candidate/jobs/{job}/report` | `candidate.jobs.report` | CandidateJobsController |
| GET | `/candidate/notifications` | `candidate.notifications` | CandidateNotificationsController |
| PATCH | `/candidate/notifications/{notification}/read` | `candidate.notifications.read` | CandidateNotificationsController |
| GET | `/candidate/profile` | `candidate.profile.edit` | CandidateProfileController |
| PATCH | `/candidate/profile` | `candidate.profile.update` | CandidateProfileController |
| GET | `/candidate/profile/cv` | `candidate.profile.cv` | CandidateProfileController |
| GET | `/candidate/password` | `candidate.password` | CandidateProfileController |
| PATCH | `/candidate/password` | `candidate.password.update` | CandidateProfileController |

---

## Part 8: Key Design Decisions

| Decision | Rationale |
|----------|-----------|
| Synchronous detection (`dispatchSync`) | Recruiter gets score immediately in POST response; no queue worker needed |
| Jobs never blocked | Risk score is informational, not a gate. High-risk jobs stay visible |
| No admin review route | Deliberately removed — no admin approval for job posting |
| Three-layer approach | ML (global) + Rules (Bangladesh-specific) + Human reports |
| Auto-escalation at 3 reports | Notifies recruiter when multiple candidates flag same job |
| Export labels for retraining | Admin-confirmed reports feed back into ML training data |
| Dashboard excludes high-risk jobs | `risk_score >= 50` or `is_suspicious = true` filtered from recommendations |
| Jobs index shows all jobs | Every open job visible with risk chip for transparency |
