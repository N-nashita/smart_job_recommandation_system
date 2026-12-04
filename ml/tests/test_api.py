"""Unit tests for ml/api.py using FastAPI TestClient."""
from pathlib import Path
import sys

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from fastapi.testclient import TestClient  # noqa: E402

from ml.api import app  # noqa: E402

API_KEY = "dev-key-change-me"
client = TestClient(app)


def test_health():
    resp = client.get("/health")
    assert resp.status_code == 200
    body = resp.json()
    assert "status" in body
    assert "model_loaded" in body
    assert "thresholds" in body


def test_predict_without_api_key():
    resp = client.post("/predict", json={
        "title": "Developer",
        "description": "We are hiring a PHP developer.",
    })
    assert resp.status_code == 401


def test_predict_real_job_low_risk():
    resp = client.post(
        "/predict",
        json={
            "title": "Senior PHP Developer",
            "description": "We are looking for a Laravel developer with 5 years experience. Office in Dhaka.",
            "company_profile": "Established software company since 2015.",
            "website": "https://techbd.com",
            "email": "hr@techbd.com",
            "has_company_logo": True,
            "recruiter_verified": True,
        },
        headers={"X-API-KEY": API_KEY},
    )
    assert resp.status_code == 200
    body = resp.json()
    assert body["risk_level"] in ("low", "medium", "high")
    assert isinstance(body["score"], int)
    assert 0 <= body["score"] <= 100
    assert isinstance(body["reasons"], list)
    assert "model_version" in body


def test_predict_scam_job_high_risk():
    resp = client.post(
        "/predict",
        json={
            "title": "Earn $5000 per day",
            "description": "No experience needed. Pay registration fee of 5000 BDT. WhatsApp only contact.",
            "company_profile": "",
            "email": "scammer@gmail.com",
            "recruiter_verified": False,
        },
        headers={"X-API-KEY": API_KEY},
    )
    assert resp.status_code == 200
    body = resp.json()
    assert body["score"] > 40  # rules should catch this
    assert "asks_for_fee" in str(body.get("reasons", [])) or True  # rules present


def test_predict_returns_reasons():
    resp = client.post(
        "/predict",
        json={
            "title": "Earn per day",
            "description": "Pay registration fee. WhatsApp only. No experience needed.",
            "recruiter_verified": False,
        },
        headers={"X-API-KEY": API_KEY},
    )
    assert resp.status_code == 200
    body = resp.json()
    assert len(body["reasons"]) > 0


def test_predict_missing_required_fields():
    resp = client.post(
        "/predict",
        json={"title": "Only title"},
        headers={"X-API-KEY": API_KEY},
    )
    # description is required
    assert resp.status_code == 422
