"""FastAPI microservice for fake job detection.

Run:
    uvicorn ml.api:app --port 8001
    # or on Windows:
    run-ml.bat
"""

from __future__ import annotations

import json
import os
from pathlib import Path
from typing import Optional

import joblib
import numpy as np
import pandas as pd
from fastapi import FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

from ml.rules import evaluate_rules

ART_DIR = Path("ml/artifacts")
MODEL_PATH = ART_DIR / "model.joblib"
META_PATH = ART_DIR / "metadata.json"

API_KEY = os.getenv("FAKEJOB_API_KEY", "dev-key-change-me")

# Load model once at startup
_model = None
_meta = {}
_model_version = "fallback-rules"
_medium_threshold = 0.40
_high_threshold = 0.70


def _load_model():
    global _model, _meta, _model_version, _medium_threshold, _high_threshold
    if MODEL_PATH.exists():
        _model = joblib.load(MODEL_PATH)
        _model_version = "v1.0"
        if META_PATH.exists():
            _meta = json.loads(META_PATH.read_text(encoding="utf-8"))
            _medium_threshold = float(_meta.get("thresholds", {}).get("medium", 0.40))
            _high_threshold = float(_meta.get("thresholds", {}).get("high", 0.70))
            _model_version = _meta.get("model_version", "v1.0")
    else:
        _model = None


_load_model()

app = FastAPI(title="Fake Job Detection API", version="1.0.0")


class JobInput(BaseModel):
    title: str = Field(..., max_length=200)
    description: str = Field(..., max_length=10000)
    company_profile: str = Field(default="", max_length=5000)
    website: str = Field(default="", max_length=500)
    email: str = Field(default="", max_length=200)
    location: str = Field(default="", max_length=100)
    salary_min: Optional[int] = Field(default=None, ge=0)
    salary_max: Optional[int] = Field(default=None, ge=0)
    has_company_logo: bool = Field(default=False)
    recruiter_verified: bool = Field(default=False)


def _ml_probability(job: JobInput) -> float:
    """Return ML fake probability (0-1), or None if model unavailable."""
    if _model is None:
        return None
    try:
        text = f"{job.title} {job.location} {job.company_profile} {job.description}"
        df = pd.DataFrame([{
            "text": text,
            "has_company_profile": int(bool(job.company_profile.strip())),
            "has_company_logo": int(job.has_company_logo),
            "has_questions": 0,
            "telecommuting": 0,
            "desc_len": len(job.description),
            "req_len": 0,
            "exclamation_count": job.description.count("!"),
            "allcaps_ratio": 0.0,
            "url_count": 0,
            "email_count": 0,
            "free_email": 0,
            "scam_word_count": 0,
        }])
        return float(_model.predict_proba(df)[:, 1][0])
    except Exception:
        return None


def _risk_level(score: float) -> str:
    if score >= _high_threshold * 100:
        return "high"
    if score >= _medium_threshold * 100:
        return "medium"
    return "low"


@app.get("/health")
def health():
    return {
        "status": "ok",
        "model_loaded": _model is not None,
        "model_version": _model_version,
        "thresholds": {"medium": _medium_threshold, "high": _high_threshold},
    }


@app.post("/predict")
def predict(job: JobInput, x_api_key: Optional[str] = Header(None)):
    # Simple shared-secret check
    if x_api_key != API_KEY:
        raise HTTPException(status_code=401, detail="Invalid API key")

    # Rule-based evaluation
    rule_res = evaluate_rules(
        title=job.title,
        description=job.description,
        company_profile=job.company_profile,
        website=job.website,
        email=job.email,
        has_company_logo=job.has_company_logo,
        recruiter_verified=job.recruiter_verified,
    )
    rule_score = rule_res["score"]
    rule_reasons = rule_res["reasons"]

    # ML probability
    ml_prob = _ml_probability(job)
    ml_score = int((ml_prob or 0) * 100) if ml_prob is not None else 0

    # Final score: weighted blend (60% ML, 40% rules) — but if ML missing, use rules only
    if ml_prob is not None:
        final_score = int(round(0.60 * ml_score + 0.40 * rule_score))
        sources = ["ml", "rules"]
    else:
        final_score = rule_score
        sources = ["rules-fallback"]

    # Combine reasons (dedupe, keep rule reasons + top ML signal if any)
    reasons = list(dict.fromkeys(rule_reasons))
    if ml_prob is not None and ml_prob >= 0.5:
        reasons.insert(0, "ML model flagged as suspicious")

    risk_level = _risk_level(final_score / 100.0)

    return {
        "score": final_score,
        "risk_level": risk_level,
        "reasons": reasons,
        "model_version": _model_version if _model else "fallback-rules",
        "ml_probability": round(ml_prob, 4) if ml_prob is not None else None,
        "rule_score": rule_score,
        "sources": sources,
    }


if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="0.0.0.0", port=8001)
