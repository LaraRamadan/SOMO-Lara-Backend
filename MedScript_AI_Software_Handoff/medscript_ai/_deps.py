"""Dependency check with clear, actionable messages (stdlib only)."""
from __future__ import annotations

import importlib
import sys

from medscript_ai.errors import MissingDependencyError

MIN_PYTHON = (3, 10)

# (import name, pip requirement, why it is needed)
REQUIRED = [
    ("pydantic", "pydantic>=2.5,<3", "structured data models"),
    ("PIL", "Pillow>=10.1", "image handling"),
    ("cv2", "opencv-python-headless>=4.10.0.84", "image preprocessing"),
    ("numpy", "numpy>=1.24", "image preprocessing"),
    ("reportlab", "reportlab>=4.0", "PDF generation"),
    ("dotenv", "python-dotenv>=1.0", "reading the .env file"),
    ("arabic_reshaper", "arabic-reshaper>=3.0.0", "Arabic letter shaping in PDFs"),
    ("bidi", "python-bidi>=0.5.2,<1", "right-to-left text ordering in PDFs"),
]
OPTIONAL = [("google.genai", "google-genai>=2.0.0,<3", "calling the Gemini vision model (real analysis)")]

_checked = False


def find_missing(packages=REQUIRED) -> list[tuple[str, str, str]]:
    missing = []
    for module, requirement, why in packages:
        try:
            importlib.import_module(module)
        except ImportError:
            missing.append((module, requirement, why))
    return missing


def ensure_dependencies() -> None:
    """Raise :class:`MissingDependencyError` with install instructions if anything is missing."""
    global _checked
    if _checked:
        return
    if sys.version_info < MIN_PYTHON:
        raise MissingDependencyError(
            f"MedScript AI needs Python {MIN_PYTHON[0]}.{MIN_PYTHON[1]} or newer "
            f"(this is {sys.version_info.major}.{sys.version_info.minor})."
        )
    missing = find_missing()
    if not missing:
        try:
            import pydantic
            if int(pydantic.VERSION.split(".")[0]) < 2:
                raise MissingDependencyError(
                    f"pydantic {pydantic.VERSION} is installed but version 2 is required. "
                    "Run: pip install -U \"pydantic>=2.5,<3\""
                )
        except AttributeError:
            pass
        _checked = True
        return
    lines = "\n".join(f"  - {req}  ({why})" for _, req, why in missing)
    raise MissingDependencyError(
        "Required Python packages are missing:\n"
        f"{lines}\n"
        "Install everything with:  python -m pip install -r requirements.txt\n"
        "Then verify with:         python -m medscript_ai.doctor",
        details=", ".join(m for m, _, _ in missing),
    )
