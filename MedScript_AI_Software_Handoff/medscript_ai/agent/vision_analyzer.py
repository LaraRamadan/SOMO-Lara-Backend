"""Vision-model backends.

``VisionBackend`` is a tiny interface: image bytes in, raw text (JSON) out.
Swap in another provider by implementing ``analyze_image``. The API key is
read from the environment (``Settings``), never from source code.

The default backend uses Google's official **Gen AI SDK** (``google-genai``) and the
Gemini API. Behaviour verified against Google's documentation (2026-12-23):

* ``client.models.generate_content(model=..., contents=[image_part, text], config=...)``
* image as ``types.Part.from_bytes(data=..., mime_type=...)`` (PNG/JPEG/WEBP/HEIC/HEIF)
* structured output: ``response_mime_type="application/json"`` + ``response_json_schema``
* ``media_resolution=HIGH`` (Google: optimal for most image use cases; helps handwriting)
* recent Gemini models ignore custom temperature/top_p/top_k, so none are sent
* an invalid API key is reported as HTTP **400** ``INVALID_ARGUMENT`` / ``API_KEY_INVALID``
  (not 401); quota/rate limits as 429 ``RESOURCE_EXHAUSTED``; billing preconditions as
  400 ``FAILED_PRECONDITION``; timeouts as 504 ``DEADLINE_EXCEEDED``; overload as 503 ``UNAVAILABLE``.
* thinking tokens count against ``max_output_tokens``, so the default limit is generous.
"""
from __future__ import annotations

import json
import logging
import re
from typing import Any, Optional, Protocol, Union

from medscript_ai.config import Settings
from medscript_ai.errors import (
    ConfigurationError,
    MedScriptError,
    ModelResponseError,
    UnsupportedImageFormatError,
    VisionAuthError,
    VisionContentBlockedError,
    VisionNetworkError,
    VisionQuotaError,
    VisionServiceError,
)
from medscript_ai.prompts.prescription_prompt import RESPONSE_JSON_SCHEMA

logger = logging.getLogger(__name__)

#: Automatic retries (done inside the SDK) are limited to TEMPORARY server-side conditions:
#: 503 UNAVAILABLE ("high demand") and 504 DEADLINE_EXCEEDED. 429 (quota) is deliberately NOT retried
#: automatically - repeating it only burns quota - and 4xx errors such as an invalid key never are.
#: Exponential backoff: wait ~3 s, then ~6 s (plus jitter), capped at 30 s. With the default
#: MEDSCRIPT_API_MAX_RETRIES=2 that is at most 3 requests per image.
RETRY_STATUS_CODES = (503, 504)
RETRY_INITIAL_DELAY = 3.0   # seconds before the first retry
RETRY_EXP_BASE = 2.0
RETRY_MAX_DELAY = 30.0
RETRY_JITTER = 1.0

#: Image MIME types the Gemini API accepts (we always send JPEG; the check guards direct callers).
SUPPORTED_MEDIA_TYPES = {"image/jpeg", "image/png", "image/webp", "image/heic", "image/heif"}

#: Candidate finish reasons / prompt block reasons that mean "blocked by safety/policy".
_BLOCKED_NAMES = {
    "SAFETY", "BLOCKLIST", "PROHIBITED_CONTENT", "SPII", "RECITATION", "OTHER_BLOCKED",
    "IMAGE_SAFETY", "IMAGE_PROHIBITED_CONTENT", "IMAGE_RECITATION",
}
_OK_FINISH = {None, "", "STOP", "FINISH_REASON_UNSPECIFIED"}


class VisionBackend(Protocol):
    def analyze_image(
        self, image_bytes: bytes, media_type: str, system_prompt: str, user_prompt: str
    ) -> str:
        """Return the model's raw text reply (JSON)."""
        ...


def _import_genai():
    try:
        from google import genai
        from google.genai import errors, types
    except ImportError:
        raise ConfigurationError(
            "The 'google-genai' package is not installed, so prescriptions cannot be analysed. "
            "Run: python -m pip install -r requirements.txt",
            details="google-genai missing",
        )
    return genai, types, errors


def _enum_name(value: Any) -> Optional[str]:
    """'FinishReason.STOP' / enum member / 'STOP' -> 'STOP'."""
    if value is None:
        return None
    name = getattr(value, "name", None) or str(value)
    return name.rsplit(".", 1)[-1].strip().upper()


def _error_text(exc: BaseException) -> str:
    return f"{exc}".lower()


_NETWORK_HINTS = ("timeout", "timedout", "connect", "transport", "network", "readerror",
                  "remoteprotocol", "dns", "ssl")


def _looks_like_network_error(exc: BaseException) -> bool:
    if isinstance(exc, (TimeoutError, ConnectionError)):
        return True
    names = " ".join(c.__name__.lower() for c in type(exc).__mro__)
    return any(h in names for h in _NETWORK_HINTS)


def build_retry_options(settings: Settings, types: Any) -> Any:
    """``types.HttpRetryOptions`` for the client. ``attempts`` counts the first request too."""
    return types.HttpRetryOptions(
        attempts=settings.api_max_retries + 1,
        initial_delay=RETRY_INITIAL_DELAY,
        exp_base=RETRY_EXP_BASE,
        max_delay=RETRY_MAX_DELAY,
        jitter=RETRY_JITTER,
        http_status_codes=list(RETRY_STATUS_CODES),
    )


class GeminiVisionBackend:
    """Gemini vision through the official ``google-genai`` SDK."""

    def __init__(self, settings: Settings, client: Optional[Any] = None) -> None:
        api_key = settings.require_api_key()  # raises MissingAPIKeyError (before anything else)
        self._genai, self._types, self._errors = _import_genai()
        self._settings = settings
        if client is not None:
            self._client = client
        else:
            types = self._types
            self._client = self._genai.Client(
                api_key=api_key,
                http_options=types.HttpOptions(
                    timeout=int(settings.api_timeout_seconds * 1000),  # milliseconds
                    retry_options=build_retry_options(settings, types),
                ),
            )

    # ------------------------------------------------------------------ request
    def build_request(
        self, image_bytes: bytes, media_type: str, system_prompt: str, user_prompt: str
    ) -> dict:
        """Keyword arguments for ``client.models.generate_content`` (no sampling parameters)."""
        if media_type not in SUPPORTED_MEDIA_TYPES:
            raise UnsupportedImageFormatError(
                f"Image type '{media_type}' cannot be sent to Gemini. Use PNG, JPEG or WEBP."
            )
        if not image_bytes:
            raise UnsupportedImageFormatError("The image data is empty.")
        types = self._types
        cfg: dict[str, Any] = dict(
            system_instruction=system_prompt,
            response_mime_type="application/json",
            response_json_schema=RESPONSE_JSON_SCHEMA,
            max_output_tokens=self._settings.max_tokens,
            media_resolution=types.MediaResolution.MEDIA_RESOLUTION_HIGH,
        )
        if self._settings.thinking_level:
            cfg["thinking_config"] = types.ThinkingConfig(
                thinking_level=types.ThinkingLevel[self._settings.thinking_level.upper()]
            )
        return dict(
            model=self._settings.vision_model,
            # Google advises placing the text prompt after a single image part.
            contents=[types.Part.from_bytes(data=image_bytes, mime_type=media_type), user_prompt],
            config=types.GenerateContentConfig(**cfg),
        )

    # ------------------------------------------------------------------ calling
    def analyze_image(
        self, image_bytes: bytes, media_type: str, system_prompt: str, user_prompt: str
    ) -> str:
        params = self.build_request(image_bytes, media_type, system_prompt, user_prompt)
        try:
            response = self._client.models.generate_content(**params)
        except MedScriptError:
            raise
        except Exception as exc:
            raise self._map_exception(exc) from None   # never chain: keep raw SDK text out of tracebacks
        return self._extract_text(response)

    def ping(self) -> None:
        """One tiny text-only request (used by ``doctor --check-api``). Raises MedScriptError."""
        try:
            self._client.models.generate_content(
                model=self._settings.vision_model,
                contents="Reply with the single word: ok",
                config=self._types.GenerateContentConfig(max_output_tokens=256),
            )
        except MedScriptError:
            raise
        except Exception as exc:
            raise self._map_exception(exc) from None

    # --------------------------------------------------------------- error mapping
    def _map_exception(self, exc: BaseException) -> MedScriptError:
        text = _error_text(exc)
        code = getattr(exc, "code", None)
        if not isinstance(code, int):
            m = re.match(r"\s*(\d{3})\b", f"{exc}")
            code = int(m.group(1)) if m else None
        status = str(getattr(exc, "status", None) or "").upper()

        if isinstance(exc, self._errors.APIError):
            logger.warning("Gemini API error: http=%s status=%s", code, status or "-")
            key_problem = ("api_key_invalid" in text or "api key not valid" in text
                           or "api key expired" in text or "api key not found" in text)
            if key_problem or code in (401, 403) or status in ("UNAUTHENTICATED", "PERMISSION_DENIED"):
                return VisionAuthError(details=f"http={code}")
            if code == 429 or status == "RESOURCE_EXHAUSTED":
                return VisionQuotaError(details=f"http={code}")
            if status == "FAILED_PRECONDITION" or (code == 400 and "billing" in text):
                return VisionQuotaError(
                    "The Gemini API is not available for this project/region without billing. "
                    "Enable billing in Google AI Studio (see https://ai.google.dev/gemini-api/docs/billing).",
                    details=f"http={code} FAILED_PRECONDITION", retryable=False)
            if code == 404 or status == "NOT_FOUND":
                return ConfigurationError(
                    f"The model '{self._settings.vision_model}' was not found or is not available to this "
                    "API key. Check GEMINI_MODEL against https://ai.google.dev/gemini-api/docs/models",
                    details="404 model not found")
            if code in (408, 504) or status == "DEADLINE_EXCEEDED":
                return VisionNetworkError(
                    "The Gemini API did not answer in time (timeout). Try again, or raise MEDSCRIPT_API_TIMEOUT.",
                    details=f"http={code}")
            if code == 400 or status == "INVALID_ARGUMENT":
                return ConfigurationError(
                    "The Gemini API rejected the request (HTTP 400). Check GEMINI_MODEL, "
                    "GEMINI_THINKING_LEVEL and MEDSCRIPT_MAX_TOKENS.", details="400 invalid argument")
            if code == 503 or status == "UNAVAILABLE":
                return VisionServiceError(
                    "The Gemini model is temporarily overloaded (HTTP 503, high demand) and did not recover "
                    "after automatic retries. Please try again in a minute, or choose another model with "
                    "GEMINI_MODEL.", details="http=503 UNAVAILABLE")
            return VisionServiceError(details=f"http={code} status={status or '-'}")

        if _looks_like_network_error(exc):
            logger.warning("Gemini network error: %s", type(exc).__name__)
            return VisionNetworkError(details=type(exc).__name__)
        logger.warning("Unexpected error calling Gemini: %s", type(exc).__name__)
        return VisionServiceError(details=type(exc).__name__)

    # ------------------------------------------------------------ response checks
    @staticmethod
    def _extract_text(response: Any) -> str:
        feedback = getattr(response, "prompt_feedback", None)
        block = _enum_name(getattr(feedback, "block_reason", None))
        if block and block != "BLOCKED_REASON_UNSPECIFIED":
            logger.warning("Gemini blocked the prompt: %s", block)
            raise VisionContentBlockedError(details=f"prompt blocked: {block}")

        candidates = getattr(response, "candidates", None) or []
        if not candidates:
            raise ModelResponseError("The AI model returned no answer. Please try again.",
                                     details="no candidates")
        cand = candidates[0]
        finish = _enum_name(getattr(cand, "finish_reason", None))
        if finish in _BLOCKED_NAMES or (finish and ("SAFETY" in finish or finish.startswith("IMAGE_"))):
            logger.warning("Gemini stopped for safety/policy: %s", finish)
            raise VisionContentBlockedError(details=f"finish_reason={finish}")
        if finish == "MAX_TOKENS":
            raise ModelResponseError(
                "The AI model's answer was cut off before it finished. Try again, or raise MEDSCRIPT_MAX_TOKENS.",
                details="finish_reason=MAX_TOKENS")

        content = getattr(cand, "content", None)
        parts = getattr(content, "parts", None) or []
        text = "".join(
            (getattr(p, "text", None) or "") for p in parts if not getattr(p, "thought", False)
        )
        if finish not in _OK_FINISH:
            raise ModelResponseError("The AI model stopped unexpectedly. Please try again.",
                                     details=f"finish_reason={finish}")
        if not text.strip():
            raise ModelResponseError("The AI model returned an empty response.", details="empty text")
        return text


class StaticVisionBackend:
    """Returns a fixed reply. For tests, demos and offline development only."""

    def __init__(self, response: Union[str, dict]) -> None:
        self.response = response if isinstance(response, str) else json.dumps(response, ensure_ascii=False)
        self.calls: list[dict] = []

    def analyze_image(
        self, image_bytes: bytes, media_type: str, system_prompt: str, user_prompt: str
    ) -> str:
        self.calls.append({"bytes": len(image_bytes), "media_type": media_type})
        return self.response


def build_default_backend(settings: Settings) -> VisionBackend:
    return GeminiVisionBackend(settings)
