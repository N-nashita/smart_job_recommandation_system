# Smart Job Recommendation System — Summary

## Candidate Workflow

| Feature | Route | File | What it does |
|---------|-------|------|--------------|
| Login | `GET /candidate/login` | `resources/views/auth/candidate-login.blade.php` | Candidate login |
| Register | `GET /candidate/register` | `resources/views/auth/candidate-register.blade.php` | Register with phone `+880 1XXXXXXXXX` |
| Profile | `GET /candidate/profile` | `candidate/profile/edit.blade.php` | Edit profile, 18-field completeness tracker |
| Jobs | `GET /candidate/jobs` | `candidate/jobs/index.blade.php` | Browse jobs with filters (search, category, district, type incl. Remote) |
| Job Details | `GET /candidate/jobs/{job}` | `candidate/jobs/show.blade.php` | Full job details, salary as `TK X–Y`, risk score chip |
| Apply | `POST /candidate/jobs/{job}/apply` | `CandidateApplicationsController` | Apply to a job |
| Applications | `GET /candidate/applications` | `candidate/applications/index.blade.php` | View all applications |
| Saved Jobs | `GET /candidate/saved` | `candidate/saved/index.blade.php` | Toggle save/unsave jobs |
| Interviews | `GET /candidate/interviews` | `candidate/interviews/index.blade.php` | Accept/reject interviews |
| Notifications | `GET /candidate/notifications` | `candidate/notifications/index.blade.php` | View + mark as read |
| CV | `GET /candidate/profile/cv` | `candidate/profile/cv.blade.php` | Classic / Modern / Europass templates, Print PDF |
| Dashboard | `GET /candidate/dashboard` | `candidate/dashboard.blade.php` | Stats + recommended jobs (fake jobs excluded) |
| Change Password | `GET/PATCH /candidate/password` | `candidate/profile/password.blade.php` | From sidebar name/email box |

**Sidebar:** `resources/views/partials/candidate-sidebar.blade.php` — Dashboard, Jobs, Applications, Saved Jobs, Interviews, Profile, Change password, Log out. Name/email box links to password page.

**Theme:** Crimson `#96171A` (`--accent-deep`), hardcoded `/style/` CSS paths, all English (no Bangla/Banglish), default avatar SVG fallback.

---

## Fake Job Detection

### Architecture
Laravel `FakeJobDetectionService` → FastAPI microservice (port 8001) → ML model + Rule layer. Falls back to PHP rules if API down.

### Three Layers
| Layer | Catches | File |
|-------|---------|------|
| ML Model | Global EMSCAD patterns | `ml/train.py`, `ml/api.py` |
| Rule Layer | Bangladesh scams (fees, WhatsApp, free email) | `ml/rules.php` + `fallbackCheck()` |
| Human Review | Candidate reports | `JobReport` model → export labels → retraining |

**Key rule:** Jobs are **never blocked or hidden** by risk score. Score is informational only.

### Recruiter Flow
Post job → `CheckJobForFraud::dispatchSync()` → FastAPI `/predict` → saves `risk_score`, `risk_level`, `risk_reasons`, `is_suspicious` → notifies recruiter.

### Candidate Flow
- Job cards show risk chip: `Fake risk score: X%` (low=green, medium=amber, high=crimson)
- Unscored jobs show "checking"
- Dashboard recommendations exclude `risk_score >= 50` or `is_suspicious = true`
- Report job → `JobReport` (pending). Auto-escalates to recruiter at 3 reports

### Database (migration `2026_12_13_000000_add_fake_job_detection_columns.php`)
- `job_posts`: `risk_score`, `risk_level`, `risk_reasons`, `review_status`, `model_version`, `checked_at`
- `job_reports`: `job_post_id`, `user_id`, `reason`, `note`, `status`, `reviewed_by`

### Env
```env
FAKEJOB_API_URL=http://localhost:8001
FAKEJOB_API_KEY=dev-key-change-me
FAKEJOB_MEDIUM_THRESHOLD=40
FAKEJOB_HIGH_THRESHOLD=70
FAKEJOB_REPORT_THRESHOLD=3
```

### Testing
- Laravel: `php artisan test --filter=FakeJobDetectionTest` (13 tests)
- ML: `pytest ml/tests/`
- Smoke: `python ml/evaluate.py`
