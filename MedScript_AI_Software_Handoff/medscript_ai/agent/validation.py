"""Validation of extracted prescription data.

``validate_prescription`` never edits or "fixes" extracted values. It only
*reports*: it attaches :class:`VerificationWarning` objects, recomputes the
document language and sets ``requires_verification``.
"""
from __future__ import annotations

import re
from typing import Optional

from medscript_ai.labels import FIELD_LABELS, QUALITY_MESSAGES
from medscript_ai.models.prescription_schema import (
    FieldStatus,
    Language,
    Legibility,
    Medication,
    PrescriptionData,
    Severity,
    VerificationWarning,
    WarningCode,
)

DEFAULT_MIN_CONFIDENCE = 0.6

#: Fields whose absence is worth telling the patient about.
CORE_FIELDS = ("medication_name", "strength", "dose", "frequency", "duration")

_UNITS_DAYS_EN = r"(?:day|days|week|weeks|month|months|year|years)"
_DURATION_RE = re.compile(
    rf"(?:\bfor\s+\d+\s*{_UNITS_DAYS_EN}\b|\b\d+\s*{_UNITS_DAYS_EN}\b|لمدة"
    r"|\d+\s*(?:أيام|ايام|يوم|اسبوع|أسبوع|أسابيع|اسابيع|شهر|أشهر|اشهر|شهور))",
    re.IGNORECASE,
)
_FREQUENCY_RE = re.compile(
    r"(?:\b(?:once|twice)\b|\bdaily\b|\btimes?\s+(?:a|per)\s+day\b|\bevery\s+\d+\s*(?:hours?|hrs?)\b"
    r"|\bq\d+h\b|مرتين|مرة|مرات|يومياً|يوميا|كل\s+\d+\s*ساعة)",
    re.IGNORECASE,
)
_NUMERIC_ONLY_RE = re.compile(r"^[\s\d\u0660-\u0669.,/\-½¼¾]+$")


def _label_pair(field_name: str) -> tuple[str, str]:
    return FIELD_LABELS.get(field_name, (field_name, field_name))


def _unclear_warning(med_no: Optional[int], field_name: str) -> VerificationWarning:
    en, ar = _label_pair(field_name)
    critical = field_name == "medication_name"
    prefix_en = f"Medication {med_no}: " if med_no else ""
    prefix_ar = f"الدواء رقم {med_no}: " if med_no else ""
    return VerificationWarning(
        code=WarningCode.UNCLEAR_FIELD,
        severity=Severity.CRITICAL if critical else Severity.WARNING,
        medication_number=med_no,
        field_name=field_name,
        message_en=(
            f"{prefix_en}“{en}” is written but could not be read reliably. "
            "Please verify it with your pharmacist or doctor."
        ),
        message_ar=(
            f"{prefix_ar}“{ar}” مكتوب لكن لم يمكن قراءته بشكل موثوق. "
            "يرجى التحقق منه مع الصيدلي أو الطبيب."
        ),
    )


def _missing_warning(med_no: int, field_name: str) -> VerificationWarning:
    en, ar = _label_pair(field_name)
    critical = field_name == "medication_name"
    return VerificationWarning(
        code=WarningCode.MISSING_FIELD,
        severity=Severity.CRITICAL if critical else Severity.INFO,
        medication_number=med_no,
        field_name=field_name,
        message_en=f"Medication {med_no}: “{en}” is not written on the prescription.",
        message_ar=f"الدواء رقم {med_no}: لم يُكتب “{ar}” في الوصفة.",
    )


def _medication_warnings(med_no: int, med: Medication) -> list[VerificationWarning]:
    out: list[VerificationWarning] = []
    for name, f in med.iter_fields():
        if f.status == FieldStatus.UNCLEAR:
            out.append(_unclear_warning(med_no, name))
        elif f.status == FieldStatus.NOT_SPECIFIED and name in CORE_FIELDS:
            out.append(_missing_warning(med_no, name))

    # Cross-field sanity checks: report only, never move or edit text.
    freq, dur, dose = med.frequency, med.duration, med.dose
    if freq.is_recognized and _DURATION_RE.search(freq.original_text or ""):
        out.append(_mismatch(med_no, "frequency", "a treatment duration"))
    if dur.is_recognized and _FREQUENCY_RE.search(dur.original_text or ""):
        out.append(_mismatch(med_no, "duration", "a frequency"))
    if dose.is_recognized and _NUMERIC_ONLY_RE.match(dose.original_text or ""):
        en, ar = _label_pair("dose")
        out.append(
            VerificationWarning(
                code=WarningCode.DOSE_WITHOUT_UNIT,
                severity=Severity.WARNING,
                medication_number=med_no,
                field_name="dose",
                message_en=(
                    f"Medication {med_no}: no unit is written next to the dose. "
                    "No unit has been added; please ask your pharmacist."
                ),
                message_ar=(
                    f"الدواء رقم {med_no}: لا توجد وحدة مكتوبة بجانب الجرعة. "
                    "لم تتم إضافة أي وحدة؛ يرجى سؤال الصيدلي."
                ),
            )
        )
    return out


def _mismatch(med_no: int, field_name: str, looks_like_en: str) -> VerificationWarning:
    en, ar = _label_pair(field_name)
    looks_like_ar = "مدة علاج" if "duration" in looks_like_en else "عدد مرات استخدام"
    return VerificationWarning(
        code=WarningCode.FIELD_MISMATCH,
        severity=Severity.WARNING,
        medication_number=med_no,
        field_name=field_name,
        message_en=(
            f"Medication {med_no}: the text in “{en}” may contain {looks_like_en}. "
            "The text is shown exactly as written; please verify it."
        ),
        message_ar=(
            f"الدواء رقم {med_no}: قد يتضمن النص في “{ar}” {looks_like_ar}. "
            "يُعرض النص كما هو مكتوب؛ يرجى التحقق منه."
        ),
    )


def compute_document_language(data: PrescriptionData) -> Language:
    """Language mix of medication fields and notes (patient/doctor names excluded)."""
    has_ar = has_en = False
    fields = [f for med in data.medications for _, f in med.iter_fields()] + list(data.general_notes)
    for f in fields:
        if not f.is_recognized:
            continue
        if f.language in (Language.ARABIC, Language.MIXED):
            has_ar = True
        if f.language in (Language.ENGLISH, Language.MIXED):
            has_en = True
    if has_ar and has_en:
        return Language.MIXED
    if has_ar:
        return Language.ARABIC
    if has_en:
        return Language.ENGLISH
    return Language.UNKNOWN


def validate_prescription(
    extracted_data: PrescriptionData, *, min_confidence: float = DEFAULT_MIN_CONFIDENCE
) -> PrescriptionData:
    """Validate extracted data and identify missing / unclear information.

    Returns a **copy** of ``extracted_data`` with:

    * ``warnings`` rebuilt from scratch (so calling it twice gives the same result),
    * ``document_language`` recomputed,
    * ``requires_verification`` set.

    Extracted values are never modified.
    """
    data = extracted_data.model_copy(deep=True)
    warnings: list[VerificationWarning] = []

    if not data.is_prescription:
        warnings.append(
            VerificationWarning(
                code=WarningCode.NO_PRESCRIPTION_FOUND,
                severity=Severity.CRITICAL,
                message_en="The image does not appear to be a medical prescription.",
                message_ar="لا تبدو الصورة وصفة طبية.",
            )
        )
    elif not data.medications:
        warnings.append(
            VerificationWarning(
                code=WarningCode.NO_MEDICATIONS,
                severity=Severity.CRITICAL,
                message_en="No medications could be identified in the image.",
                message_ar="لم يتم التعرف على أي أدوية في الصورة.",
            )
        )

    if data.patient_name.is_unclear:
        warnings.append(_unclear_warning(None, "patient_name"))
    for note in data.general_notes:
        if note.is_unclear:
            warnings.append(_unclear_warning(None, "general_notes"))
            break

    for i, med in enumerate(data.medications, start=1):
        warnings.extend(_medication_warnings(i, med))

    meta = data.metadata
    if meta.model_confidence is not None and meta.model_confidence < min_confidence:
        warnings.append(
            VerificationWarning(
                code=WarningCode.LOW_CONFIDENCE,
                severity=Severity.WARNING,
                message_en=(
                    "The AI reported low confidence in this reading. Check every item "
                    "carefully against the original prescription."
                ),
                message_ar=(
                    "أبلغ الذكاء الاصطناعي عن ثقة منخفضة في هذه القراءة. "
                    "تحقق من كل عنصر بعناية مقارنة بالوصفة الأصلية."
                ),
            )
        )
    if meta.legibility == Legibility.POOR:
        warnings.append(
            VerificationWarning(
                code=WarningCode.POOR_LEGIBILITY,
                severity=Severity.WARNING,
                message_en="The handwriting or image was hard to read overall.",
                message_ar="كانت الكتابة أو الصورة صعبة القراءة بشكل عام.",
            )
        )
    for code in meta.quality_issues:
        if code in QUALITY_MESSAGES:
            en, ar = QUALITY_MESSAGES[code]
            warnings.append(
                VerificationWarning(
                    code=WarningCode.IMAGE_QUALITY,
                    severity=Severity.INFO,
                    field_name=code,
                    message_en=en,
                    message_ar=ar,
                )
            )

    data.warnings = warnings
    data.document_language = compute_document_language(data)
    data.requires_verification = (
        any(w.severity in (Severity.WARNING, Severity.CRITICAL) for w in warnings)
        or any(f.is_unclear for f in data.iter_all_fields())
    )
    return data
