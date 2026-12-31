import sys
from pathlib import Path

import pytest

ROOT = Path(__file__).resolve().parents[1]
for p in (ROOT, ROOT / "tests"):
    if str(p) not in sys.path:
        sys.path.insert(0, str(p))

# Fail early with a readable message instead of a wall of ImportErrors.
from medscript_ai._deps import find_missing  # noqa: E402  (stdlib-only module)

_missing = find_missing()
if _missing:
    pytest.exit(
        "Cannot run the tests: required packages are missing:\n"
        + "\n".join(f"  - {req}" for _, req, _ in _missing)
        + "\nInstall them with:  python -m pip install -r requirements-dev.txt\n"
        "Then check the setup with:  python -m medscript_ai.doctor",
        returncode=2,
    )
