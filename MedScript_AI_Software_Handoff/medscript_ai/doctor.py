"""Installation self-check:  python -m medscript_ai.doctor [--check-api]

Reports, with actionable messages, whether Python, the required packages, the Arabic
fonts and the API credentials are in place. Uses only the standard library until it
knows the packages exist, so it works even on a broken installation.

By default it makes NO network call. ``--check-api`` sends one tiny text-only request
to the configured Gemini model to verify the key and model name (costs a negligible amount).
"""
from __future__ import annotations

import argparse
import importlib
import os
import sys
from pathlib import Path

OK, WARN, FAIL = "OK  ", "WARN", "FAIL"


def _version(module: str) -> str:
    try:
        m = importlib.import_module(module)
        return str(getattr(m, "__version__", getattr(m, "VERSION", "installed")))
    except Exception:
        return "?"


def run(check_api: bool = False) -> int:
    results: list[tuple[str, str, str]] = []

    def add(level: str, name: str, msg: str) -> None:
        results.append((level, name, msg))

    # ---- Python
    py = sys.version_info
    if py >= (3, 10):
        add(OK, "Python", f"{py.major}.{py.minor}.{py.micro}")
    else:
        add(FAIL, "Python", f"{py.major}.{py.minor} found; 3.10 or newer is required")

    # ---- packages
    from medscript_ai._deps import OPTIONAL, REQUIRED, find_missing

    missing = {m for m, _, _ in find_missing()}
    for module, req, why in REQUIRED:
        if module in missing:
            add(FAIL, module, f"not installed ({why}). Install: python -m pip install \"{req}\"")
        else:
            add(OK, module, _version(module))
    genai_ok = True
    for module, req, why in OPTIONAL:
        if find_missing([(module, req, why)]):
            genai_ok = False
            add(FAIL, module, f"not installed ({why}). Install: python -m pip install \"{req}\"")
        else:
            add(OK, module, _version(module))
    if "pydantic" not in missing:
        try:
            import pydantic
            if int(pydantic.VERSION.split(".")[0]) < 2:
                add(FAIL, "pydantic version", f"{pydantic.VERSION} found; version 2 required")
        except Exception:
            pass

    # ---- fonts
    if not missing:
        try:
            from medscript_ai.config import load_settings
            from medscript_ai.errors import FontNotFoundError
            from medscript_ai.pdf.fonts_manager import load_fonts

            settings = load_settings()
            try:
                fs = load_fonts(settings, need_arabic=True)
                source = fs.arabic_source or "?"
                if source.lower().startswith("noto"):
                    add(OK, "Arabic font", f"{source} (from {settings.font_dir} or system)")
                else:
                    add(WARN, "Arabic font", f"using fallback '{source}'. Install Noto Naskh Arabic "
                        f"into {settings.font_dir} for best results (see README, 'Arabic fonts')")
            except FontNotFoundError as exc:
                add(FAIL, "Arabic font", exc.user_message)

            # ---- credentials & model
            key = settings.api_key or ""
            if not key.strip():
                add(FAIL, "GEMINI_API_KEY", "not set. Put it in .env or set the environment variable "
                    "(README shows the Windows commands; get a key at https://aistudio.google.com/apikey)")
            else:
                add(OK, "GEMINI_API_KEY", "is set (value hidden; not validated unless --check-api)")
            if os.getenv("ANTHROPIC_API_KEY"):
                add(WARN, "ANTHROPIC_API_KEY", "is set but no longer used (this project now uses Gemini)")
            add(OK, "Gemini model", settings.vision_model)
            if check_api:
                add(*_ping(settings, genai_ok))
        except Exception as exc:  # configuration problems (e.g. invalid number in .env)
            add(FAIL, "Configuration", getattr(exc, "user_message", None) or f"{type(exc).__name__}")
    else:
        add(WARN, "Fonts / API key", "skipped until the missing packages are installed")

    width = max(len(n) for _, n, _ in results)
    for level, name, msg in results:
        print(f"[{level}] {name.ljust(width)}  {msg}")
    failed = [n for lvl, n, _ in results if lvl == FAIL]
    print()
    if failed:
        print(f"{len(failed)} problem(s) found: {', '.join(failed)}")
        return 1
    print("Environment looks good." + ("" if check_api else "  (API key/model not contacted; use --check-api)"))
    return 0


def _ping(settings, genai_ok: bool) -> tuple[str, str, str]:
    if not genai_ok:
        return FAIL, "API check", "skipped: 'google-genai' package not installed"
    from medscript_ai.agent.vision_analyzer import GeminiVisionBackend
    from medscript_ai.errors import MedScriptError

    try:
        GeminiVisionBackend(settings).ping()
        return OK, "API check", f"request to '{settings.vision_model}' succeeded"
    except MedScriptError as exc:
        return FAIL, "API check", f"[{exc.code}] {exc.user_message}"
    except Exception as exc:  # should not happen: the backend maps SDK errors
        return FAIL, "API check", type(exc).__name__


def main(argv=None) -> int:
    ap = argparse.ArgumentParser(prog="python -m medscript_ai.doctor", description=__doc__.split("\n")[0])
    ap.add_argument("--check-api", action="store_true",
                    help="send one tiny real request to verify the API key and model name")
    return run(ap.parse_args(argv).check_api)


if __name__ == "__main__":
    sys.exit(main())
