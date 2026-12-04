"""Unit tests for ml/rules.py"""
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from ml.rules import evaluate_rules  # noqa: E402


def test_fee_triggers_high_weight():
    res = evaluate_rules(
        title="Data Entry Job",
        description="Pay registration fee of 5000 BDT to start working.",
        company_profile="A tech company",
        recruiter_verified=True,
    )
    assert res["score"] >= 35
    assert "asks_for_fee" in res["triggered_rules"]


def test_whatsapp_triggers():
    res = evaluate_rules(
        title="High paying job",
        description="Contact us on WhatsApp only for details.",
        recruiter_verified=True,
    )
    assert "messenger_contact" in res["triggered_rules"]


def test_unrealistic_earning_triggers():
    res = evaluate_rules(
        title="Earn per day",
        description="Earn $5000 per day no experience needed work from home.",
        recruiter_verified=True,
    )
    assert "unrealistic_earning" in res["triggered_rules"]


def test_free_email_triggers():
    res = evaluate_rules(
        title="Job opening",
        description="We are hiring a developer.",
        company_profile="Software company",
        email="hr@gmail.com",
        recruiter_verified=True,
    )
    assert "free_email" in res["triggered_rules"]


def test_real_job_low_score():
    res = evaluate_rules(
        title="Senior PHP Developer",
        description="We are looking for a Laravel developer with 5 years experience. Office in Dhaka.",
        company_profile="Established software company since 2015.",
        website="https://techbd.com",
        email="hr@techbd.com",
        has_company_logo=True,
        recruiter_verified=True,
    )
    assert res["score"] < 40
    assert res["score"] >= 0


def test_unverified_recruiter_adds_weight():
    verified = evaluate_rules(
        title="Job",
        description="We are hiring a developer.",
        company_profile="A company",
        recruiter_verified=True,
    )
    unverified = evaluate_rules(
        title="Job",
        description="We are hiring a developer.",
        company_profile="A company",
        recruiter_verified=False,
    )
    assert unverified["score"] > verified["score"]


def test_score_capped_at_100():
    res = evaluate_rules(
        title="Earn $5000/day",
        description="Pay registration fee deposit. WhatsApp only. No experience needed. Government job visa abroad. Earn per day urgent hiring.",
        company_profile="",
        recruiter_verified=False,
    )
    assert res["score"] <= 100


def test_reasons_are_strings():
    res = evaluate_rules(
        title="Scam job",
        description="Pay fee to join. WhatsApp only.",
        recruiter_verified=False,
    )
    assert all(isinstance(r, str) for r in res["reasons"])


def test_empty_input_returns_zero():
    res = evaluate_rules()
    assert res["score"] == 0
    assert res["triggered_rules"] == []
