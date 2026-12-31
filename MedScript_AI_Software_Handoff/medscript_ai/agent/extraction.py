"""Turn the raw vision-model reply into validated :class:`PrescriptionData`.

This module is the *code-level* safety net behind the prompt. It:

* parses and structurally validates the JSON,
* rebuilds every field through ``ExtractedField`` (language detected by script),
* converts placeholder text ("N/A", "غير واضح" ...) into the right status,
* refuses to treat empty text as recognized,
* never edits, translates or normalises recognized text.
"""
from __future__ import annotations

import json
from typing import Any, Optional

from medscript_ai.errors import ModelResponseError
from medscript_ai.models.prescription_schema import (
    MEDICATION_FIELD_NAMES,
    ExtractedField,
    FieldStatus,
    Legibility,
    Medication,
    PrescriptionData,
    ProcessingMetadata,
)
from medscript_ai.utils.helpers import classify_marker, strip_code_fences

_STATUS_ALIASES = {
    "recognized": FieldStatus.RECOGNIZED,
    "recognised": FieldStatus.RECOGNIZED,
    "unclear": FieldStatus.UNCLEAR,
    "not_specified": FieldStatus.NOT_SPECIFIED,
    "missing": FieldStatus.NOT_SPECIFIED,
}


def _load_json(raw: Any) -> dict:
    if isinstance(raw, dict):
        return raw
    if not isinstance(raw, str) or not raw.strip():
        raise ModelResponseError("The AI model returned an empty response.")
    text = strip_code_fences(raw)
    try:
        obj = json.loads(text)
    except json.JSONDecodeError:
        start, end = text.find("{"), text.rfind("}")
        if start == -1 or end <= start:
            raise ModelResponseError("The AI model did not return structured data.")
        try:
            obj = json.loads(text[start : end + 1])
        except json.JSONDecodeError:
            raise ModelResponseError("The AI model returned malformed structured data.")
    if not isinstance(obj, dict):
        raise ModelResponseError("The AI model returned data in an unexpected structure.")
    return obj


def build_field(obj: Any) -> ExtractedField:
    """Convert one model-provided FIELD into a safe :class:`ExtractedField`."""
    if obj is None:
        return ExtractedField.not_specified()
    if isinstance(obj, str):  # lenient: a bare string is treated as claimed-recognized text
        obj = {"status": "recognized", "text": obj}
    if not isinstance(obj, dict):
        return ExtractedField.unclear()

    raw_status = str(obj.get("status", "")).strip().lower().replace("-", "_").replace(" ", "_")
    text = obj.get("text", obj.get("original_text"))
    text = str(text).strip() if text is not None else None
    marker = classify_marker(text) if text is not None else "not_specified"

    status = _STATUS_ALIASES.get(raw_status)
    if status is None:
        # Unknown status: never promote to "recognized".
        status = FieldStatus.UNCLEAR if text else FieldStatus.NOT_SPECIFIED

    if status == FieldStatus.RECOGNIZED:
        if marker == "not_specified":
            return ExtractedField.not_specified()
        if marker == "unclear":
            return ExtractedField.unclear()
        return ExtractedField.recognized(text)  # verbatim

    if status == FieldStatus.UNCLEAR:
        return ExtractedField.unclear(text if marker is None else None)

    # status == NOT_SPECIFIED
    if text and marker is None:
        # Contradiction (says "not specified" but provides text): be conservative.
        return ExtractedField.unclear(text)
    return ExtractedField.not_specified()


def _build_medication(obj: Any) -> Optional[Medication]:
    if not isinstance(obj, dict):
        raise ModelResponseError("A medication entry has an unexpected structure.")
    fields = {name: build_field(obj.get(name)) for name in MEDICATION_FIELD_NAMES}
    if all(f.is_not_specified for f in fields.values()):
        return None  # empty hallucinated entry
    return Medication(**fields)


def _confidence(value: Any) -> Optional[float]:
    if isinstance(value, bool) or not isinstance(value, (int, float)):
        return None
    return min(1.0, max(0.0, float(value)))


def _legibility(value: Any) -> Legibility:
    try:
        return Legibility(str(value).strip().lower())
    except ValueError:
        return Legibility.UNKNOWN


def parse_model_response(
    raw: Any, *, metadata: Optional[ProcessingMetadata] = None
) -> PrescriptionData:
    """Parse the vision model's reply.

    Raises:
        ModelResponseError: the reply is not usable JSON / not the expected structure.
    """
    obj = _load_json(raw)
    is_rx = obj.get("is_prescription", True)
    if not isinstance(is_rx, bool):
        is_rx = True
    meds_raw = obj.get("medications")
    if meds_raw is None:
        if is_rx:
            raise ModelResponseError("The AI model response has no 'medications' list.")
        meds_raw = []
    if not isinstance(meds_raw, list):
        raise ModelResponseError("The AI model response has an invalid 'medications' list.")

    meds: list[Medication] = []
    if is_rx:
        for item in meds_raw:
            med = _build_medication(item)
            if med is not None:
                meds.append(med)

    notes_raw = obj.get("general_notes") or []
    if not isinstance(notes_raw, list):
        raise ModelResponseError("The AI model response has an invalid 'general_notes' list.")
    notes = [f for f in (build_field(n) for n in notes_raw) if not f.is_not_specified]

    meta = metadata.model_copy(deep=True) if metadata else ProcessingMetadata()
    meta.model_confidence = _confidence(obj.get("model_confidence"))
    meta.legibility = _legibility(obj.get("document_legibility"))

    return PrescriptionData(
        is_prescription=is_rx,
        patient_name=build_field(obj.get("patient_name")),
        prescription_date=build_field(obj.get("prescription_date")),
        doctor_name=build_field(obj.get("doctor_name")),
        medications=meds,
        general_notes=notes,
        metadata=meta,
    )
