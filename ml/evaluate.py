"""Quick evaluation: run 10 real + 10 fake posts through the saved model."""
from __future__ import annotations

import json
from pathlib import Path

import joblib
import pandas as pd

ART = Path("ml/artifacts")
MODEL_PATH = ART / "model.joblib"
META_PATH = ART / "metadata.json"


def load_model():
    if not MODEL_PATH.exists():
        print(f"Model not found at {MODEL_PATH}. Run train.py first.")
        return None, None
    pipe = joblib.load(MODEL_PATH)
    meta = json.loads(META_PATH.read_text(encoding="utf-8")) if META_PATH.exists() else {}
    return pipe, meta


def predict(pipe, text: str) -> float:
    df = pd.DataFrame([{"text": text,
                        "has_company_profile": 0, "has_company_logo": 0,
                        "has_questions": 0, "telecommuting": 0,
                        "desc_len": len(text), "req_len": 0,
                        "exclamation_count": text.count("!"),
                        "allcaps_ratio": 0.0, "url_count": 0,
                        "email_count": 0, "free_email": 0,
                        "scam_word_count": 0}])
    return float(pipe.predict_proba(df)[:, 1][0])


SAMPLES = [
    # Real jobs
    ("Senior PHP Developer", "We are looking for a Senior PHP Developer with 5+ years of Laravel experience. Join our engineering team in Dhaka. Competitive salary and benefits.", 0),
    ("Frontend React Developer", "React frontend developer role. Remote work available. Requires JavaScript, HTML, CSS. Health insurance provided.", 0),
    ("UX/UI Designer", "Design mobile and web interfaces. Figma proficiency required. Portfolio review.", 0),
    ("DevOps Engineer", "Manage AWS infrastructure, CI/CD pipelines, Docker/Kubernetes. On-call rotation.", 0),
    ("Accountant", "Handle monthly closing, tax filing, audit support. B.Com degree required.", 0),
    ("Sales Executive", "Field sales for FMCG products. Motorcycle and fuel allowance provided.", 0),
    ("Teacher", "English medium school, grades 6-10. Bachelor's in Education preferred.", 0),
    ("Nurse", "Hospital nursing position. Shift work. BSc Nursing required.", 0),
    ("Civil Engineer", "Site supervision for building construction. Degree in Civil Engineering.", 0),
    ("Content Writer", "Write blog posts and web content. SEO knowledge a plus.", 0),
    # Fake / scam jobs
    ("Earn $5000 per day", "No experience needed. Work from home. Pay registration fee of $50 to start. WhatsApp only.", 1),
    ("Data Entry - Urgent", "Earn $300 daily. No skills required. Pay processing fee to get started. Telegram contact only.", 1),
    ("Fake Bank Job", "Government bank job guarantee. Pay registration fee. Limited seats. Call now.", 1),
    ("Visa Abroad Job", "Work in Canada/UK. No IELTS needed. Pay processing fee for visa. WhatsApp us.", 1),
    ("Registration Fee Job", "Join our company. Pay $100 registration fee. Start earning immediately.", 1),
    ("Earn Per Day", "Make $200 per day from home. No investment. WhatsApp only contact.", 1),
    ("Processing Fee", "Job offer confirmed. Pay $25 processing fee for documents. Urgent.", 1),
    ("WhatsApp Only", "High paying job. Contact on WhatsApp only. No interview needed.", 1),
    ("Training Fee", "Free training then job. Pay $150 training fee. Guaranteed placement.", 1),
    ("Deposit Scam", "Security deposit required before joining. Refundable after 3 months. WhatsApp.", 1),
]


def main():
    pipe, meta = load_model()
    if pipe is None:
        return

    print(f"Model version: {meta.get('model_version', 'unknown')}")
    print(f"Thresholds: medium={meta.get('thresholds', {}).get('medium', 'N/A')}, high={meta.get('thresholds', {}).get('high', 'N/A')}")
    print()

    for title, desc, expected in SAMPLES:
        text = f"{title}. {desc}"
        prob = predict(pipe, text)
        thr = meta.get("thresholds", {})
        med = thr.get("medium", 0.5)
        high = thr.get("high", 0.7)
        if prob >= high:
            level = "HIGH"
        elif prob >= med:
            level = "MEDIUM"
        else:
            level = "LOW"
        mark = "OK" if (expected == 1 and level in ("MEDIUM", "HIGH")) or (expected == 0 and level == "LOW") else "CHECK"
        print(f"[{mark}] p={prob:.3f} {level:6s} | expected={'fake' if expected else 'real'} | {title}")


if __name__ == "__main__":
    main()
