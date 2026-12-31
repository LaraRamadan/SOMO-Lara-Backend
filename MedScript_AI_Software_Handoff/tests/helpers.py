"""Shared test helpers: synthetic prescription images and canned model replies.

All data is synthetic. No real patient information is used anywhere.
"""
import io
import json
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

from medscript_ai.agent.vision_analyzer import StaticVisionBackend
from medscript_ai.config import Settings

SAMPLES = Path(__file__).resolve().parents[1] / "examples" / "sample_responses"


def font_available() -> bool:
    from medscript_ai.errors import FontNotFoundError
    from medscript_ai.pdf.fonts_manager import load_fonts
    try:
        load_fonts(Settings(), need_arabic=True)
        return True
    except FontNotFoundError:
        return False


def synthetic_prescription(size=(1000, 1300), lines=None, fmt="PNG") -> bytes:
    """A plain white 'page' with printed lines of text (not handwriting)."""
    img = Image.new("RGB", size, "white")
    d = ImageDraw.Draw(img)
    font = None
    for name in ("DejaVuSans.ttf", "arial.ttf", "Arial.ttf", "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf"):
        try:
            font = ImageFont.truetype(name, 34)
            break
        except OSError:
            continue
    if font is None:
        font = ImageFont.load_default(size=34)   # Pillow >= 10.1
    lines = lines or ["Rx", "Amoxicillin 500 mg", "1 capsule three times daily", "for 7 days",
                      "Ibuprofen 400 mg", "after meals", "Dr. Example"]
    y = 120
    for ln in lines * 3:
        d.text((90, y), ln, fill=(20, 20, 20), font=font)
        y += 70
    buf = io.BytesIO()
    img.save(buf, fmt)
    return buf.getvalue()


def load_sample(name: str) -> dict:
    return json.loads((SAMPLES / f"{name}.json").read_text(encoding="utf-8"))


def backend_for(name_or_dict) -> StaticVisionBackend:
    data = load_sample(name_or_dict) if isinstance(name_or_dict, str) else name_or_dict
    return StaticVisionBackend(data)


def field(status, text=""):
    return {"status": status, "text": text}


def rec(text):
    return field("recognized", text)


NS = field("not_specified", "")   # Gemini structured output: absent text is "" (schema forbids null)


def make_response(meds, **top):
    base = dict(is_prescription=True, document_legibility="good", model_confidence=0.9,
                patient_name=NS, prescription_date=NS, doctor_name=NS, medications=meds,
                general_notes=[])
    base.update(top)
    return base


def make_med(**kw):
    keys = ["medication_name", "strength", "dose", "frequency", "administration_time", "duration",
            "route", "food_instructions", "additional_instructions", "other_information"]
    return {k: kw.get(k, NS) for k in keys}
