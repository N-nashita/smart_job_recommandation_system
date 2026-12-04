import csv
from pathlib import Path

import pandas as pd
import pytest

from ml.train import build_dataframe, normalize_label, tune_thresholds


@pytest.mark.parametrize(
    ("value", "expected"),
    [("t", 1), ("f", 0), ("true", 1), ("false", 0), (1, 1), (0, 0)],
)
def test_normalize_label_accepts_common_binary_labels(value, expected):
    assert normalize_label(value) == expected


def test_build_dataframe_normalizes_t_f_labels():
    df = pd.DataFrame(
        {
            "title": ["Scam job", "Real job"],
            "description": ["Pay a fee to join", "Developer role"],
            "fraudulent": ["t", "f"],
        }
    )

    result = build_dataframe(df)

    assert result["fraudulent"].tolist() == [1, 0]


def test_normalize_label_rejects_unknown_values():
    with pytest.raises(ValueError, match="Unsupported fraudulent label"):
        normalize_label("maybe")


def test_tune_thresholds_uses_highest_cutoff_meeting_target_recall():
    medium, high = tune_thresholds([0, 0, 1, 1], [0.1, 0.4, 0.6, 0.8], 0.5)

    assert high == pytest.approx(0.8)
    assert medium == pytest.approx(0.48)


def test_local_scams_rows_match_csv_header():
    dataset_path = Path(__file__).resolve().parents[1] / "data" / "local_scams.csv"

    with dataset_path.open(encoding="utf-8", newline="") as dataset_file:
        rows = list(csv.reader(dataset_file))

    assert all(len(row) == len(rows[0]) for row in rows[1:])
