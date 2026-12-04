"""Rule-based fake job detection layer.

Returns a list of triggered rules with weights, plus a combined rule score.
Designed to catch Bangladesh-style scams that the global EMSCAD dataset may miss.
"""

from __future__ import annotations

import re
from dataclasses import dataclass
from typing import Optional

FREE_EMAIL_DOMAINS = {"gmail.com", "yahoo.com", "yahoo.co.in", "outlook.com",
                      "hotmail.com", "live.com", "aol.com", "protonmail.com"}

SCAM_MONEY_WORDS = [
    "registration fee", "processing fee", "deposit", "pay to join",
    "pay to start", "training fee", "security deposit", "refundable",
    "upfront payment", "advance payment", "joining fee",
]
SCAM_EARN_WORDS = [
    "earn per day", "earn $5000", "earn 5000", "earn per hour",
    "daily income", "daily payment", "no experience needed",
    "no investment", "work from home", "urgent hiring",
]
SCAM_CONTACT = ["whatsapp", "telegram", "whatsapp only", "telegram only"]
SCAM_VISA = ["visa", "abroad", "foreign", "overseas", "canada", "uk job",
             "government job", "bank job"]


@dataclass
class RuleResult:
    key: str
    label: str
    weight: float
    triggered: bool
    detail: str = ""


def _has(text: str, keywords: list[str]) -> str | None:
    low = text.lower()
    for kw in keywords:
        if kw in low:
            return kw
    return None


def _email_domain(email: str) -> str | None:
    m = re.search(r"@([\w.-]+)", email or "")
    return m.group(1).lower() if m else None


def evaluate_rules(
    title: str = "",
    description: str = "",
    company_profile: str = "",
    website: str = "",
    email: str = "",
    has_company_logo: bool = False,
    recruiter_verified: bool = False,
) -> dict:
    """Run all scam rules. Returns dict with rules list, score (0-100), and reasons."""
    text = f"{title} {description} {company_profile}".lower()

    rules: list[RuleResult] = []

    # 1. Money / fee requests — highest weight
    kw = _has(text, SCAM_MONEY_WORDS)
    rules.append(RuleResult(
        "asks_for_fee", "Asks for money / fee / deposit",
        weight=35, triggered=bool(kw),
        detail=f"Matched: {kw}" if kw else "",
    ))

    # 2. Unrealistic earning claims
    kw = _has(text, SCAM_EARN_WORDS)
    rules.append(RuleResult(
        "unrealistic_earning", "Unrealistic earning claims",
        weight=30, triggered=bool(kw),
        detail=f"Matched: {kw}" if kw else "",
    ))

    # 3. WhatsApp / Telegram only contact
    kw = _has(text, SCAM_CONTACT)
    rules.append(RuleResult(
        "messenger_contact", "Contact only via WhatsApp/Telegram",
        weight=20, triggered=bool(kw),
        detail=f"Matched: {kw}" if kw else "",
    ))

    # 4. Free email domain while claiming business
    domain = _email_domain(email)
    is_free = domain in FREE_EMAIL_DOMAINS if domain else False
    has_profile = bool(company_profile.strip())
    rules.append(RuleResult(
        "free_email", "Free email domain with business profile",
        weight=15, triggered=is_free and has_profile,
        detail=f"Domain: {domain}" if is_free else "",
    ))

    # 5. No company website / website mismatch
    has_website = bool(website.strip())
    rules.append(RuleResult(
        "no_website", "No company website",
        weight=10, triggered=not has_website and has_profile,
        detail="",
    ))

    # 6. Short / thin description
    desc_len = len(description.strip())
    rules.append(RuleResult(
        "thin_description", "Very short description",
        weight=10, triggered=0 < desc_len < 60,
        detail=f"Length: {desc_len}",
    ))

    # 7. Excessive caps / exclamation
    exclamation_ratio = description.count("!") / max(len(description.split()), 1)
    caps_ratio = len(re.findall(r"[A-Z]{3,}", description)) / max(len(description.split()), 1)
    rules.append(RuleResult(
        "shouting", "Excessive caps / exclamation marks",
        weight=8, triggered=exclamation_ratio > 0.15 or caps_ratio > 0.2,
        detail=f"! ratio={exclamation_ratio:.2f}, caps={caps_ratio:.2f}",
    ))

    # 8. Recruiter not verified
    rules.append(RuleResult(
        "recruiter_unverified", "Recruiter company not verified",
        weight=12, triggered=not recruiter_verified,
        detail="",
    ))

    # 9. Visa / abroad / government job claims
    kw = _has(text, SCAM_VISA)
    rules.append(RuleResult(
        "visa_abroad", "Visa / abroad / government job claim",
        weight=15, triggered=bool(kw),
        detail=f"Matched: {kw}" if kw else "",
    ))

    triggered = [r for r in rules if r.triggered]
    raw_score = sum(r.weight for r in triggered)
    score = min(100, int(raw_score))

    return {
        "score": score,
        "rules": [
            {"key": r.key, "label": r.label, "weight": r.weight,
             "triggered": r.triggered, "detail": r.detail}
            for r in rules
        ],
        "triggered_rules": [r.key for r in triggered],
        "reasons": [r.label for r in triggered],
    }


if __name__ == "__main__":
    # Self-test
    cases = [
        ("Senior PHP Developer", "Laravel experience needed. Office in Dhaka.", "company@techbd.com", "https://techbd.com", True),
        ("Earn $5000/day", "No experience. Pay registration fee $50. WhatsApp only.", "gmail.com", "", False),
    ]
    for title, desc, email, web, verified in cases:
        res = evaluate_rules(title, desc, "", web, email, False, verified)
        print(f"score={res['score']} triggered={res['triggered_rules']}")
