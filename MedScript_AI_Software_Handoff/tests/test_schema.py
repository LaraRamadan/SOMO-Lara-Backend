import pytest

from medscript_ai.models.prescription_schema import (
    ExtractedField, FieldStatus, Language, Medication, PrescriptionData,
)


def test_recognized_field_detects_its_own_language():
    f = ExtractedField.recognized("حبتين")
    assert f.language == Language.ARABIC and f.original_text == "حبتين"
    assert ExtractedField.recognized("Panadol").language == Language.ENGLISH


def test_invalid_combinations_rejected():
    with pytest.raises(ValueError):
        ExtractedField(status=FieldStatus.RECOGNIZED, original_text="  ")
    with pytest.raises(ValueError):
        ExtractedField(status=FieldStatus.UNCLEAR, original_text="Amox")
    with pytest.raises(ValueError):
        ExtractedField(status=FieldStatus.NOT_SPECIFIED, uncertain_reading="x")
    with pytest.raises(ValueError):
        ExtractedField(status="bogus")


def test_unclear_keeps_guess_separate_from_text():
    f = ExtractedField.unclear("Amox??")
    assert f.original_text is None and f.uncertain_reading == "Amox??" and f.is_unclear


def test_defaults_are_not_specified_and_multiple_medications():
    m = Medication()
    assert all(f.is_not_specified for _, f in m.iter_fields())
    d = PrescriptionData(medications=[Medication(), Medication()])
    assert len(d.medications) == 2


def test_json_roundtrip_preserves_arabic_text():
    med = Medication(medication_name=ExtractedField.recognized("Panadol"),
                     dose=ExtractedField.recognized("حبتين"),
                     frequency=ExtractedField.recognized("مرتين يومياً"))
    d = PrescriptionData(medications=[med])
    back = PrescriptionData.model_validate_json(d.to_json())
    assert back.medications[0].frequency.original_text == "مرتين يومياً"
    assert back.medications[0].dose.language == Language.ARABIC
