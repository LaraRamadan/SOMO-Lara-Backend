"""Patient-friendly medication schedule.

The schedule is a re-organisation of what is written on the prescription.
It never creates clock times: "Twice daily" stays "Twice daily", and an
administration time appears only if the doctor wrote one.
"""
from __future__ import annotations

from datetime import date
from typing import Optional

from medscript_ai.agent.validation import validate_prescription
from medscript_ai.models.prescription_schema import (
    MedicationSchedule,
    PrescriptionData,
    ScheduleEntry,
    WarningCode,
)

_VERIFY_CODES = {WarningCode.UNCLEAR_FIELD, WarningCode.FIELD_MISMATCH}


def generate_medication_schedule(
    extracted_data: PrescriptionData, report_date: Optional[date] = None
) -> MedicationSchedule:
    """Build a :class:`MedicationSchedule` from extracted prescription data.

    Validation is (re)run internally, so the input may be raw or already validated.
    Medications keep the order in which they appear on the prescription.
    """
    data = validate_prescription(extracted_data)
    entries: list[ScheduleEntry] = []
    for number, med in enumerate(data.medications, start=1):
        to_verify: list[str] = []
        for w in data.warnings:
            if w.medication_number != number or not w.field_name:
                continue
            is_missing_name = (
                w.code == WarningCode.MISSING_FIELD and w.field_name == "medication_name"
            )
            if (w.code in _VERIFY_CODES or is_missing_name) and w.field_name not in to_verify:
                to_verify.append(w.field_name)
        entries.append(
            ScheduleEntry(
                medication_number=number,
                medication=med,
                needs_verification=bool(to_verify),
                fields_to_verify=to_verify,
            )
        )

    low_conf = any(w.code == WarningCode.LOW_CONFIDENCE for w in data.warnings)
    return MedicationSchedule(
        generated_on=(report_date or date.today()).isoformat(),
        patient_name=data.patient_name,
        prescription_date=data.prescription_date,
        doctor_name=data.doctor_name,
        entries=entries,
        general_notes=[n for n in data.general_notes if n.is_recognized],
        document_language=data.document_language,
        warnings=data.warnings,
        requires_verification=data.requires_verification,
        quality_issues=list(data.metadata.quality_issues),
        low_confidence=low_conf,
    )
