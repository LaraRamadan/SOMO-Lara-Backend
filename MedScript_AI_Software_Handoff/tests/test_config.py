import tempfile
from pathlib import Path

import pytest

from medscript_ai.config import DEFAULT_VISION_MODEL, Settings, load_settings
from medscript_ai.errors import ConfigurationError

_VARS = ("GEMINI_API_KEY", "GEMINI_MODEL", "GEMINI_THINKING_LEVEL", "ANTHROPIC_API_KEY",
         "MEDSCRIPT_VISION_MODEL", "MEDSCRIPT_MAX_TOKENS")


def _settings(monkeypatch, **env):
    for name in _VARS:
        monkeypatch.delenv(name, raising=False)
    for k, v in env.items():
        monkeypatch.setenv(k, v)
    with tempfile.TemporaryDirectory() as d:
        empty = Path(d) / "empty.env"
        empty.write_text("")                       # never read a developer's real .env in tests
        return load_settings(str(empty))


def test_defaults_use_gemini_and_no_key(monkeypatch):
    s = _settings(monkeypatch)
    assert s.vision_model == DEFAULT_VISION_MODEL == "gemini-3.5-flash-lite"
    assert s.api_key is None and s.thinking_level is None and s.max_tokens == 16000


def test_key_and_model_come_from_gemini_variables(monkeypatch):
    s = _settings(monkeypatch, GEMINI_API_KEY="abc123", GEMINI_MODEL="gemini-3.6-flash")
    assert s.api_key == "abc123" and s.vision_model == "gemini-3.6-flash"
    assert "abc123" not in repr(s)                 # key never appears in logs/reprs


def test_anthropic_variables_are_ignored(monkeypatch):
    s = _settings(monkeypatch, ANTHROPIC_API_KEY="sk-ant-xyz", MEDSCRIPT_VISION_MODEL="claude-sonnet-5-5")
    assert s.api_key is None and s.vision_model == DEFAULT_VISION_MODEL


def test_a_claude_model_name_is_rejected_with_a_helpful_message(monkeypatch):
    with pytest.raises(ConfigurationError) as e:
        _settings(monkeypatch, GEMINI_MODEL="claude-sonnet-5-5")
    assert "not a Gemini model" in e.value.user_message


def test_thinking_level_validation(monkeypatch):
    assert _settings(monkeypatch, GEMINI_THINKING_LEVEL="HIGH").thinking_level == "high"
    for bad in ("minimal", "extreme"):
        with pytest.raises(ConfigurationError):
            _settings(monkeypatch, GEMINI_THINKING_LEVEL=bad)


def test_max_tokens_range_checked(monkeypatch):
    assert _settings(monkeypatch, MEDSCRIPT_MAX_TOKENS="30000").max_tokens == 30000
    for bad in ("10", "70000", "abc"):
        with pytest.raises(ConfigurationError):
            _settings(monkeypatch, MEDSCRIPT_MAX_TOKENS=bad)


def test_require_api_key_message_mentions_gemini():
    from medscript_ai.errors import MissingAPIKeyError
    with pytest.raises(MissingAPIKeyError) as e:
        Settings(api_key="  ").require_api_key()
    assert "GEMINI_API_KEY" in e.value.user_message and "aistudio.google.com" in e.value.user_message


def test_previous_default_model_still_works_through_gemini_model(monkeypatch):
    """Backward compatibility: anyone who sets GEMINI_MODEL keeps full control."""
    s = _settings(monkeypatch, GEMINI_MODEL="gemini-3.8-flash")
    assert s.vision_model == "gemini-3.8-flash"
    assert _settings(monkeypatch, GEMINI_MODEL="  gemini-3.5-flash-lite ").vision_model == "gemini-3.5-flash-lite"


def test_low_thinking_level_is_accepted_with_the_default_model(monkeypatch):
    s = _settings(monkeypatch, GEMINI_THINKING_LEVEL="low")
    assert s.vision_model == "gemini-3.5-flash-lite" and s.thinking_level == "low"


def test_model_name_is_defined_in_exactly_one_production_file():
    """The default model must not be hard-coded anywhere except config.py."""
    import re
    root = Path(__file__).resolve().parents[1]
    offenders = []
    for f in (root / "medscript_ai").rglob("*.py"):
        if f.name == "config.py":
            continue
        if re.search(r"gemini-\d", f.read_text(encoding="utf-8")):
            offenders.append(str(f.relative_to(root)))
    assert offenders == [], offenders
    assert len(re.findall(r'^DEFAULT_VISION_MODEL = "gemini-', (root / "medscript_ai" / "config.py").read_text(), re.M)) == 1


def test_env_example_has_no_real_secret_and_matches_the_default_model():
    root = Path(__file__).resolve().parents[1]
    text = (root / ".env.example").read_text(encoding="utf-8")
    assert "GEMINI_API_KEY=your-gemini-api-key-here" in text
    assert f"GEMINI_MODEL={DEFAULT_VISION_MODEL}" in text
    assert "AIza" not in text                      # Google API keys start with "AIza"
