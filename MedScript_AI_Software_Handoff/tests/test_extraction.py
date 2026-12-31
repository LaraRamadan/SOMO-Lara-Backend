import json

import pytest

from helpers import NS, field, load_sample, make_med, make_response, rec
from medscript_ai.agent.extraction import parse_model_response
from medscript_ai.errors import ModelResponseError
from medscript_ai.models.prescription_schema import FieldStatus, Language


def test_mixed_prescription_preserves_each_field_language():
    d = parse_model_response(load_sample("mixed"))
    m = d.medications[0]
    assert (m.medication_name.original_text, m.medication_name.language) == ("Panadol", Language.ENGLISH)
    assert (m.dose.original_text, m.dose.language) == ("حبتين", Language.ARABIC)
    assert (m.frequency.original_text, m.frequency.language) == ("مرتين يومياً", Language.ARABIC)
    assert (m.food_instructions.original_text, m.food_instructions.language) == ("بعد الأكل", Language.ARABIC)
    assert m.strength.language == Language.ENGLISH


def test_english_and_arabic_prescriptions():
    en = parse_model_response(load_sample("english"))
    assert en.medications[0].frequency.original_text == "Three times daily"
    ar = parse_model_response(load_sample("arabic"))
    assert ar.medications[0].medication_name.language == Language.ARABIC
    assert ar.patient_name.original_text == "أحمد محمد علي"


def test_multiple_medications_and_order_kept():
    d = parse_model_response(load_sample("many_medications"))
    assert [m.medication_name.original_text for m in d.medications] == [f"Medication{i}" for i in range(1, 9)]


def test_unreadable_name_is_unclear_and_text_not_exposed():
    d = parse_model_response(load_sample("unclear"))
    name = d.medications[0].medication_name
    assert name.status == FieldStatus.UNCLEAR and name.original_text is None
    assert name.uncertain_reading == "Amox??"


def test_missing_frequency_and_duration_are_not_specified_not_invented():
    d = parse_model_response(load_sample("unclear"))
    m = d.medications[0]
    assert m.frequency.status == FieldStatus.NOT_SPECIFIED and m.frequency.original_text is None
    assert m.duration.status == FieldStatus.NOT_SPECIFIED


def test_text_is_verbatim_including_diacritics_and_no_units_added():
    raw = make_response([make_med(medication_name=rec("Panadol"), dose=rec("2"),
                                  frequency=rec("مرتين يومياً"))])
    m = parse_model_response(raw).medications[0]
    assert m.frequency.original_text == "مرتين يومياً"   # tanween kept in data
    assert m.dose.original_text == "2"                      # no unit appended
    assert m.administration_time.is_not_specified           # no clock times invented


def test_placeholder_text_from_model_is_not_treated_as_recognized():
    raw = make_response([make_med(medication_name=rec("Ventolin"), strength=rec("N/A"),
                                  dose=rec("غير واضح"), frequency=rec(""), duration=rec("غير محدد"))])
    m = parse_model_response(raw).medications[0]
    assert m.strength.is_not_specified
    assert m.dose.is_unclear and m.dose.uncertain_reading is None
    assert m.frequency.is_not_specified and m.duration.is_not_specified


def test_unknown_status_never_becomes_recognized():
    raw = make_response([make_med(medication_name=rec("X-Drug"), dose=field("probably", "1 tab"))])
    m = parse_model_response(raw).medications[0]
    assert m.dose.is_unclear


def test_model_cannot_set_wrong_language():
    raw = make_response([make_med(medication_name={"status": "recognized", "text": "Panadol", "language": "ar"})])
    assert parse_model_response(raw).medications[0].medication_name.language == Language.ENGLISH


def test_empty_medication_entries_dropped_and_non_prescription():
    d = parse_model_response(make_response([make_med(), make_med(medication_name=rec("A"))]))
    assert len(d.medications) == 1
    nd = parse_model_response({"is_prescription": False, "medications": []})
    assert nd.is_prescription is False and nd.medications == []


def test_code_fenced_json_and_confidence_clamped():
    raw = "```json\n" + json.dumps(make_response([make_med(medication_name=rec("A"))], model_confidence=7)) + "\n```"
    d = parse_model_response(raw)
    assert d.metadata.model_confidence == 1.0


def test_bad_model_output_raises_model_response_error():
    for bad in ["", "not json at all", "[1, 2]", '{"is_prescription": true, "medications": [{"medication_name": {"sta', '{"is_prescription": true}', '{"medications": "x"}',
                '{"medications": ["str"]}']:
        with pytest.raises(ModelResponseError):
            parse_model_response(bad)


def test_gemini_style_empty_string_text_and_legacy_null_text_both_mean_not_specified():
    for empty in ("", None):
        raw = make_response([make_med(medication_name=rec("Panadol"), dose={"status": "not_specified", "text": empty})])
        m = parse_model_response(raw).medications[0]
        assert m.dose.is_not_specified and m.dose.original_text is None


def test_unclear_with_empty_text_has_no_guess():
    raw = make_response([make_med(medication_name={"status": "unclear", "text": ""})])
    f = parse_model_response(raw).medications[0].medication_name
    assert f.is_unclear and f.uncertain_reading is None and f.original_text is None


def test_response_schema_matches_the_pydantic_models():
    from medscript_ai.models.prescription_schema import MEDICATION_FIELD_NAMES
    from medscript_ai.prompts.prescription_prompt import RESPONSE_JSON_SCHEMA
    med = RESPONSE_JSON_SCHEMA["properties"]["medications"]["items"]
    assert tuple(med["properties"]) == MEDICATION_FIELD_NAMES
    status = med["properties"]["dose"]["properties"]["status"]["enum"]
    assert status == [s.value for s in FieldStatus]
