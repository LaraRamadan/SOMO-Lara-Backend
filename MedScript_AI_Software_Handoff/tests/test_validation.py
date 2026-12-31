from helpers import NS, field, load_sample, make_med, make_response, rec
from medscript_ai.agent.extraction import parse_model_response
from medscript_ai.agent.validation import validate_prescription
from medscript_ai.models.prescription_schema import Language, Severity, WarningCode


def _codes(d):
    return {(w.code, w.field_name, w.medication_number) for w in d.warnings}


def test_unclear_name_is_critical_and_requires_verification():
    d = validate_prescription(parse_model_response(load_sample("unclear")))
    assert d.requires_verification
    crit = [w for w in d.warnings if w.field_name == "medication_name" and w.code == WarningCode.UNCLEAR_FIELD]
    assert crit and crit[0].severity == Severity.CRITICAL and crit[0].medication_number == 1


def test_missing_fields_reported_as_missing_not_unclear():
    d = validate_prescription(parse_model_response(load_sample("unclear")))
    c = _codes(d)
    assert (WarningCode.MISSING_FIELD, "frequency", 1) in c
    assert (WarningCode.MISSING_FIELD, "duration", 1) in c
    assert (WarningCode.UNCLEAR_FIELD, "frequency", 1) not in c
    assert (WarningCode.UNCLEAR_FIELD, "frequency", 2) in c   # med 2 frequency is unclear


def test_clean_prescription_with_all_core_fields_has_no_issue_warnings():
    d = validate_prescription(parse_model_response(load_sample("english")))
    assert not [w for w in d.warnings if w.code in (WarningCode.UNCLEAR_FIELD, WarningCode.MISSING_FIELD)]
    assert d.document_language == Language.ENGLISH and not d.requires_verification


def test_idempotent_and_does_not_change_values():
    raw = parse_model_response(load_sample("mixed"))
    once = validate_prescription(raw)
    twice = validate_prescription(once)
    assert len(once.warnings) == len(twice.warnings)
    assert once.medications == raw.medications
    assert raw.warnings == []          # input object untouched


def test_document_language_detection():
    assert validate_prescription(parse_model_response(load_sample("mixed"))).document_language == Language.MIXED
    ar = make_response([make_med(medication_name=rec("باراسيتامول"), dose=rec("حبتين"))])
    assert validate_prescription(parse_model_response(ar)).document_language == Language.ARABIC


def test_no_medications_and_not_a_prescription():
    d = validate_prescription(parse_model_response(make_response([])))
    assert WarningCode.NO_MEDICATIONS in {w.code for w in d.warnings} and d.requires_verification
    d2 = validate_prescription(parse_model_response({"is_prescription": False}))
    assert WarningCode.NO_PRESCRIPTION_FOUND in {w.code for w in d2.warnings}


def test_low_confidence_and_quality_flags():
    d = parse_model_response(load_sample("unclear"))
    d.metadata.quality_issues = ["BLURRY"]
    v = validate_prescription(d)
    codes = {w.code for w in v.warnings}
    assert WarningCode.LOW_CONFIDENCE in codes and WarningCode.IMAGE_QUALITY in codes
    assert WarningCode.POOR_LEGIBILITY in codes


def test_field_mismatch_and_unit_checks_only_report():
    raw = make_response([make_med(medication_name=rec("A"), dose=rec("2"),
                                  frequency=rec("for 7 days"), duration=rec("twice daily"))])
    v = validate_prescription(parse_model_response(raw))
    c = _codes(v)
    assert (WarningCode.FIELD_MISMATCH, "frequency", 1) in c
    assert (WarningCode.FIELD_MISMATCH, "duration", 1) in c
    assert (WarningCode.DOSE_WITHOUT_UNIT, "dose", 1) in c
    assert v.medications[0].frequency.original_text == "for 7 days"   # not moved or edited


def test_normal_arabic_frequency_not_flagged_as_duration():
    raw = make_response([make_med(medication_name=rec("A"), frequency=rec("مرتين يومياً"),
                                  duration=rec("لمدة 5 أيام"))])
    v = validate_prescription(parse_model_response(raw))
    assert WarningCode.FIELD_MISMATCH not in {w.code for w in v.warnings}
