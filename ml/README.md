# Fake Job Detection — ML Pipeline

## 1. Install Python
Install Python 3.10+ from https://python.org (check with `python --version`).

## 2. Dataset
The repository includes `ml/data/DataSet.csv`. You can train with it directly. Alternatively, download the **EMSCAD "Real / Fake Job Posting Prediction"** CSV from Kaggle and place it at:

```
ml/data/real_fake_job_postings.csv
```

Do NOT commit this file — it is in `.gitignore`.

Expected columns: `title, location, department, salary_range, company_profile, description, requirements, benefits, employment_type, required_experience, required_education, industry, function, telecommuting, has_company_logo, has_questions, fraudulent`
The `fraudulent` column accepts `0/1`, `t/f`, `true/false`, or `yes/no` labels.

## 3. Setup + train (Windows PowerShell)

```powershell
# Create venv
python -m venv .venv
.venv\Scripts\Activate.ps1

# Install dependencies
pip install -r ml/requirements.txt

# Train with the bundled dataset
python ml\train.py --data ml/data/DataSet.csv --out ml/artifacts

# Or train with the downloaded EMSCAD CSV
python ml\train.py --data ml/data/real_fake_job_postings.csv --out ml/artifacts
```

Or use the bundled batch file:

```powershell
ml\run-ml.bat
```

## 4. Run the API

```powershell
.venv\Scripts\Activate.ps1
$env:FAKEJOB_API_KEY="dev-key-change-me"
.venv\Scripts\uvicorn ml.api:app --port 8001
```

Laravel calculates the risk score synchronously when a recruiter posts or updates a job; no queue worker is needed. The posting request waits for the detector to finish. Candidate job listings show every open job with its automated fake-risk score (0-100). High-risk jobs are not hidden or held for admin approval. A score is a warning estimate, not proof that a job is fake.

API endpoints:
- `GET  /health` — service health + model status
- `POST /predict` — JSON body with job fields, returns `score`, `risk_level`, `reasons`, `model_version`

## 5. Files

| File | Purpose |
|------|---------|
| `ml/train.py` | Preprocessing, TF-IDF + handcrafted features, training, validation-set threshold tuning, held-out test evaluation, saves `model.joblib` + `metadata.json` |
| `ml/evaluate.py` | Quick test: runs 10 real + 10 fake sample posts through the saved model |
| `ml/rules.py` | Rule-based scam detector (fees, WhatsApp, free email, unverified recruiter, etc.) |
| `ml/api.py` | FastAPI microservice wrapping ML + rules |
| `ml/run-ml.bat` | Windows one-click setup + train + serve |
| `ml/data/local_scams.csv` | Template Bangladesh-style scam examples (extend this) |
| `ml/artifacts/` | Saved model + metadata (gitignored) |

## 6. Thresholds
- `medium_threshold` and `high_threshold` classify the risk level; they do not hide jobs or require admin approval
- High-risk threshold is tuned on the validation split to meet the fake-job recall target; metrics are reported on the held-out test split

## 7. Note on local scams
The EMSCAD dataset is international. Bangladesh scams (registration fee, WhatsApp-only, "earn 5000/day") are captured in `ml/data/local_scams.csv` and merged into training when present. Admin-confirmed reports should be added here over time to improve local detection.

## 8. Run tests (Phase 2)

```powershell
.venv\Scripts\Activate.ps1
pip install pytest
pytest ml/tests/
```

Run a specific file:

```powershell
pytest ml/tests/test_rules.py -v
pytest ml/tests/test_api.py -v
```

Quick end-to-end smoke test (needs trained model at `ml/artifacts/model.joblib`):

```powershell
python ml/evaluate.py
```

