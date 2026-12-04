r"""Train fake-job detection model.

Usage (Windows PowerShell):
    python -m venv .venv
    .venv\Scripts\Activate.ps1
    pip install -r ml/requirements.txt
    python ml/train.py --data ml/data/DataSet.csv --out ml/artifacts

Place the EMSCAD Kaggle CSV at ml/data/real_fake_job_postings.csv (do NOT commit it).
A small local_scams.csv template is provided for Bangladesh-style scam examples.
"""

from __future__ import annotations

import argparse
import json
import re
from datetime import datetime, timezone
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from sklearn.compose import ColumnTransformer
from sklearn.impute import SimpleImputer
from sklearn.linear_model import LogisticRegression
from sklearn.model_selection import StratifiedKFold, train_test_split
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import FunctionTransformer, StandardScaler
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics import (
    classification_report,
    confusion_matrix,
    f1_score,
    precision_recall_curve,
    roc_auc_score,
    average_precision_score,
)

try:
    from sklearn.svm import LinearSVC
    from sklearn.calibration import CalibratedClassifierCV
    HAS_SVC = True
except Exception:  # pragma: no cover
    HAS_SVC = False

try:
    from sklearn.ensemble import RandomForestClassifier
    HAS_RF = True
except Exception:  # pragma: no cover
    HAS_RF = False


# ---------------------------------------------------------------------------
# Constants
# ---------------------------------------------------------------------------
TEXT_COLUMNS = [
    "title", "location", "department", "salary_range", "company_profile",
    "description", "requirements", "benefits", "employment_type",
    "required_experience", "required_education", "industry", "function",
]
BOOL_COLS = ["telecommuting", "has_company_logo", "has_questions"]
LABEL_COL = "fraudulent"

FREE_EMAIL_DOMAINS = {"gmail.com", "yahoo.com", "yahoo.co.in", "outlook.com",
                      "hotmail.com", "live.com", "aol.com", "protonmail.com"}

SCAM_KEYWORDS = [
    "registration fee", "processing fee", "deposit", "pay to join",
    "earn per day", "earn $5000", "earn 5000", "no experience needed",
    "work from home", "urgent hiring", "whatsapp", "telegram",
    "visa", "abroad", "government job", "bank job", "training fee",
    "security deposit", "refundable", "whatsapp only",
]


# ---------------------------------------------------------------------------
# Preprocessing
# ---------------------------------------------------------------------------
def clean_text(s: str) -> str:
    if not isinstance(s, str):
        return ""
    s = re.sub(r"<[^>]+>", " ", s)          # strip HTML
    s = re.sub(r"http\S+|www\.\S+", " URL ", s, flags=re.I)
    s = re.sub(r"\S+@\S+", " EMAIL ", s)
    s = s.lower()
    s = re.sub(r"[^a-z0-9\s]", " ", s)
    s = re.sub(r"\s+", " ", s).strip()
    return s


def normalize_label(value) -> int:
    if isinstance(value, (bool, np.bool_)):
        return int(value)

    normalized = str(value).strip().lower()
    labels = {
        "0": 0,
        "0.0": 0,
        "false": 0,
        "f": 0,
        "no": 0,
        "1": 1,
        "1.0": 1,
        "true": 1,
        "t": 1,
        "yes": 1,
    }
    if normalized not in labels:
        raise ValueError(
            f"Unsupported {LABEL_COL} label {value!r}; expected 0/1, "
            "true/false, t/f, or yes/no."
        )
    return labels[normalized]


def build_dataframe(df: pd.DataFrame) -> pd.DataFrame:
    df = df.copy()

    # Merge text fields
    text_parts = []
    for col in TEXT_COLUMNS:
        if col in df.columns:
            text_parts.append(df[col].fillna("").astype(str).apply(clean_text))
        else:
            text_parts.append(pd.Series([""] * len(df)))
    df["text"] = pd.concat(text_parts, axis=1).agg(" ".join, axis=1)

    # Handcrafted features
    df["has_company_profile"] = df.get("company_profile", pd.Series([""] * len(df))).apply(lambda x: int(str(x).strip() != ""))
    df["has_company_logo"] = df.get("has_company_logo", pd.Series([0] * len(df))).apply(lambda x: int(bool(x)) if not pd.isna(x) else 0)
    df["has_questions"] = df.get("has_questions", pd.Series([0] * len(df))).apply(lambda x: int(bool(x)) if not pd.isna(x) else 0)

    desc = df.get("description", pd.Series([""] * len(df))).fillna("").astype(str)
    req = df.get("requirements", pd.Series([""] * len(df))).fillna("").astype(str)
    df["desc_len"] = desc.apply(len)
    df["req_len"] = req.apply(len)
    df["exclamation_count"] = desc.apply(lambda s: s.count("!"))
    df["allcaps_ratio"] = desc.apply(lambda s: len(re.findall(r"[A-Z]{3,}", s)) / max(len(s.split()), 1))
    df["url_count"] = desc.apply(lambda s: len(re.findall(r"http\S+|www\.\S+", s, flags=re.I)))
    df["email_count"] = desc.apply(lambda s: len(re.findall(r"\S+@\S+", s)))

    def free_email(s: str) -> int:
        m = re.findall(r"\S+@(\S+)", s)
        return int(any(d.lower() in FREE_EMAIL_DOMAINS for d in m))
    df["free_email"] = desc.apply(free_email)

    def scam_word_count(s: str) -> int:
        low = s.lower()
        return sum(1 for kw in SCAM_KEYWORDS if kw in low)
    df["scam_word_count"] = desc.apply(scam_word_count)

    # Numeric booleans
    for c in BOOL_COLS:
        if c in df.columns:
            df[c] = df[c].apply(lambda x: int(bool(x)) if not pd.isna(x) else 0)
        else:
            df[c] = 0

    # Drop rows without label or text
    if LABEL_COL in df.columns:
        df = df[df[LABEL_COL].notna()]
        df[LABEL_COL] = df[LABEL_COL].apply(normalize_label)
    df = df[df["text"].str.strip().str.len() > 0]

    return df.reset_index(drop=True)


# ---------------------------------------------------------------------------
# Model building
# ---------------------------------------------------------------------------
def build_pipeline(model_name: str = "logreg") -> Pipeline:
    text_tfidf = TfidfVectorizer(
        ngram_range=(1, 2),
        max_features=20000,
        min_df=2,
        stop_words="english",
    )

    numeric_cols = [
        "has_company_profile", "has_company_logo", "has_questions",
        "telecommuting", "desc_len", "req_len", "exclamation_count",
        "allcaps_ratio", "url_count", "email_count", "free_email",
        "scam_word_count",
    ]

    preprocessor = ColumnTransformer(
        transformers=[
            ("text", text_tfidf, "text"),
            ("num", Pipeline([
                ("impute", SimpleImputer(strategy="constant", fill_value=0)),
                ("scale", StandardScaler(with_mean=False)),
            ]), numeric_cols),
        ],
        remainder="drop",
        sparse_threshold=0.3,
    )

    if model_name == "logreg":
        clf = LogisticRegression(class_weight="balanced", max_iter=2000, n_jobs=-1)
    elif model_name == "svc" and HAS_SVC:
        base = LinearSVC(class_weight="balanced", max_iter=2000)
        clf = CalibratedClassifierCV(base, cv=3)
    elif model_name == "rf" and HAS_RF:
        clf = RandomForestClassifier(n_estimators=300, class_weight="balanced",
                                     n_jobs=-1, random_state=42)
    else:
        clf = LogisticRegression(class_weight="balanced", max_iter=2000, n_jobs=-1)

    return Pipeline([
        ("prep", preprocessor),
        ("clf", clf),
    ])


# ---------------------------------------------------------------------------
# Threshold tuning
# ---------------------------------------------------------------------------
def tune_thresholds(y_true, prob_fake, target_recall=0.85):
    """Choose the highest threshold that still meets the target fake recall."""
    _, recall, thresholds = precision_recall_curve(y_true, prob_fake)

    # The final precision/recall values have no corresponding threshold.
    eligible = thresholds[recall[:-1] >= target_recall]
    best_thr = float(eligible[-1]) if len(eligible) else 0.5

    medium_threshold = float(np.clip(best_thr * 0.6, 0.0, 1.0))
    high_threshold = float(np.clip(best_thr, 0.0, 1.0))
    return medium_threshold, high_threshold


# ---------------------------------------------------------------------------
# Explainability (linear model coefficients)
# ---------------------------------------------------------------------------
def explain_linear(pipe: Pipeline, top_n: int = 15) -> dict:
    clf = pipe.named_steps["clf"]
    prep = pipe.named_steps["prep"]

    if not hasattr(clf, "coef_"):
        return {}

    coef = clf.coef_[0]
    feature_names = []

    # Text features from TF-IDF
    text_pipe = prep.named_transformers_["text"]
    tfidf_feature_names = text_pipe.get_feature_names_out()
    feature_names.extend([f"tfidf:{n}" for n in tfidf_feature_names])

    # Numeric features
    num_pipe = prep.named_transformers_["num"]
    numeric_cols = [
        "has_company_profile", "has_company_logo", "has_questions",
        "telecommuting", "desc_len", "req_len", "exclamation_count",
        "allcaps_ratio", "url_count", "email_count", "free_email",
        "scam_word_count",
    ]
    feature_names.extend([f"num:{n}" for n in numeric_cols])

    coef_df = pd.DataFrame({"feature": feature_names, "coef": coef})
    coef_df = coef_df.reindex(coef_df["coef"].abs().sort_values(ascending=False).index)

    top_positive = coef_df.head(top_n).to_dict("records")
    top_negative = coef_df.tail(top_n).iloc[::-1].to_dict("records")
    return {"top_fake_indicators": top_positive, "top_real_indicators": top_negative}


# ---------------------------------------------------------------------------
# Main
# ---------------------------------------------------------------------------
def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--data", required=True, help="Path to job-postings CSV")
    parser.add_argument("--out", default="ml/artifacts", help="Output artifact dir")
    parser.add_argument("--model", default="logreg", choices=["logreg", "svc", "rf"])
    args = parser.parse_args()

    data_path = Path(args.data)
    out_dir = Path(args.out)
    out_dir.mkdir(parents=True, exist_ok=True)

    print(f"[1/7] Loading dataset: {data_path}")
    df = pd.read_csv(data_path)

    # Merge local scams if present
    local_path = Path("ml/data/local_scams.csv")
    if local_path.exists():
        print(f"[1/7] Merging local scams: {local_path}")
        local = pd.read_csv(local_path)
        # Normalize columns to match EMSCAD schema where possible
        col_map = {}
        for c in local.columns:
            lc = c.lower().strip()
            if lc in TEXT_COLUMNS + BOOL_COLS + [LABEL_COL]:
                col_map[c] = lc
        local = local.rename(columns=col_map)
        for c in TEXT_COLUMNS:
            if c not in local.columns:
                local[c] = ""
        for c in BOOL_COLS:
            if c not in local.columns:
                local[c] = 0
        if LABEL_COL not in local.columns:
            local[LABEL_COL] = 1
        df = pd.concat([df, local[[c for c in df.columns if c in local.columns]]], ignore_index=True)

    print(f"[2/7] Preprocessing {len(df)} rows...")
    df = build_dataframe(df)
    print(f"    After cleaning: {len(df)} rows, fake={int(df[LABEL_COL].sum())}, real={int((df[LABEL_COL]==0).sum())}")

    train_val, test = train_test_split(
        df, test_size=0.2, stratify=df[LABEL_COL], random_state=42
    )
    train, validation = train_test_split(
        train_val,
        test_size=0.2,
        stratify=train_val[LABEL_COL],
        random_state=42,
    )

    print(f"[3/7] Training {args.model} pipeline...")
    pipe = build_pipeline(args.model)
    pipe.fit(train, train[LABEL_COL])

    print("[4/7] Tuning thresholds on validation set...")
    validation_prob = pipe.predict_proba(validation)[:, 1]
    medium_thr, high_thr = tune_thresholds(validation[LABEL_COL], validation_prob)

    print("[5/7] Evaluating on held-out test set...")
    y_test = test[LABEL_COL]
    y_prob = pipe.predict_proba(test)[:, 1]
    y_pred = (y_prob >= 0.5).astype(int)

    report = classification_report(
        y_test,
        y_pred,
        labels=[0, 1],
        target_names=["real", "fake"],
        output_dict=True,
        zero_division=0,
    )
    print(classification_report(
        y_test, y_pred, labels=[0, 1], target_names=["real", "fake"], zero_division=0
    ))
    cm = confusion_matrix(y_test, y_pred)
    print("Confusion matrix (real, fake):\n", cm)

    pr_auc = average_precision_score(y_test, y_prob)
    roc_auc = roc_auc_score(y_test, y_prob)
    f1 = f1_score(y_test, y_pred)
    print(f"PR-AUC: {pr_auc:.4f}  ROC-AUC: {roc_auc:.4f}  F1: {f1:.4f}")

    print(f"Medium threshold: {medium_thr:.4f}  High threshold: {high_thr:.4f}")

    print("[6/7] Explainability...")
    explanation = explain_linear(pipe)

    print(f"[7/7] Saving artifacts to {out_dir}...")
    joblib.dump(pipe, out_dir / "model.joblib")

    metadata = {
        "model_version": "v1.0",
        "trained_at": datetime.now(timezone.utc).isoformat(),
        "model_type": args.model,
        "train_rows": int(len(train)),
        "validation_rows": int(len(validation)),
        "test_rows": int(len(test)),
        "fake_count": int(df[LABEL_COL].sum()),
        "real_count": int((df[LABEL_COL] == 0).sum()),
        "metrics": {
            "precision_real": float(report["real"]["precision"]),
            "recall_real": float(report["real"]["recall"]),
            "f1_real": float(report["real"]["f1-score"]),
            "precision_fake": float(report["fake"]["precision"]),
            "recall_fake": float(report["fake"]["recall"]),
            "f1_fake": float(report["fake"]["f1-score"]),
            "pr_auc": float(pr_auc),
            "roc_auc": float(roc_auc),
            "f1_overall": float(f1),
        },
        "thresholds": {"medium": medium_thr, "high": high_thr},
        "explanation": explanation,
    }
    with open(out_dir / "metadata.json", "w", encoding="utf-8") as f:
        json.dump(metadata, f, indent=2, ensure_ascii=False)

    print("Done. Artifacts saved:")
    print(f"  {out_dir / 'model.joblib'}")
    print(f"  {out_dir / 'metadata.json'}")


if __name__ == "__main__":
    main()
