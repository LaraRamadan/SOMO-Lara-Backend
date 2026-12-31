"""Unit tests for GeminiVisionBackend using a stub *client object* (no network, no API key).

The ``google-genai`` package must be installed (its real ``types`` and ``errors`` are used);
the module is skipped with a reason otherwise. NOTHING here calls the real Gemini API.
"""
import pytest

pytest.importorskip("google.genai", reason="pip install -r requirements.txt")
from google.genai import errors as genai_errors
from google.genai import types

from helpers import load_sample, synthetic_prescription
from medscript_ai import analyze_prescription, process_prescription
from medscript_ai.agent.vision_analyzer import (
    RETRY_STATUS_CODES, SUPPORTED_MEDIA_TYPES, GeminiVisionBackend, build_retry_options,
)
from medscript_ai.config import DEFAULT_VISION_MODEL, Settings
from medscript_ai.errors import (
    ConfigurationError, MissingAPIKeyError, ModelResponseError, UnsupportedImageFormatError,
    VisionAuthError, VisionContentBlockedError, VisionNetworkError, VisionQuotaError,
    VisionServiceError,
)
from medscript_ai.models.prescription_schema import FieldStatus, Language
from medscript_ai.prompts.prescription_prompt import RESPONSE_JSON_SCHEMA

FAKE_KEY = "test-key-not-real-123"
SETTINGS = Settings(api_key=FAKE_KEY)
IMG = synthetic_prescription()


# ------------------------------------------------------------------ test doubles
class _Part:
    def __init__(self, text, thought=False):
        self.text, self.thought = text, thought


class _Candidate:
    def __init__(self, parts, finish_reason="STOP"):
        self.content = type("C", (), {"parts": parts})()
        self.finish_reason = finish_reason


class _Response:
    def __init__(self, candidates=(), block_reason=None):
        self.candidates = list(candidates)
        self.prompt_feedback = type("F", (), {"block_reason": block_reason})() if block_reason else None


def ok_response(text, finish="STOP"):
    return _Response([_Candidate([_Part(text)], finish)])


class _ApiError(genai_errors.APIError):
    """A real google.genai APIError subclass with attributes set directly (no ctor signature reliance)."""

    def __init__(self, code, status, message):
        Exception.__init__(self, f"{code} {status}. {message}")
        self.code, self.status, self.message = code, status, message


class ConnectError(Exception):          # name resembles httpx.ConnectError
    pass


class _Client:
    def __init__(self, result):
        self.result, self.kwargs, self.calls = result, None, 0
        self.models = self

    def generate_content(self, **kwargs):
        self.kwargs, self.calls = kwargs, self.calls + 1
        if isinstance(self.result, BaseException):
            raise self.result
        return self.result


def backend_with(result, settings=SETTINGS):
    client = _Client(result)
    return GeminiVisionBackend(settings, client=client), client


def run(backend):
    return backend.analyze_image(b"\xff\xd8\xff\xe0fake-jpeg", "image/jpeg", "SYSTEM", "USER")


# ------------------------------------------------------------ request construction
def test_request_uses_structured_output_high_resolution_and_no_sampling_parameters():
    b, client = backend_with(ok_response("{}"))
    run(b)
    kw = client.kwargs
    assert kw["model"] == DEFAULT_VISION_MODEL == "gemini-3.5-flash-lite"
    cfg = kw["config"]
    assert cfg.system_instruction == "SYSTEM"
    assert cfg.response_mime_type == "application/json"
    assert cfg.response_json_schema == RESPONSE_JSON_SCHEMA
    assert cfg.max_output_tokens == 16000
    assert cfg.media_resolution == types.MediaResolution.MEDIA_RESOLUTION_HIGH
    assert cfg.temperature is None and cfg.top_p is None and cfg.top_k is None
    assert cfg.thinking_config is None            # model default unless configured


def test_thinking_level_and_model_are_configurable():
    s = Settings(api_key=FAKE_KEY, vision_model="gemini-3.8-flash", thinking_level="low", max_tokens=9000)
    b, client = backend_with(ok_response("{}"), s)
    run(b)
    assert client.kwargs["model"] == "gemini-3.8-flash"
    assert client.kwargs["config"].thinking_config.thinking_level == types.ThinkingLevel.LOW
    assert client.kwargs["config"].max_output_tokens == 9000


def test_image_is_sent_as_inline_bytes_before_the_text_prompt():
    b, client = backend_with(ok_response("{}"))
    run(b)
    image_part, prompt = client.kwargs["contents"]
    assert image_part.inline_data.data == b"\xff\xd8\xff\xe0fake-jpeg"
    assert image_part.inline_data.mime_type == "image/jpeg"
    assert prompt == "USER"


def test_unsupported_or_empty_image_input_is_rejected_before_any_request():
    b, client = backend_with(ok_response("{}"))
    for bad in ("image/gif", "application/pdf", "text/plain", ""):
        with pytest.raises(UnsupportedImageFormatError):
            b.analyze_image(b"data", bad, "s", "u")
    with pytest.raises(UnsupportedImageFormatError):
        b.analyze_image(b"", "image/jpeg", "s", "u")
    assert client.calls == 0
    for ok in ("image/png", "image/webp", "image/jpeg"):
        assert ok in SUPPORTED_MEDIA_TYPES


def test_missing_key_is_reported_first_and_names_the_variable():
    with pytest.raises(MissingAPIKeyError) as e:
        GeminiVisionBackend(Settings(api_key=None))
    assert "GEMINI_API_KEY" in e.value.user_message and "ANTHROPIC" not in e.value.user_message


# ----------------------------------------------------------------- response handling
def test_thought_parts_are_ignored_and_text_parts_joined():
    parts = [_Part("hidden reasoning", thought=True), _Part('{"a":'), _Part(" 1}")]
    b, _ = backend_with(_Response([_Candidate(parts)]))
    assert run(b) == '{"a": 1}'


def test_enum_finish_reasons_from_the_real_sdk_are_understood():
    b, _ = backend_with(ok_response("{}", types.FinishReason.STOP))
    assert run(b) == "{}"
    b, _ = backend_with(ok_response("{", types.FinishReason.MAX_TOKENS))
    with pytest.raises(ModelResponseError):
        run(b)


def test_empty_missing_or_truncated_replies_raise_model_response_error():
    for resp in (_Response([]), ok_response("   "), _Response([_Candidate([_Part("t", thought=True)])]),
                 ok_response("{}", "OTHER"), ok_response('{"is_prescription": tr', "MAX_TOKENS")):
        b, _ = backend_with(resp)
        with pytest.raises(ModelResponseError) as e:
            run(b)
        assert e.value.code == "UNEXPECTED_MODEL_RESPONSE" and e.value.retryable


def test_safety_blocks_raise_content_blocked_and_are_not_retryable():
    cases = [ok_response("", "SAFETY"), ok_response("", types.FinishReason.SAFETY),
             ok_response("", "PROHIBITED_CONTENT"), ok_response("", "IMAGE_SAFETY"),
             ok_response("", "BLOCKLIST"), _Response([], block_reason="SAFETY"),
             _Response([], block_reason="PROHIBITED_CONTENT")]
    for resp in cases:
        b, _ = backend_with(resp)
        with pytest.raises(VisionContentBlockedError) as e:
            run(b)
        assert e.value.code == "CONTENT_BLOCKED" and not e.value.retryable


# -------------------------------------------------------------------- API errors
def _raises(error, expected):
    b, _ = backend_with(error)
    with pytest.raises(expected) as info:
        run(b)
    assert FAKE_KEY not in info.value.user_message
    assert FAKE_KEY not in str(info.value.details or "")
    return info.value


def test_invalid_api_key_is_detected_even_though_gemini_returns_http_400():
    err = _ApiError(400, "INVALID_ARGUMENT", "API key not valid. Please pass a valid API key. [reason: API_KEY_INVALID]")
    e = _raises(err, VisionAuthError)
    assert e.code == "AUTHENTICATION_ERROR" and not e.retryable and "GEMINI_API_KEY" in e.user_message
    _raises(_ApiError(400, "INVALID_ARGUMENT", "API key expired. Please renew the API key."), VisionAuthError)


def test_permission_denied_maps_to_auth_error():
    _raises(_ApiError(403, "PERMISSION_DENIED", "Your API key doesn't have the required permissions"), VisionAuthError)


def test_quota_and_rate_limit_errors():
    e = _raises(_ApiError(429, "RESOURCE_EXHAUSTED", "You exceeded your current quota, please check your plan and billing details."),
                VisionQuotaError)
    assert e.code == "QUOTA_EXCEEDED" and e.retryable
    e = _raises(_ApiError(400, "FAILED_PRECONDITION", "Gemini API free tier is not available in your country. Please enable billing"),
                VisionQuotaError)
    assert e.code == "QUOTA_EXCEEDED" and not e.retryable and "billing" in e.user_message.lower()


def test_unknown_model_and_bad_request_are_configuration_errors():
    e = _raises(_ApiError(404, "NOT_FOUND", "models/gemini-9 is not found"), ConfigurationError)
    assert "GEMINI_MODEL" in e.user_message
    e = _raises(_ApiError(400, "INVALID_ARGUMENT", "Thinking level MINIMAL is not supported"), ConfigurationError)
    assert e.category == "configuration"


def test_timeouts_and_network_failures_are_retryable_network_errors():
    for err in (_ApiError(504, "DEADLINE_EXCEEDED", "deadline"), TimeoutError("read timed out"),
                ConnectError("connection refused"), ConnectionResetError("reset")):
        e = _raises(err, VisionNetworkError)
        assert e.code == "NETWORK_ERROR" and e.retryable


def test_server_side_and_unknown_errors_are_retryable_service_errors():
    for err in (_ApiError(500, "INTERNAL", "oops"), _ApiError(503, "UNAVAILABLE", "overloaded"),
                RuntimeError("something odd " + FAKE_KEY)):
        e = _raises(err, VisionServiceError)
        assert e.retryable


# ---------------------------------------- full pipeline with Gemini-shaped replies
def _analyze(sample):
    import json
    b, client = backend_with(ok_response(json.dumps(load_sample(sample), ensure_ascii=False)))
    return analyze_prescription(IMG, backend=b, settings=SETTINGS), client


def test_english_prescription_stays_english():
    data, client = _analyze("english")
    m = data.medications[0]
    assert m.medication_name.original_text == "Amoxicillin" and m.medication_name.language == Language.ENGLISH
    assert m.frequency.original_text == "Three times daily"
    assert client.kwargs["contents"][0].inline_data.mime_type == "image/jpeg"


def test_arabic_prescription_stays_arabic_with_diacritics():
    data, _ = _analyze("arabic")
    m = data.medications[0]
    assert m.dose.original_text == "حبتين" and m.dose.language == Language.ARABIC
    assert m.frequency.original_text == "ثلاث مرات يومياً"


def test_mixed_prescription_preserves_each_fields_own_language():
    data, _ = _analyze("mixed")
    m = data.medications[0]
    assert (m.medication_name.original_text, m.medication_name.language) == ("Panadol", Language.ENGLISH)
    assert (m.dose.original_text, m.dose.language) == ("حبتين", Language.ARABIC)
    assert (m.strength.original_text, m.strength.language) == ("500 mg", Language.ENGLISH)
    assert (m.food_instructions.original_text, m.food_instructions.language) == ("بعد الأكل", Language.ARABIC)
    assert data.document_language == Language.MIXED


def test_illegible_and_missing_details_are_distinguished_and_never_guessed():
    data, _ = _analyze("unclear")
    m = data.medications[0]
    assert m.medication_name.status == FieldStatus.UNCLEAR and m.medication_name.original_text is None
    assert m.medication_name.uncertain_reading == "Amox??"        # audit only, never printed
    assert m.frequency.status == FieldStatus.NOT_SPECIFIED         # absent: NOT the same as unclear
    assert m.duration.status == FieldStatus.NOT_SPECIFIED
    assert data.medications[1].frequency.status == FieldStatus.UNCLEAR
    assert data.requires_verification


def test_non_json_and_incomplete_json_from_the_model_raise_model_response_error():
    for text in ("Sorry, I cannot read this.", '{"is_prescription": true, "medications": [{"medication_name": {"sta'):
        b, _ = backend_with(ok_response(text))
        with pytest.raises(ModelResponseError):
            analyze_prescription(IMG, backend=b, settings=SETTINGS)


def test_quota_and_blocking_errors_surface_in_process_prescription_result():
    b, _ = backend_with(_ApiError(429, "RESOURCE_EXHAUSTED", "quota"))
    r = process_prescription(IMG, backend=b, settings=SETTINGS, generate_pdf=False)
    assert not r.success and r.error.code == "QUOTA_EXCEEDED" and r.error.retryable
    b, _ = backend_with(ok_response("", "SAFETY"))
    r = process_prescription(IMG, backend=b, settings=SETTINGS, generate_pdf=False)
    assert not r.success and r.error.code == "CONTENT_BLOCKED" and not r.error.retryable
    b, _ = backend_with(_ApiError(400, "INVALID_ARGUMENT", "API key not valid [API_KEY_INVALID]"))
    r = process_prescription(IMG, backend=b, settings=SETTINGS, generate_pdf=False)
    assert r.error.code == "AUTHENTICATION_ERROR" and r.error.category == "configuration"


# ------------------------------------------------- retry policy and 503 handling
def test_retry_policy_is_limited_to_503_504_with_exponential_backoff():
    r = build_retry_options(Settings(api_key=FAKE_KEY), types)
    assert r.attempts == 3                                   # 1 request + 2 retries (default setting)
    assert list(r.http_status_codes) == [503, 504] == list(RETRY_STATUS_CODES)
    assert 429 not in r.http_status_codes and 400 not in r.http_status_codes
    assert r.initial_delay == 3.0 and r.exp_base == 2.0 and r.max_delay == 30.0
    assert build_retry_options(Settings(api_key=FAKE_KEY, api_max_retries=0), types).attempts == 1


def test_real_sdk_client_accepts_our_timeout_and_retry_options_without_any_network_call():
    backend = GeminiVisionBackend(Settings(api_key=FAKE_KEY, api_timeout_seconds=45, api_max_retries=1))
    assert backend._client is not None                       # constructing a client sends no request


def test_http_503_high_demand_gives_a_clear_retryable_error_mentioning_gemini_model():
    err = _ApiError(503, "UNAVAILABLE", "This model is currently experiencing high demand. "
                    "Spikes in demand are usually temporary.")
    e = _raises(err, VisionServiceError)
    assert e.code == "VISION_API_ERROR" and e.retryable
    assert "503" in e.user_message and "GEMINI_MODEL" in e.user_message
