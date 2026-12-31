"""MedScript AI - handwritten prescription reader and patient medication schedule generator.

Public API (everything an external application needs):

    from medscript_ai import (
        analyze_prescription, extract_medications, validate_prescription,
        generate_medication_schedule, generate_medication_pdf, process_prescription,
    )

Importing this package is cheap and never fails because of a missing dependency; the
dependency check runs (with a clear message) the first time you use the API. Run
``python -m medscript_ai.doctor`` to check your installation.
"""
__version__ = "1.0.0"

_API = {
    "analyze_prescription": "medscript_ai.agent.prescription_agent",
    "extract_medications": "medscript_ai.agent.prescription_agent",
    "process_prescription": "medscript_ai.agent.prescription_agent",
    "PrescriptionAgent": "medscript_ai.agent.prescription_agent",
    "generate_medication_schedule": "medscript_ai.agent.schedule",
    "validate_prescription": "medscript_ai.agent.validation",
    "Settings": "medscript_ai.config",
    "load_settings": "medscript_ai.config",
    "ExtractedField": "medscript_ai.models.prescription_schema",
    "FieldStatus": "medscript_ai.models.prescription_schema",
    "Language": "medscript_ai.models.prescription_schema",
    "Medication": "medscript_ai.models.prescription_schema",
    "MedicationSchedule": "medscript_ai.models.prescription_schema",
    "PrescriptionData": "medscript_ai.models.prescription_schema",
    "PrescriptionResult": "medscript_ai.models.prescription_schema",
    "generate_medication_pdf": "medscript_ai.pdf.pdf_generator",
    "render_medication_pdf": "medscript_ai.pdf.pdf_generator",
}
__all__ = sorted(_API) + ["__version__"]


def __getattr__(name):
    import importlib

    from medscript_ai._deps import ensure_dependencies

    if name in _API:
        ensure_dependencies()
        return getattr(importlib.import_module(_API[name]), name)
    errors = importlib.import_module("medscript_ai.errors")
    if hasattr(errors, name):          # exception classes: from medscript_ai import MedScriptError
        return getattr(errors, name)
    raise AttributeError(f"module 'medscript_ai' has no attribute {name!r}")
