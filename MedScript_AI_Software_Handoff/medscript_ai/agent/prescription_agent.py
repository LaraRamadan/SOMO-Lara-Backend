"""Orchestration: image -> structured data -> schedule -> PDF.

Public, importable entry points (also re-exported from ``medscript_ai``):

* :func:`analyze_prescription`   image -> validated :class:`PrescriptionData`
* :func:`extract_medications`    image -> ``list[Medication]``
* :func:`process_prescription`   image -> data + schedule + PDF (never raises by default)
"""
from __future__ import annotations

import logging
import time
from datetime import datetime, timezone
from pathlib import Path
from typing import Optional, Union

from medscript_ai.agent.extraction import parse_model_response
from medscript_ai.agent.schedule import generate_medication_schedule
from medscript_ai.agent.validation import validate_prescription
from medscript_ai.agent.vision_analyzer import VisionBackend, build_default_backend
from medscript_ai.config import Settings, load_settings
from medscript_ai.errors import MedScriptError
from medscript_ai.image_processing.image_preprocessing import (
    ImageSource,
    assess_quality,
    check_quality_or_raise,
    encode_for_api,
    load_image,
    preprocess_image,
)
from medscript_ai.models.prescription_schema import (
    ErrorInfo,
    Medication,
    PrescriptionData,
    PrescriptionResult,
    ProcessingMetadata,
)
from medscript_ai.prompts.prescription_prompt import PROMPT_VERSION, SYSTEM_PROMPT, USER_PROMPT

logger = logging.getLogger(__name__)


class PrescriptionAgent:
    """Holds a vision backend and settings; reuse one instance across requests."""

    def __init__(self, backend: Optional[VisionBackend] = None, settings: Optional[Settings] = None):
        self.settings = settings or load_settings()
        self._backend = backend

    @property
    def backend(self) -> VisionBackend:
        if self._backend is None:  # created lazily: raises MissingAPIKeyError if no key
            self._backend = build_default_backend(self.settings)
        return self._backend

    # ----------------------------------------------------------------- analysis
    def analyze_prescription(self, image: ImageSource, *, preprocess: bool = True) -> PrescriptionData:
        started = time.monotonic()
        s = self.settings

        loaded = load_image(image, max_bytes=s.max_image_bytes)
        if preprocess:
            prep = preprocess_image(loaded, s)
            check_quality_or_raise(prep.quality, s)
            working, steps, quality = prep.processed, prep.steps, prep.quality
        else:
            quality = assess_quality(loaded.image, s)
            check_quality_or_raise(quality, s)
            working, steps = loaded.image, []

        payload, media_type = encode_for_api(working)
        raw = self.backend.analyze_image(payload, media_type, SYSTEM_PROMPT, USER_PROMPT)

        metadata = ProcessingMetadata(
            processed_at=datetime.now(timezone.utc).isoformat(timespec="seconds"),
            model_name=s.vision_model,
            prompt_version=PROMPT_VERSION,
            image_format=loaded.format,
            image_width=loaded.original_size[0],
            image_height=loaded.original_size[1],
            image_sha256=loaded.sha256,
            preprocessing_steps=steps,
            quality_issues=list(quality.issues),
        )
        data = parse_model_response(raw, metadata=metadata)
        data = validate_prescription(data, min_confidence=s.min_confidence)
        data.metadata.processing_seconds = round(time.monotonic() - started, 2)
        return data

    def extract_medications(self, image: ImageSource, *, preprocess: bool = True) -> list[Medication]:
        return self.analyze_prescription(image, preprocess=preprocess).medications

    # --------------------------------------------------------------- end to end
    def process_prescription(
        self,
        image: ImageSource,
        output_pdf_path: Union[str, Path, None] = None,
        *,
        language: str = "auto",
        generate_pdf: bool = True,
        raise_on_error: bool = False,
    ) -> PrescriptionResult:
        """Run the whole pipeline.

        By default technical failures are returned as ``result.error`` instead of
        being raised, so a web backend can always serialise the result.
        Unclear handwriting is NOT a failure: ``success`` stays True and
        ``needs_verification`` tells you to flag it.
        """
        try:
            from medscript_ai.pdf.pdf_generator import generate_medication_pdf

            data = self.analyze_prescription(image)
            schedule = generate_medication_schedule(data)
            pdf_path: Optional[str] = None
            if generate_pdf:
                target = Path(output_pdf_path) if output_pdf_path else (
                    self.settings.output_dir
                    / f"medication_schedule_{datetime.now().strftime('%Y%m%d_%H%M%S')}.pdf"
                )
                pdf_path = str(
                    generate_medication_pdf(data, target, language=language, settings=self.settings)
                )
            return PrescriptionResult(
                success=True,
                needs_verification=data.requires_verification,
                data=data,
                schedule=schedule,
                pdf_path=pdf_path,
            )
        except MedScriptError as exc:
            if raise_on_error:
                raise
            logger.warning("Prescription processing failed: %s (%s)", exc.code, exc.details or "-")
            return PrescriptionResult(success=False, error=exc.to_info())
        except Exception:  # pragma: no cover - last-resort guard
            if raise_on_error:
                raise
            logger.exception("Unexpected error while processing a prescription")
            return PrescriptionResult(
                success=False,
                error=ErrorInfo(
                    code="INTERNAL_ERROR",
                    message="An unexpected error occurred while processing the prescription.",
                    category="internal",
                    retryable=False,
                ),
            )


# ------------------------------------------------- module-level convenience functions
def analyze_prescription(
    image: ImageSource,
    *,
    backend: Optional[VisionBackend] = None,
    settings: Optional[Settings] = None,
    preprocess: bool = True,
) -> PrescriptionData:
    """Analyse a prescription image and return validated structured data.

    ``image`` may be a file path, ``bytes``, a binary file object or a PIL image.
    """
    return PrescriptionAgent(backend, settings).analyze_prescription(image, preprocess=preprocess)


def extract_medications(
    image: ImageSource,
    *,
    backend: Optional[VisionBackend] = None,
    settings: Optional[Settings] = None,
) -> list[Medication]:
    """Return only the medications. (Makes its own model call; if you already
    called :func:`analyze_prescription`, use ``result.medications`` instead.)"""
    return PrescriptionAgent(backend, settings).extract_medications(image)


def process_prescription(
    image: ImageSource,
    output_pdf_path: Union[str, Path, None] = None,
    *,
    language: str = "auto",
    generate_pdf: bool = True,
    raise_on_error: bool = False,
    backend: Optional[VisionBackend] = None,
    settings: Optional[Settings] = None,
) -> PrescriptionResult:
    """One call: image -> data + schedule + PDF. See :meth:`PrescriptionAgent.process_prescription`."""
    return PrescriptionAgent(backend, settings).process_prescription(
        image, output_pdf_path, language=language, generate_pdf=generate_pdf,
        raise_on_error=raise_on_error,
    )
