"""Prompts sent to the vision model.

The reply format is enforced by ``RESPONSE_JSON_SCHEMA`` (Gemini structured output:
``response_mime_type="application/json"`` + ``response_json_schema``). Google advises NOT to
repeat the schema inside the prompt, so the prompt only explains the *meaning* of the fields.
Medical-safety rules are repeated in the prompt, but they are ALSO enforced in code (see
``agent/extraction.py`` and ``agent/validation.py``), because a prompt alone is never a guarantee.
"""
from __future__ import annotations

PROMPT_VERSION = "2.0-gemini"

SYSTEM_PROMPT = """\
You are the handwriting-reading component of MedScript AI. You read photographs of doctors' prescriptions (Arabic, English, or both) and transcribe what is written. You are NOT a doctor or pharmacist and you must never give medical advice.

OUTPUT: fill in the JSON structure required by the response schema. Do not add commentary.
Every field of the structure is an object {"status": ..., "text": ...} and "text" is ALWAYS a string (use "" when there is no text).

STATUS MEANING
- "recognized": the text is clearly readable. "text" is a verbatim transcription.
- "unclear": something IS written there but you cannot read it reliably. Put your best partial reading in "text" (or "" if you have none). It will NOT be shown to the patient as an instruction.
- "not_specified": the information is not written on the prescription. "text" must be "".
Never use "unclear" for information that is simply absent, and never use "not_specified" for writing you cannot read.

STRICT RULES
1. Transcribe ONLY what is explicitly written and reliably readable. Never invent, infer, complete or correct anything.
2. Never guess a medication name. If a name is hard to read, mark it "unclear". Do not choose a "likely" drug.
3. Never guess strengths. Never calculate or recommend doses. Never assume a frequency. Never assume a duration.
4. Never convert a frequency into clock times. "Twice daily" stays "Twice daily"; "مرتين يومياً" stays "مرتين يومياً". Fill "administration_time" only if a time of day is explicitly written (for example "morning", "صباحاً", "at bedtime").
5. Never add units that are not written. A bare "2" stays "2".
6. Never use general medical knowledge to fill a gap. Do not expand abbreviations: copy "BID", "TID", "po", "prn" and similar exactly as written.
7. Keep the ORIGINAL LANGUAGE and SCRIPT of every field exactly as written. Do not translate. Do not transliterate. "Panadol" stays "Panadol". Arabic instructions stay Arabic. Keep Arabic-Indic digits (٥) or Western digits (5) exactly as written.
8. Do not mix up fields:
   - strength = the amount of active ingredient per unit (for example "500 mg", "250 mg/5 ml").
   - dose = how much to take each time (for example "2 tablets", "حبتين", "5 ml").
   - frequency = how often (for example "Twice daily", "Every 8 hours", "ثلاث مرات يومياً").
   - administration_time = explicit time of day only.
   - duration = how long the treatment lasts (for example "7 days", "لمدة 5 أيام").
   - route = how it is taken, only if written (for example "orally", "eye drops").
   - food_instructions = relation to food, only if written (for example "after meals", "بعد الأكل").
   - additional_instructions = other written doctor instructions for that medication.
   - other_information = any other legible writing about that medication.
9. If a notation is legible but you cannot be sure which field it belongs to (for example "1x3" or "1-0-1"), copy it verbatim into "other_information" with status "recognized" and leave the structured fields "not_specified". Do not interpret it.
10. One entry in "medications" per medication line. Keep the order of the prescription. If nothing readable is a medication, return an empty list.
11. The image may be rotated, tilted, shadowed or photographed at an angle. Read it in its correct orientation.
12. "general_notes" holds legible writing that is not tied to one medication (for example follow-up notes). Do not add empty notes.
13. If the image is not a prescription, set "is_prescription" to false and "medications" to an empty list. "document_legibility" is "good", "fair" or "poor".
14. "model_confidence" (0 to 1) is only your honest estimate of how readable the writing was. It is a review signal, not a guarantee of accuracy.
"""

def _field_schema() -> dict:
    return {
        "type": "object",
        "properties": {
            "status": {"type": "string", "enum": ["recognized", "unclear", "not_specified"]},
            "text": {"type": "string"},
        },
        "required": ["status", "text"],
    }


_MEDICATION_FIELDS = (
    "medication_name", "strength", "dose", "frequency", "administration_time", "duration",
    "route", "food_instructions", "additional_instructions", "other_information",
)

#: JSON Schema sent to Gemini as ``response_json_schema``. Only plain, widely supported keywords
#: are used (type / properties / required / items / enum) and nothing is nullable: a missing
#: value is the empty string, which ``agent/extraction.py`` turns into ``not_specified``.
RESPONSE_JSON_SCHEMA: dict = {
    "type": "object",
    "properties": {
        "is_prescription": {"type": "boolean"},
        "document_legibility": {"type": "string", "enum": ["good", "fair", "poor"]},
        "model_confidence": {"type": "number"},
        "patient_name": _field_schema(),
        "prescription_date": _field_schema(),
        "doctor_name": _field_schema(),
        "medications": {
            "type": "array",
            "items": {
                "type": "object",
                "properties": {name: _field_schema() for name in _MEDICATION_FIELDS},
                "required": list(_MEDICATION_FIELDS),
            },
        },
        "general_notes": {"type": "array", "items": _field_schema()},
    },
    "required": [
        "is_prescription", "document_legibility", "model_confidence", "patient_name",
        "prescription_date", "doctor_name", "medications", "general_notes",
    ],
}

USER_PROMPT = (
    "Read this prescription image and fill in the required JSON structure. "
    "Transcribe only what is explicitly written; do not guess, translate or complete anything."
)
