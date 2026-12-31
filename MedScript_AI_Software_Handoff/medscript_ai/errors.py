"""Exception hierarchy for MedScript AI.

Two very different situations exist and the integration code must tell them apart:

* A **technical failure** (bad file, missing API key, network error, PDF error ...)
  is reported with a :class:`MedScriptError` subclass (or, when using
  ``process_prescription``, with ``PrescriptionResult.error``).
* A **successfully processed prescription with unclear handwriting** is NOT an
  error. It returns data whose fields are marked ``unclear`` / ``not_specified``
  and whose ``requires_verification`` flag is set.

Messages are safe to show to end users: they never contain API keys, file
contents or raw provider error bodies.
"""
from __future__ import annotations

from typing import Optional


class MedScriptError(Exception):
    """Base class for all expected, handled errors."""

    code: str = "MEDSCRIPT_ERROR"
    category: str = "internal"
    retryable: bool = False
    default_message: str = "An error occurred while processing the prescription."

    def __init__(
        self,
        message: Optional[str] = None,
        *,
        details: Optional[str] = None,
        retryable: Optional[bool] = None,
    ) -> None:
        self.user_message = message or self.default_message
        if retryable is not None:  # per-instance override of the class default
            self.retryable = retryable
        #: Optional technical hint for developers/logs. Never contains secrets.
        self.details = details
        super().__init__(self.user_message)

    def to_info(self):
        """Return a serialisable :class:`ErrorInfo` (imported lazily to avoid cycles)."""
        from medscript_ai.models.prescription_schema import ErrorInfo

        return ErrorInfo(
            code=self.code,
            message=self.user_message,
            category=self.category,
            retryable=self.retryable,
        )


# ----------------------------------------------------------------- input errors
class InvalidImageError(MedScriptError):
    code = "INVALID_IMAGE"
    category = "input"
    default_message = "The uploaded file is not a valid prescription image."


class UnsupportedImageFormatError(InvalidImageError):
    code = "UNSUPPORTED_IMAGE_FORMAT"
    default_message = "Unsupported image format. Please upload a PNG or JPG/JPEG image."


class CorruptedImageError(InvalidImageError):
    code = "CORRUPTED_IMAGE"
    default_message = "The image file is corrupted or incomplete and could not be opened."


class EmptyImageError(InvalidImageError):
    code = "EMPTY_IMAGE"
    default_message = "The uploaded image is empty or blank."


class ImageTooLargeError(InvalidImageError):
    code = "IMAGE_TOO_LARGE"
    default_message = "The uploaded image is too large. Please upload a smaller image."


class PoorImageQualityError(InvalidImageError):
    code = "POOR_IMAGE_QUALITY"
    default_message = (
        "The image quality is too low to read (for example, it is extremely small). "
        "Please upload a clearer, larger photo of the prescription."
    )


# ------------------------------------------------------------ configuration errors
class ConfigurationError(MedScriptError):
    code = "CONFIGURATION_ERROR"
    category = "configuration"
    default_message = "The AI component is not configured correctly."


class MissingDependencyError(ConfigurationError):
    code = "MISSING_DEPENDENCY"
    default_message = "Required Python packages are not installed. Run: pip install -r requirements.txt"


class MissingAPIKeyError(ConfigurationError):
    code = "MISSING_API_KEY"
    default_message = (
        "No Gemini API key is configured. Set the GEMINI_API_KEY environment variable "
        "(see .env.example). Get a key at https://aistudio.google.com/apikey"
    )


class FontNotFoundError(ConfigurationError):
    code = "FONT_NOT_FOUND"
    default_message = "A required PDF font was not found. See the README section 'Arabic fonts'."


# ------------------------------------------------------------------ service errors
class VisionServiceError(MedScriptError):
    code = "VISION_API_ERROR"
    category = "service"
    retryable = True
    default_message = "The AI vision service returned an error. Please try again."


class VisionNetworkError(VisionServiceError):
    code = "NETWORK_ERROR"
    default_message = "Could not reach the AI vision service. Check the network connection and try again."


class VisionRateLimitError(VisionServiceError):
    code = "RATE_LIMITED"
    default_message = "The AI vision service is busy (rate limit reached). Please try again shortly."


class VisionQuotaError(VisionRateLimitError):
    """Gemini HTTP 429 (RESOURCE_EXHAUSTED) or a billing precondition failure."""

    code = "QUOTA_EXCEEDED"
    default_message = (
        "The Gemini API quota or rate limit was reached. Wait a minute and try again; if it keeps "
        "happening, check your usage limits and billing in Google AI Studio."
    )


class VisionAuthError(VisionServiceError):
    code = "AUTHENTICATION_ERROR"
    category = "configuration"
    retryable = False
    default_message = (
        "The Gemini API key was rejected (invalid, expired or without permission). "
        "Check GEMINI_API_KEY."
    )


# ----------------------------------------------------------- model / data errors
class ModelResponseError(MedScriptError):
    code = "UNEXPECTED_MODEL_RESPONSE"
    category = "model_output"
    retryable = True
    default_message = "The AI model returned a response that could not be understood. Please try again."


class VisionContentBlockedError(ModelResponseError):
    """The model declined / was blocked by a safety filter. Retrying the same image will not help."""

    code = "CONTENT_BLOCKED"
    retryable = False
    default_message = (
        "The AI service declined to process this image (safety filter). "
        "Try a clearer photo of the prescription, or read the prescription manually."
    )


class InvalidDataError(MedScriptError):
    code = "INVALID_PRESCRIPTION_DATA"
    category = "input"
    default_message = "The prescription data is not in the expected structure."


# -------------------------------------------------------------------- output errors
class PdfGenerationError(MedScriptError):
    code = "PDF_GENERATION_ERROR"
    category = "output"
    default_message = "The PDF could not be generated."
