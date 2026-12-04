# Fake Job Detection — Complete Workflow

This document describes the end-to-end Fake Job Detection feature: ML model training, FastAPI microservice, Laravel integration, recruiter posting flow, candidate browsing, reporting/escalation, and admin label export for retraining.

---

## 1. Architecture Overview

```
┌─────────────────────────────────────────────────────────────────────┐
│                         Laravel Application                          │
│  ┌─────────────────┐  ┌──────────────────┐  ┌──────────────────┐   │
│  │ Recruiter posts │  │ CheckJobForFraud │  │ FakeJobDetectSvc │   │
│  │   a job         │──▶   (sync job)     │──▶     service       │   │
│  └─────────────────┘  └──────────────────┘  └────────┬─────────┘   │
│                                                     │ HTTP          │
│                                                     ▼               │
│  ┌─────────────────────────────────────────────────────────────┐   │
│  │              FastAPI Microservice (port 8001)               │   │
│  │  ┌─────────────┐  ┌─────────────────┐  ┌─────────────────┐ │   │
│  │  │  /predict   │──▶   ML model      │──▶   Rule layer   │ │   │
│  │  │   /health   │    (LogReg/SVC/RF)  │    (scam rules)   │ │   │
│  │  └─────────────┘  └─────────────────┘  └─────────────────┘ │   │
│  └─────────────────────────────────────────────────────────────┘   │
│                                                     │               │
│  ┌─────────────────────────────────────────────────────────────┐   │
│  │ Candidate sees risk score on job cards / details page       │   │
│  │ High-risk jobs are NOT hidden — score is informational only │   │
│  │ Candidates can report → JobReport → auto-escalate at 3      │   │
│  └─────────────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 2. Three-Layer Detection (Justification)

Fake job detection uses **three independent layers** because the EMSCAD dataset is international while Bangladesh scam patterns differ:

| Layer | What it catches | Implementation |
|-------|----------------|----------------|
| **ML model** | Global scam patterns from EMSCAD dataset (TF-IDF + handcrafted features) | `ml/train.py` → `ml/api.py` (LogisticRegression / SVC / RandomForest) |
| **Rule layer** | Bangladesh-style scams: fees, WhatsApp/Telegram-only, free email domains, unverified recruiters | `ml/rules.py` + Laravel `FakeJobDetectionService::fallbackCheck()` |
| **Human review** | Admin-confirmed reports from candidates | `JobReport` model → `fakejob:export-labels` → retraining loop |

Jobs are **never blocked or hidden** based on risk score. The score is informational. High-risk jobs remain visible to candidates with the score displayed, so candidates can make their own decision.

---

## 3. ML Layer (Python / FastAPI)

### 3.1 Files

| File | Purpose |
|------|---------|
| `ml/train.py` | Preprocessing, TF-IDF + handcrafted features, training, validation-set threshold tuning, held-out test evaluation, saves `model.joblib` + `metadata.json` |
| `ml/rules.py` | Rule-based scam detector (fees, WhatsApp, free email, unverified recruiter, visa/abroad claims, etc.) — score 0-100 + reasons |
| `ml/api.py` | FastAPI microservice wrapping ML + rule blend (60% ML / 40% rules) — `/health`, `/predict` |
| `ml/evaluate.py` | Quick smoke test: runs 10 real + 10 fake sample posts through the saved model |
| `ml/requirements.txt` | Python dependencies (scikit-learn, pandas, fastapi, uvicorn, joblib, pytest, etc.) |
| `ml/run-ml.bat` | Windows one-click: venv → pip install → train → uvicorn on port 8001 |
| `ml/data/local_scams.csv` | Template Bangladesh-style fake + real example rows (merged into training when present) |
| `ml/artifacts/` | Saved model + metadata (gitignored) |

### 3.2 Setup & Train (Windows PowerShell)

```powershell
# Install Python 3.10+ first (https://python.org)

# Option A: one-click batch file
ml\run-ml.bat

# Option B: manual steps
python -m venv .venv
.venv\Scripts\Activate.ps1
pip install -r ml/requirements.txt

# Train with bundled dataset
python ml\train.py --data ml/data/DataSet.csv --out ml/artifacts

# Or train with downloaded EMSCAD Kaggle CSV
python ml\train.py --data ml/data/real_fake_job_postings.csv --out ml/artifacts
```

### 3.3 Run the API

```powershell
.venv\Scripts\Activate.ps1
$env:FAKEJOB_API_KEY="dev-key-change-me"
.venv\Scripts\uvicorn ml.api:app --port 8001
```

### 3.4 API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `GET /health` | GET | Service health + model status + thresholds |
| `POST /predict` | POST | JSON body with job fields → returns `score`, `risk_level`, `reasons`, `model_version`, `ml_probability`, `rule_score`, `sources` |
| Auth | Header `X-API-KEY` | Shared secret (must match `FAKEJOB_API_KEY` env) |

### 3.5 Scoring Logic (API)

```
final_score = 0.60 * ml_score + 0.40 * rule_score   (when ML available)
final_score = rule_score                            (when ML unavailable — fallback-rules)

risk_level:
  score >= high_threshold  → "high"   (default 70)
  score >= medium_threshold → "medium" (default 40)
  otherwise                → "low"
```

Thresholds are tuned on the validation set during training (`tune_thresholds()` targets 85% fake recall) and stored in `ml/artifacts/metadata.json`.

---

## 4. Laravel Integration

### 4.1 Configuration — `config/fakejob.php`

```php
return [
    'api_url'        => env('FAKEJOB_API_URL', 'http://localhost:8001'),
    'api_key'        => env('FAKEJOB_API_KEY', 'dev-key-change-me'),
    'timeout'        => env('FAKEJOB_API_TIMEOUT', 5),
    'medium_threshold' => (int) env('FAKEJOB_MEDIUM_THRESHOLD', 40),
    'high_threshold'   => (int) env('FAKEJOB_HIGH_THRESHOLD', 70),
    'report_threshold' => (int) env('FAKEJOB_REPORT_THRESHOLD', 3),
];
```

### 4.2 Service — `app/Services/FakeJobDetectionService.php`

`FakeJobDetectionService::check(JobPost $job): array`

1. Calls the FastAPI `/predict` endpoint via Laravel `Http::post()` with `X-API-KEY` auth
2. If API responds successfully, returns the API result (score, risk_level, reasons, model_version, ml_probability, rule_score, sources)
3. If API is down/unreachable, logs a warning and falls back to `fallbackCheck()` — a pure PHP rule check that mirrors `ml/rules.py`

### 4.3 Job — `app/Jobs/CheckJobForFraud.php`

Dispatched **synchronously** (`dispatchSync`) when a recruiter creates or updates a job:

1. Loads the `JobPost` by ID
2. Calls `FakeJobDetectionService::check($job)`
3. Updates the job with: `risk_score`, `risk_level`, `risk_reasons`, `model_version`, `checked_at`, `review_status = 'approved'`, `is_suspicious = (risk_level === 'high')`
4. Optionally notifies the recruiter via a `Notification` (type `job_safety_check`)

No queue worker is required — the posting request waits for detection to finish.

### 4.4 Recruiter Controller — `app/Http/Controllers/RecruiterJobsController.php`

**`store()`** — Create job → `CheckJobForFraud::dispatchSync($job->id, notify: true)` → returns JSON with `risk_level` and `risk_score`

**`update()`** — Update job → `CheckJobForFraud::dispatchSync($job->id, notify: true)` → re-scores the job

**`destroy()`** — Delete job (only if no applicants)

**`status()`** — Publish/close/reopen job status

The `row()` method includes `risk_level`, `risk_score`, `review_status` in the API response.

### 4.5 Migrations — `database/migrations/2026_12_13_000000_add_fake_job_detection_columns.php`

**`job_posts` table additions:**

| Column | Type | Description |
|--------|------|-------------|
| `risk_score` | unsignedTinyInteger, nullable | 0-100 fake risk score |
| `risk_level` | enum(low,medium,high), nullable | Risk classification |
| `risk_reasons` | JSON, nullable | Array of triggered reasons |
| `review_status` | enum(pending,approved,rejected), default 'approved' | Review status |
| `model_version` | string, nullable | ML model version used |
| `checked_at` | timestamp, nullable | When detection last ran |

**`job_reports` table (new):**

| Column | Type | Description |
|--------|------|-------------|
| `id` | id | Primary key |
| `job_post_id` | foreignId → job_posts | Reported job |
| `user_id` | foreignId → users | Candidate who reported |
| `reason` | enum(asked_for_money,fake_company,wrong_info,other) | Report reason |
| `note` | text, nullable | Free-text note |
| `status` | enum(pending,confirmed,dismissed), default 'pending' | Report resolution |
| `reviewed_at` | timestamp, nullable | When reviewed |
| `reviewed_by` | foreignId → recruiters, nullable | Who reviewed |
| `unique(job_post_id, user_id)` | — | One report per user per job |
| `timestamps` | — | Created/updated |

---

## 5. Recruiter Flow

1. Recruiter logs in and goes to the jobs page
2. Clicks "Post a job" / fills the job form (title, location, type, salary, description, skills)
3. Clicks "Publish" — `POST /recruiter/jobs`
4. `RecruiterJobsController@store` creates the `JobPost`
5. `CheckJobForFraud::dispatchSync()` runs detection synchronously:
   - Calls FastAPI `/predict` (or fallback rules if API down)
   - Saves `risk_score`, `risk_level`, `risk_reasons`, `is_suspicious` to the job
   - Sends a notification to the recruiter
6. Response returns JSON including `job.risk_score` and `job.risk_level`
7. The job is immediately visible (open/draft) — **not blocked** by risk score

Recruiter can also update a job → re-triggers detection.

---

## 6. Candidate Flow

### 6.1 Browsing Jobs — `resources/views/candidate/jobs/index.blade.php`

- All open jobs are listed with filters (search, category, district, type including "Remote")
- Each job card shows a risk chip: `Fake risk score: X%` (or "checking" if unscored)
- High-risk jobs are **not hidden** — score is shown for transparency

### 6.2 Job Details — `resources/views/candidate/jobs/show.blade.php`

- Full job details including salary (displayed as "TK X – TK Y")
- Risk score chip shown prominently
- "Apply now" button
- "Report job" button → opens report modal

### 6.3 Dashboard Recommendations — `resources/views/candidate/dashboard.blade.php`

- "Recommended for you" section shows up to 6 jobs ranked by match score
- **Fake jobs excluded**: jobs with `risk_score >= 50` OR `is_suspicious = true` are filtered out
- Clicking a recommended job title opens the job details page

### 6.4 Reporting a Job

1. Candidate clicks "Report job" on a job card or details page
2. Opens a modal with reason options: `asked_for_money`, `fake_company`, `wrong_info`, `other` + optional note
3. `POST /candidate/jobs/{job}/report` → `CandidateJobsController@report`
4. Creates a `JobReport` with `status = 'pending'`
5. **Auto-escalation**: when report count reaches `report_threshold` (default 3), a notification is sent to the recruiter

### 6.5 Candidate Side — All Fake Job Detection Features

| Feature | Where it appears | Behavior |
|---------|-----------------|----------|
| **Risk score chip on job cards** | `resources/views/candidate/jobs/index.blade.php` | Every open job card shows `Fake risk score: X%` (color-coded by risk level: low/medium/high) |
| **"Checking" label** | Job cards + details page | If `risk_score` is null, shows `Fake risk score: checking` until detection runs |
| **Risk score on details page** | `resources/views/candidate/jobs/show.blade.php` | Full job details page shows the risk score prominently with the match score |
| **Dashboard recommendations** | `resources/views/candidate/dashboard.blade.php` | "Recommended for you" filters OUT jobs with `risk_score >= 50` or `is_suspicious = true`. Clicking a recommended job title opens the details page (`candidate.jobs.show`) |
| **Salary display** | Job details page | Salary shown as `TK X – TK Y` (replaced Bangla `৳` symbol) |
| **Job type filter includes Remote** | Jobs index page | Filter dropdown includes `Remote` alongside Full-time/Part-time/Contract/Internship |
| **Location filter = Bangladesh districts** | Jobs index page | Location dropdown shows all 64 Bangladesh districts (from `config/jobsphere.php`) instead of all countries |
| **Job report modal** | Job card + details page | Candidate can report a suspicious job with reason + optional note |
| **Risk score in match score bar** | Job cards | Match score bar (0-100%) shown alongside risk score for each recommended job |

**Risk chip color coding** (in `public/style/candidate-dashboard.css`):
- `low` → green/teal
- `medium` → amber/orange
- `high` → crimson red (`#96171A`)

**Important:** High-risk jobs are **never hidden** from candidates. The risk score is informational only — candidates see every open job and can decide for themselves whether to apply.

---

## 8. Database Schema (Risk Columns)

Added to `job_posts` via migration `2026_12_13_000000_add_fake_job_detection_columns.php`:

```sql
ALTER TABLE job_posts
  ADD risk_score TINYINT UNSIGNED NULL AFTER is_suspicious,
  ADD risk_level ENUM('low','medium','high') NULL AFTER risk_score,
  ADD risk_reasons JSON NULL AFTER risk_level,
  ADD review_status ENUM('pending','approved','rejected') DEFAULT 'approved' AFTER risk_reasons,
  ADD model_version VARCHAR(255) NULL AFTER review_status,
  ADD checked_at TIMESTAMP NULL AFTER model_version;
```

New table `job_reports` for candidate reports.

---

## 9. Admin Label Export for Retraining

**Command:** `php artisan fakejob:export-labels --output=ml/data/admin_labels.csv`

`app/Console/Commands/FakeJobExportLabels.php`

Exports confirmed `JobReport` records (status = 'confirmed', reviewed_by not null) as CSV:
- Columns: `job_id, title, description, company_profile, location, admin_label, reviewed_by, reviewed_at, reason, note`
- `admin_label` is 'fake' for confirmed reports
- Output can be merged into `ml/data/local_scams.csv` and used to retrain the ML model

---

## 10. Environment Variables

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

## 11. Testing

### 10.1 Laravel Feature Tests — `tests/Feature/FakeJobDetectionTest.php`

| Test | What it verifies |
|------|------------------|
| `test_recruiter_post_calculates_score_synchronously` | Score calculated in response, no queue worker needed |
| `test_low_risk_job_visible_to_candidates` | Low-risk jobs visible to candidates |
| `test_high_risk_job_visible_with_fake_risk_score` | High-risk jobs visible with score chip |
| `test_medium_risk_pending_job_visible_with_score` | Medium-risk pending jobs visible with score |
| `test_unscored_job_is_visible_with_checking_label` | Unscoped jobs show "checking" label |
| `test_approved_medium_risk_job_visible_with_score` | Approved medium-risk jobs visible |
| `test_high_risk_job_details_are_visible_with_score` | Job details page shows score |
| `test_high_risk_job_is_in_candidate_dashboard_recommendations` | High-risk jobs appear in dashboard recommendations |
| `test_api_down_uses_fallback_rules` | Fallback rules when API is down |
| `test_candidate_can_report_job` | Candidate can report a job |
| `test_duplicate_report_prevented` | One report per user per job |
| `test_fake_job_admin_review_route_is_removed` | No admin review route (jobs not blocked) |
| `test_check_job_for_fraud_runs` | CheckJobForFraud job executes |
| `test_high_risk_job_does_not_require_admin_approval` | High-risk jobs auto-approved, no admin gate |

Run: `php artisan test --filter=FakeJobDetectionTest`

### 10.2 ML Tests — `ml/tests/`

| File | Purpose |
|------|---------|
| `ml/tests/test_rules.py` | Unit tests for `evaluate_rules()` |
| `ml/tests/test_api.py` | Tests for FastAPI `/health` and `/predict` |
| `ml/tests/test_train.py` | Tests for `train.py` preprocessing/training |

Run: `pytest ml/tests/`

### 10.3 Quick Smoke Test

```powershell
python ml/evaluate.py
```

Needs trained model at `ml/artifacts/model.joblib`. Runs 10 real + 10 fake samples through the model.

---

## 12. Key Design Decisions

| Decision | Rationale |
|----------|-----------|
| **Synchronous detection** (`dispatchSync`) | Recruiter gets the score immediately in the POST response; no queue worker needed |
| **Jobs never blocked** | Risk score is informational, not a gate. High-risk jobs stay visible so candidates can decide |
| **No admin review route** | Deliberately removed — no admin approval workflow for job posting |
| **Three-layer approach** | ML (global) + rules (Bangladesh-specific) + human reports (admin-confirmed) covers different scam patterns |
| **Auto-escalation at 3 reports** | Triggers recruiter notification when multiple candidates flag the same job |
| **Export labels for retraining** | Admin-confirmed reports feed back into ML training data (`local_scams.csv`) |

---

## 13. Quick Start Summary

```powershell
# 1. Start ML service
ml\run-ml.bat

# 2. Laravel .env has FAKEJOB_API_URL=http://localhost:8001 and FAKEJOB_API_KEY=dev-key-change-me

# 3. Run migrations
php artisan migrate

# 4. Recruiter posts a job → detection runs synchronously → risk score saved

# 5. Candidate browses jobs → sees risk score on cards → can report suspicious jobs

# 6. Admin exports confirmed labels → php artisan fakejob:export-labels → retrain ML
```
