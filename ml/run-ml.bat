@echo off
setlocal EnableDelayedExpansion
cd /d "%~dp0.."

echo ========================================
echo  Fake Job Detection - ML Service Setup
echo ========================================

:: Check Python
python --version >nul 2>&1
if errorlevel 1 (
    echo ERROR: Python not found. Install Python 3.10+ from https://python.org
    pause
    exit /b 1
)

:: Create venv if missing
if not exist ".venv\Scripts\python.exe" (
    echo [1/4] Creating virtual environment...
    python -m venv .venv
)

:: Install dependencies
echo [2/4] Installing dependencies...
".venv\Scripts\pip.exe" install -r ml\requirements.txt
if errorlevel 1 (
    echo ERROR: Failed to install ML dependencies.
    pause
    exit /b 1
)

:: Train model if artifacts missing
if not exist "ml\artifacts\model.joblib" (
    set "DATASET=ml\data\DataSet.csv"
    if exist "ml\data\real_fake_job_postings.csv" set "DATASET=ml\data\real_fake_job_postings.csv"
    echo [3/4] Training model with !DATASET!...
    if not exist "!DATASET!" (
        echo ERROR: Dataset not found at ml/data/DataSet.csv or ml/data/real_fake_job_postings.csv
        echo Then re-run this script.
        pause
        exit /b 1
    ) else (
        ".venv\Scripts\python.exe" ml\train.py --data "!DATASET!" --out ml\artifacts
        if errorlevel 1 (
            echo ERROR: Model training failed.
            pause
            exit /b 1
        )
    )
) else (
    echo [3/4] Model already trained, skipping.
)

:: Start API
echo [4/4] Starting FastAPI on http://localhost:8001
set "FAKEJOB_API_KEY=dev-key-change-me"
".venv\Scripts\uvicorn.exe" ml.api:app --port 8001

pause
