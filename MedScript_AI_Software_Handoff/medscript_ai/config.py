"""Configuration loaded from environment variables (and an optional ``.env`` file).

No secret is ever hard-coded. ``Settings.__repr__`` hides the API key.
"""
from __future__ import annotations

import os
from dataclasses import dataclass, field
from pathlib import Path
from typing import Optional

from dotenv import load_dotenv

from medscript_ai.errors import ConfigurationError, MissingAPIKeyError

PACKAGE_DIR = Path(__file__).resolve().parent
DEFAULT_FONT_DIR = PACKAGE_DIR / "pdf" / "fonts"

#: Default Gemini model. Override with GEMINI_MODEL (the ONLY place the default is defined).
#: "gemini-3.5-flash-lite" is listed as a *stable* (GA) model on
#: https://ai.google.dev/gemini-api/docs/models/gemini-3.5-flash-lite : image input (PNG/JPEG/WEBP/
#: HEIC/HEIF), structured outputs and thinking supported, 65,536 max output tokens. Read 2026-12-31.
#: It was chosen because gemini-3.8-flash returned repeated HTTP 503 "high demand" errors.
#: Any other Gemini model that accepts images + structured output (e.g. gemini-3.8-flash) still
#: works through GEMINI_MODEL. Model availability changes; re-check the Models page.
DEFAULT_VISION_MODEL = "gemini-3.5-flash-lite"

#: Allowed GEMINI_THINKING_LEVEL values. "low" is supported by gemini-3.5-flash-lite and
#: gemini-3.8-flash. ("minimal" works on flash-lite but is rejected by gemini-3.8-flash with
#: HTTP 400, so it is deliberately not offered; flash-lite's *default* thinking level is minimal.)
THINKING_LEVELS = ("low", "medium", "high")

#: Max output tokens of both models above is 65,536; thinking tokens count against max_output_tokens.
MAX_TOKENS_LIMIT = 65536


@dataclass(frozen=True)
class Settings:
    api_key: Optional[str] = field(default=None, repr=False)
    vision_model: str = DEFAULT_VISION_MODEL
    api_timeout_seconds: float = 120.0
    api_max_retries: int = 2
    max_tokens: int = 16000
    thinking_level: Optional[str] = None   # None = model default
    max_image_bytes: int = 15 * 1024 * 1024
    max_image_side: int = 2000          # longest side after downscaling (pixels)
    min_image_side_error: int = 150     # smaller than this -> PoorImageQualityError
    min_image_side_warning: int = 600   # smaller than this -> LOW_RESOLUTION warning
    min_confidence: float = 0.6         # below this -> LOW_CONFIDENCE review warning
    font_dir: Path = DEFAULT_FONT_DIR
    allow_system_font_fallback: bool = True
    output_dir: Path = Path("output")
    log_level: str = "WARNING"

    def require_api_key(self) -> str:
        if not self.api_key or not self.api_key.strip():
            raise MissingAPIKeyError()
        return self.api_key


def _get_float(name: str, default: Optional[float], empty_means_none: bool = False) -> Optional[float]:
    raw = os.getenv(name)
    if raw is None:
        return default
    if raw.strip() == "":
        return None if empty_means_none else default
    try:
        return float(raw)
    except ValueError:
        raise ConfigurationError(f"Environment variable {name} must be a number.")


def _get_int(name: str, default: int) -> int:
    raw = os.getenv(name)
    if raw is None or raw.strip() == "":
        return default
    try:
        return int(raw)
    except ValueError:
        raise ConfigurationError(f"Environment variable {name} must be an integer.")


def _get_bool(name: str, default: bool) -> bool:
    raw = os.getenv(name)
    if raw is None or raw.strip() == "":
        return default
    return raw.strip().lower() in {"1", "true", "yes", "on"}


def load_settings(env_file: Optional[str] = None) -> Settings:
    """Build :class:`Settings` from the environment.

    Args:
        env_file: optional path of a ``.env`` file. By default python-dotenv
            searches the working directory and its parents. Real environment
            variables always win over ``.env`` values.
    """
    load_dotenv(env_file, override=False) if env_file else load_dotenv(override=False)
    max_mb = _get_float("MEDSCRIPT_MAX_IMAGE_MB", 15.0) or 15.0
    model = (os.getenv("GEMINI_MODEL") or DEFAULT_VISION_MODEL).strip()
    if model.lower().startswith("claude"):
        raise ConfigurationError(
            f"GEMINI_MODEL is set to '{model}', which is not a Gemini model. "
            f"Use a Gemini model ID such as '{DEFAULT_VISION_MODEL}'."
        )
    thinking = (os.getenv("GEMINI_THINKING_LEVEL") or "").strip().lower() or None
    if thinking is not None and thinking not in THINKING_LEVELS:
        raise ConfigurationError(
            f"GEMINI_THINKING_LEVEL must be one of {', '.join(THINKING_LEVELS)} (or empty); got '{thinking}'."
        )
    max_tokens = _get_int("MEDSCRIPT_MAX_TOKENS", 16000)
    if not 1000 <= max_tokens <= MAX_TOKENS_LIMIT:
        raise ConfigurationError(
            f"MEDSCRIPT_MAX_TOKENS must be between 1000 and {MAX_TOKENS_LIMIT} (got {max_tokens})."
        )
    return Settings(
        api_key=os.getenv("GEMINI_API_KEY") or None,
        vision_model=model,
        thinking_level=thinking,
        api_timeout_seconds=_get_float("MEDSCRIPT_API_TIMEOUT", 120.0) or 120.0,
        api_max_retries=_get_int("MEDSCRIPT_API_MAX_RETRIES", 2),
        max_tokens=max_tokens,
        max_image_bytes=int(max_mb * 1024 * 1024),
        max_image_side=_get_int("MEDSCRIPT_MAX_IMAGE_SIDE", 2000),
        min_confidence=_get_float("MEDSCRIPT_MIN_CONFIDENCE", 0.6) or 0.6,
        font_dir=Path(os.getenv("MEDSCRIPT_FONT_DIR") or DEFAULT_FONT_DIR),
        allow_system_font_fallback=_get_bool("MEDSCRIPT_ALLOW_SYSTEM_FONT_FALLBACK", True),
        output_dir=Path(os.getenv("MEDSCRIPT_OUTPUT_DIR") or "output"),
        log_level=(os.getenv("MEDSCRIPT_LOG_LEVEL") or "WARNING").upper(),
    )
