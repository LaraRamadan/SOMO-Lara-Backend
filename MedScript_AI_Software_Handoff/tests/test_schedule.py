from datetime import date

from helpers import load_sample, make_med, make_response, rec
from medscript_ai.agent.extraction import parse_model_response
from medscript_ai.agent.schedule import generate_medication_schedule


def test_schedule_keeps_original_frequency_and_invents_no_times():
    s = generate_medication_schedule(parse_model_response(load_sample("mixed")), date(2026, 1, 2))
    assert s.generated_on == "2026-01-02"
    m1 = s.entries[0].medication
    assert m1.frequency.original_text == "مرتين يومياً"
    assert m1.administration_time.is_not_specified       # NOT turned into morning/evening
    assert s.entries[1].medication.administration_time.original_text == "morning and evening"  # explicit


def test_twice_daily_stays_twice_daily():
    raw = make_response([make_med(medication_name=rec("X"), frequency=rec("Twice daily"))])
    e = generate_medication_schedule(parse_model_response(raw)).entries[0].medication
    assert e.frequency.original_text == "Twice daily" and e.administration_time.is_not_specified


def test_entries_numbered_in_order_with_verification_flags():
    s = generate_medication_schedule(parse_model_response(load_sample("unclear")))
    assert [e.medication_number for e in s.entries] == [1, 2]
    assert s.entries[0].needs_verification and "medication_name" in s.entries[0].fields_to_verify
    assert s.entries[1].needs_verification and s.entries[1].fields_to_verify == ["frequency"]
    assert s.requires_verification and s.low_confidence


def test_clean_entry_needs_no_verification_and_works_with_missing_fields():
    s = generate_medication_schedule(parse_model_response(load_sample("arabic")))
    assert not s.entries[0].needs_verification
    assert s.entries[1].medication.strength.is_not_specified     # still fine
    assert s.patient_name.original_text == "أحمد محمد علي"
