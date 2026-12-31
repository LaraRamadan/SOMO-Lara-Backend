"""Pydantic models for extracted prescription data, schedules and results.

Design rules (medical safety):

* Every extracted value is an :class:`ExtractedField` that keeps the **original
  text exactly as read**, its **own language** and a **status**
  (``recognized`` / ``unclear`` / ``not_specified``).
* Only ``recognized`` fields carry ``original_text``. For ``unclear`` fields the
  model's partial guess is kept apart in ``uncertain_reading`` (for audit only -
  it must never be displayed to patients as an instruction).
* There is deliberately NO normalised / translated copy of any value.
"""

from enum import Enum
from typing import Iterator, Optional

from pydantic import BaseModel, ConfigDict, Field, model_validator

from medscript_ai.utils.helpers import detect_language

SCHEMA_VERSION = "1.0"


class Language(str, Enum):
    ARABIC = "ar"
    ENGLISH = "en"
    MIXED = "mixed"
    UNKNOWN = "unknown"


class FieldStatus(str, Enum):
    RECOGNIZED = "recognized"        # clearly readable, extracted verbatim
    UNCLEAR = "unclear"              # written, but cannot be read reliably
    NOT_SPECIFIED = "not_specified"  # not written on the prescription


class Severity(str, Enum):
    INFO = "info"
    WARNING = "warning"
    CRITICAL = "critical"


class WarningCode(str, Enum):
    NO_PRESCRIPTION_FOUND = "NO_PRESCRIPTION_FOUND"
    NO_MEDICATIONS = "NO_MEDICATIONS"
    UNCLEAR_FIELD = "UNCLEAR_FIELD"
    MISSING_FIELD = "MISSING_FIELD"
    FIELD_MISMATCH = "FIELD_MISMATCH"
    DOSE_WITHOUT_UNIT = "DOSE_WITHOUT_UNIT"
    LOW_CONFIDENCE = "LOW_CONFIDENCE"
    POOR_LEGIBILITY = "POOR_LEGIBILITY"
    IMAGE_QUALITY = "IMAGE_QUALITY"


class Legibility(str, Enum):
    GOOD = "good"
    FAIR = "fair"
    POOR = "poor"
    UNKNOWN = "unknown"


# --------------------------------------------------------------------------- field
class ExtractedField(BaseModel):
    """One value read from the prescription."""

    original_text: Optional[str] = None
    language: Language = Language.UNKNOWN
    status: FieldStatus = FieldStatus.NOT_SPECIFIED
    uncertain_reading: Optional[str] = None

    @model_validator(mode="after")
    def _check_consistency(self) -> "ExtractedField":
        if self.status == FieldStatus.RECOGNIZED:
            if self.original_text is None or not self.original_text.strip():
                raise ValueError("a 'recognized' field must have non-empty original_text")
            if self.uncertain_reading is not None:
                raise ValueError("a 'recognized' field cannot have uncertain_reading")
            # Language is always derived from the text itself (deterministic).
            self.language = Language(detect_language(self.original_text))
        else:
            if self.original_text is not None:
                raise ValueError(
                    "only 'recognized' fields may carry original_text; "
                    "use uncertain_reading for unclear fields"
                )
            if self.status == FieldStatus.NOT_SPECIFIED and self.uncertain_reading is not None:
                raise ValueError("a 'not_specified' field cannot have uncertain_reading")
            self.language = (
                Language(detect_language(self.uncertain_reading))
                if self.uncertain_reading
                else Language.UNKNOWN
            )
        return self

    # -- constructors ---------------------------------------------------------
    @classmethod
    def recognized(cls, text: str) -> "ExtractedField":
        return cls(original_text=text.strip(), status=FieldStatus.RECOGNIZED)

    @classmethod
    def unclear(cls, uncertain_reading: Optional[str] = None) -> "ExtractedField":
        reading = uncertain_reading.strip() if uncertain_reading and uncertain_reading.strip() else None
        return cls(status=FieldStatus.UNCLEAR, uncertain_reading=reading)

    @classmethod
    def not_specified(cls) -> "ExtractedField":
        return cls(status=FieldStatus.NOT_SPECIFIED)

    # -- convenience ----------------------------------------------------------
    @property
    def is_recognized(self) -> bool:
        return self.status == FieldStatus.RECOGNIZED

    @property
    def is_unclear(self) -> bool:
        return self.status == FieldStatus.UNCLEAR

    @property
    def is_not_specified(self) -> bool:
        return self.status == FieldStatus.NOT_SPECIFIED


# ------------------------------------------------------------------------ medication
MEDICATION_FIELD_NAMES = (
    "medication_name",
    "strength",
    "dose",
    "frequency",
    "administration_time",
    "duration",
    "route",
    "food_instructions",
    "additional_instructions",
    "other_information",
)


class Medication(BaseModel):
    medication_name: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    strength: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    dose: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    frequency: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    administration_time: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    duration: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    route: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    food_instructions: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    additional_instructions: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    other_information: ExtractedField = Field(default_factory=ExtractedField.not_specified)

    def iter_fields(self) -> Iterator[tuple[str, ExtractedField]]:
        for name in MEDICATION_FIELD_NAMES:
            yield name, getattr(self, name)


# ---------------------------------------------------------------------------- warnings
class VerificationWarning(BaseModel):
    code: WarningCode
    severity: Severity = Severity.WARNING
    medication_number: Optional[int] = None  # 1-based; None = prescription-level
    field_name: Optional[str] = None
    message_en: str
    message_ar: str


# --------------------------------------------------------------------------- metadata
class ProcessingMetadata(BaseModel):
    # fields such as model_name / model_confidence are intentional (silences pydantic's 'model_' warning)
    model_config = ConfigDict(protected_namespaces=())

    schema_version: str = SCHEMA_VERSION
    processed_at: Optional[str] = None
    model_name: Optional[str] = None
    prompt_version: Optional[str] = None
    image_format: Optional[str] = None
    image_width: Optional[int] = None
    image_height: Optional[int] = None
    image_sha256: Optional[str] = None
    preprocessing_steps: list[str] = Field(default_factory=list)
    quality_issues: list[str] = Field(default_factory=list)
    legibility: Legibility = Legibility.UNKNOWN
    #: The model's self-reported confidence. A REVIEW SIGNAL ONLY; a high value
    #: does not prove that the extraction is medically accurate.
    model_confidence: Optional[float] = Field(default=None, ge=0.0, le=1.0)
    processing_seconds: Optional[float] = None


# --------------------------------------------------------------------------- prescription
class PrescriptionData(BaseModel):
    is_prescription: bool = True
    patient_name: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    prescription_date: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    doctor_name: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    medications: list[Medication] = Field(default_factory=list)
    general_notes: list[ExtractedField] = Field(default_factory=list)
    #: Language mix of the medication/notes text (set by validation).
    document_language: Language = Language.UNKNOWN
    warnings: list[VerificationWarning] = Field(default_factory=list)
    requires_verification: bool = False
    metadata: ProcessingMetadata = Field(default_factory=ProcessingMetadata)

    def to_json(self, indent: Optional[int] = 2) -> str:
        return self.model_dump_json(indent=indent)

    def iter_all_fields(self) -> Iterator[ExtractedField]:
        yield self.patient_name
        yield self.prescription_date
        yield self.doctor_name
        for med in self.medications:
            for _, f in med.iter_fields():
                yield f
        yield from self.general_notes


# ------------------------------------------------------------------------------ schedule
class ScheduleEntry(BaseModel):
    medication_number: int
    medication: Medication
    needs_verification: bool = False
    fields_to_verify: list[str] = Field(default_factory=list)


class MedicationSchedule(BaseModel):
    """Patient-friendly view of the prescription. Contains NO invented content."""

    generated_on: str
    patient_name: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    prescription_date: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    doctor_name: ExtractedField = Field(default_factory=ExtractedField.not_specified)
    entries: list[ScheduleEntry] = Field(default_factory=list)
    general_notes: list[ExtractedField] = Field(default_factory=list)
    document_language: Language = Language.UNKNOWN
    warnings: list[VerificationWarning] = Field(default_factory=list)
    requires_verification: bool = False
    quality_issues: list[str] = Field(default_factory=list)
    low_confidence: bool = False


# -------------------------------------------------------------------------------- result
class ErrorInfo(BaseModel):
    code: str
    message: str
    category: str = "internal"
    retryable: bool = False


class PrescriptionResult(BaseModel):
    """What ``process_prescription`` returns.

    ``success=False``  -> technical failure, see ``error``.
    ``success=True``   -> the prescription was processed; check
    ``needs_verification`` for unclear / missing information.
    """

    success: bool
    needs_verification: bool = False
    data: Optional[PrescriptionData] = None
    schedule: Optional[MedicationSchedule] = None
    pdf_path: Optional[str] = None
    error: Optional[ErrorInfo] = None
