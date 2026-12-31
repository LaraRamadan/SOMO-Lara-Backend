import subprocess
import sys
from pathlib import Path

from medscript_ai import _deps
from medscript_ai.doctor import main as doctor_main


def test_find_missing_reports_nothing_when_dependencies_installed():
    assert _deps.find_missing() == []
    _deps.ensure_dependencies()


def test_find_missing_reports_unknown_package_with_install_hint():
    missing = _deps.find_missing([("definitely_not_a_module_xyz", "xyz>=1", "testing")])
    assert missing == [("definitely_not_a_module_xyz", "xyz>=1", "testing")]


def test_importing_the_package_is_light_and_exposes_the_api():
    out = subprocess.run(
        [sys.executable, "-c", "import medscript_ai as m; print(m.__version__); "
         "print(m.process_prescription.__name__)"],
        capture_output=True, text=True, cwd=Path(__file__).resolve().parents[1],
    )
    assert out.returncode == 0, out.stderr
    assert "process_prescription" in out.stdout


def test_doctor_runs_and_returns_an_exit_code():
    code = doctor_main([])          # no network call without --check-api
    assert code in (0, 1)
