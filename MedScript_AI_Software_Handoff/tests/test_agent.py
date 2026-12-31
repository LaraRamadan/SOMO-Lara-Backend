import io
import tempfile
from pathlib import Path

import pytest

from helpers import backend_for, font_available, synthetic_prescription
from medscript_ai import analyze_prescription, extract_medications, process_prescription
from medscript_ai.agent.prescription_agent import PrescriptionAgent
from medscript_ai.agent.vision_analyzer import StaticVisionBackend
from medscript_ai.config import Settings
from medscript_ai.errors import (
    MissingAPIKeyError, ModelResponseError, VisionContentBlockedError, VisionNetworkError,
    VisionQuotaError, VisionServiceError,
)

IMG = synthetic_prescription()
NO_KEY = Settings(api_key=None)


def test_analyze_end_to_end_with_static_backend():
    b = backend_for("mixed")
    d = analyze_prescription(IMG, backend=b, settings=NO_KEY)
    assert len(b.calls) == 1 and b.calls[0]["media_type"] == "image/jpeg"
    assert d.medications[0].medication_name.original_text == "Panadol"
    assert d.metadata.image_sha256 and d.metadata.preprocessing_steps
    assert d.metadata.model_confidence == 0.9


def test_accepts_path_bytes_fileobj_and_pil():
    from PIL import Image
    with tempfile.TemporaryDirectory() as t:
        p = Path(t) / "rx.png"; p.write_bytes(IMG)
        for src in (str(p), p, IMG, io.BytesIO(IMG), Image.open(io.BytesIO(IMG))):
            assert analyze_prescription(src, backend=backend_for("english"), settings=NO_KEY).medications


def test_extract_medications():
    meds = extract_medications(IMG, backend=backend_for("many_medications"), settings=NO_KEY)
    assert len(meds) == 8


def test_missing_api_key_raises_clear_error_without_calling_anything():
    with pytest.raises(MissingAPIKeyError) as e:
        analyze_prescription(IMG, settings=NO_KEY)
    assert "GEMINI_API_KEY" in e.value.user_message


def test_settings_repr_hides_api_key():
    assert "sk-secret" not in repr(Settings(api_key="sk-secret"))


def test_process_returns_error_object_for_technical_failures():
    r = process_prescription(b"not an image", backend=backend_for("english"), settings=NO_KEY)
    assert not r.success and r.error.code == "UNSUPPORTED_IMAGE_FORMAT" and r.error.category == "input"
    r = process_prescription(b"", backend=backend_for("english"), settings=NO_KEY)
    assert r.error.code == "EMPTY_IMAGE"
    r = process_prescription(IMG, settings=NO_KEY)
    assert r.error.code == "MISSING_API_KEY"

    class Down:
        def analyze_image(self, *a): raise VisionNetworkError()
    r = process_prescription(IMG, backend=Down(), settings=NO_KEY)
    assert r.error.code == "NETWORK_ERROR" and r.error.retryable

    class Garbage:
        def analyze_image(self, *a): return "sorry, I cannot help"
    r = process_prescription(IMG, backend=Garbage(), settings=NO_KEY)
    assert r.error.code == "UNEXPECTED_MODEL_RESPONSE"


def test_raise_on_error_flag():
    with pytest.raises(ModelResponseError):
        process_prescription(IMG, backend=StaticVisionBackend("nope"), settings=NO_KEY, raise_on_error=True)


def test_unclear_handwriting_is_success_not_failure():
    with tempfile.TemporaryDirectory() as t:
        s = Settings(output_dir=Path(t), allow_system_font_fallback=True)
        if not font_available():
            pytest.skip("No Arabic-capable font found")
        r = process_prescription(IMG, Path(t) / "o.pdf", backend=backend_for("unclear"), settings=s, language="en")
        assert r.success and r.needs_verification and r.error is None
        assert Path(r.pdf_path).exists() and r.schedule.requires_verification


def test_process_without_pdf_and_json_serialisable():
    r = process_prescription(IMG, backend=backend_for("english"), settings=NO_KEY, generate_pdf=False)
    assert r.success and r.pdf_path is None and not r.needs_verification
    assert '"medication_name"' in r.model_dump_json()


def test_quota_and_safety_errors_from_any_backend_are_reported_not_raised():
    class OutOfQuota:
        def analyze_image(self, *a): raise VisionQuotaError()

    class Blocked:
        def analyze_image(self, *a): raise VisionContentBlockedError()

    r = process_prescription(IMG, backend=OutOfQuota(), settings=NO_KEY, generate_pdf=False)
    assert not r.success and r.error.code == "QUOTA_EXCEEDED" and r.error.retryable
    r = process_prescription(IMG, backend=Blocked(), settings=NO_KEY, generate_pdf=False)
    assert not r.success and r.error.code == "CONTENT_BLOCKED" and not r.error.retryable
