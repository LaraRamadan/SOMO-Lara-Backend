"""Create sample PDFs from the canned model replies in examples/sample_responses/.

    python examples/generate_samples.py

Uses the real parsing, validation, schedule and PDF code (and the real arabic-reshaper /
python-bidi libraries). It does NOT call the vision API or read any image: the JSON files
stand in for what the model would return. Output: examples/output/sample_*.pdf
"""
import json
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT))

from medscript_ai import generate_medication_pdf  # noqa: E402
from medscript_ai.agent.extraction import parse_model_response  # noqa: E402

for name in ("english", "arabic", "mixed", "unclear"):
    raw = json.loads((ROOT / "examples" / "sample_responses" / f"{name}.json").read_text(encoding="utf-8"))
    path = generate_medication_pdf(parse_model_response(raw), ROOT / "examples" / "output" / f"sample_{name}.pdf")
    print("wrote", path)
