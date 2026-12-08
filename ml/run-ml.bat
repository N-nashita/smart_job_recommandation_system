@echo off
setlocal EnableDelayedExpansion
cd /d "%~dp0.."

echo ========================================
echo  Fake Job Detection - ML Service Setup
echo ========================================

:: Check Python 3.14 (3.15 pre-release wheels are not available yet)
py -3.14 --version >nul 2>&1
if errorlevel 1 (
    echo ERROR: Python 3.14 not found. Install Python 3.12/3.13/3.14 from https://python.org
    pause
    exit /b 1
)

:: Create venv if missing
if not exist ".venv\Scripts\python.exe" (
    echo [1/4] Creating virtual environment...
    py -3.14 -m venv .venv
)

:: Install dependencies (pip.exe Device Guard e block, tai python -m pip)
echo [2/4] Installing dependencies...
".venv\Scripts\python.exe" -m pip install -r ml\requirements.txt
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
        echo ERROR: Dataset not found at ml\data\DataSet.csv or ml\data\real_fake_job_postings.csv
        pause
        exit /b 1
    )
    ".venv\Scripts\python.exe" ml\train.py --data "!DATASET!" --out ml\artifacts
    if errorlevel 1 (
        echo ERROR: Model training failed.
        pause
        exit /b 1
    )
) else (
    echo [3/4] Model already trained, skipping.
)

:: Start API
echo [4/4] Starting FastAPI on http://127.0.0.1:8002
set "FAKEJOB_API_KEY=dev-key-change-me"
".venv\Scripts\python.exe" -m uvicorn ml.api:app --host 127.0.0.1 --port 8002

pause