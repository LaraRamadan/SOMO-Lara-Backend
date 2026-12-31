"""Command-line demo of the MedScript AI component (NOT part of the web application).

Real analysis (needs GEMINI_API_KEY):
    python main.py prescription.jpg --output out/schedule.pdf

Offline demo with a canned model reply (no API call, no key):
    python main.py prescription.jpg --mock-response examples/sample_responses/mixed.json
"""
import argparse
import json
import sys
from pathlib import Path

from medscript_ai.errors import MedScriptError


def main(argv=None) -> int:
    ap = argparse.ArgumentParser(description="MedScript AI prescription reader")
    ap.add_argument("image", help="path to a PNG/JPG prescription image")
    ap.add_argument("--output", "-o", help="PDF output path (default: output/medication_schedule_<time>.pdf)")
    ap.add_argument("--language", "-l", default="auto", choices=["auto", "en", "ar", "bilingual"])
    ap.add_argument("--json", dest="json_out", help="also write the structured result to this JSON file")
    ap.add_argument("--mock-response", help="JSON file used instead of calling the vision API (demo/testing only)")
    args = ap.parse_args(argv)

    try:  # imports are inside the try so a missing package gives a readable message
        from medscript_ai import process_prescription
        from medscript_ai.agent.vision_analyzer import StaticVisionBackend
    except MedScriptError as exc:
        print(f"SETUP PROBLEM [{exc.code}]: {exc.user_message}", file=sys.stderr)
        return 2

    backend = None
    if args.mock_response:
        backend = StaticVisionBackend(json.loads(Path(args.mock_response).read_text(encoding="utf-8")))
        print("[demo mode] using a canned model reply, NOT reading the image")

    result = process_prescription(args.image, args.output, language=args.language, backend=backend)

    if args.json_out:
        Path(args.json_out).write_text(result.model_dump_json(indent=2), encoding="utf-8")
    if not result.success:
        print(f"FAILED [{result.error.code}]: {result.error.message}", file=sys.stderr)
        return 1
    print(f"Medications found : {len(result.data.medications)}")
    print(f"Needs verification: {result.needs_verification}")
    print(f"PDF               : {result.pdf_path}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
