"""Checks the JSON schema sent to Gemini, with a tiny dependency-free validator.

Pure Python: needs neither the Gemini SDK nor pydantic, and makes no API call.
"""
import copy
import json
from pathlib import Path

from medscript_ai.prompts.prescription_prompt import RESPONSE_JSON_SCHEMA, SYSTEM_PROMPT

SAMPLES = Path(__file__).resolve().parents[1] / "examples" / "sample_responses"
MED_FIELDS = ["medication_name", "strength", "dose", "frequency", "administration_time", "duration",
              "route", "food_instructions", "additional_instructions", "other_information"]
ALLOWED_KEYWORDS = {"type", "properties", "required", "items", "enum"}


def validate(value, schema, path="$"):
    """Return a list of problems (supports exactly the keywords the schema uses)."""
    t = schema.get("type")
    probs = []
    checks = {"object": dict, "array": list, "string": str, "boolean": bool}
    if t in checks:
        if not isinstance(value, checks[t]) or (t != "boolean" and isinstance(value, bool)):
            return [f"{path}: expected {t}"]
    elif t == "number":
        if isinstance(value, bool) or not isinstance(value, (int, float)):
            return [f"{path}: expected number"]
    if "enum" in schema and value not in schema["enum"]:
        probs.append(f"{path}: {value!r} not in {schema['enum']}")
    if t == "object":
        for key in schema.get("required", []):
            if key not in value:
                probs.append(f"{path}.{key}: missing")
        for key, sub in schema.get("properties", {}).items():
            if key in value:
                probs += validate(value[key], sub, f"{path}.{key}")
    if t == "array":
        for i, item in enumerate(value):
            probs += validate(item, schema["items"], f"{path}[{i}]")
    return probs


def test_schema_uses_only_plain_supported_keywords():
    def walk(node):
        if isinstance(node, dict):
            for k, v in node.items():
                if k not in ("properties",):
                    assert k in ALLOWED_KEYWORDS, f"unexpected schema keyword {k!r}"
                if k == "properties":
                    for sub in v.values():
                        walk(sub)
                else:
                    walk(v)
        elif isinstance(node, list):
            for v in node:
                walk(v)
    walk(RESPONSE_JSON_SCHEMA)
    assert "null" not in json.dumps(RESPONSE_JSON_SCHEMA)       # nothing nullable


def test_schema_describes_every_medication_field_and_status():
    med = RESPONSE_JSON_SCHEMA["properties"]["medications"]["items"]
    assert list(med["properties"]) == MED_FIELDS and med["required"] == MED_FIELDS
    status = med["properties"]["dose"]["properties"]["status"]["enum"]
    assert status == ["recognized", "unclear", "not_specified"]
    assert set(RESPONSE_JSON_SCHEMA["required"]) == set(RESPONSE_JSON_SCHEMA["properties"])


def test_every_sample_reply_conforms_to_the_schema():
    files = sorted(SAMPLES.glob("*.json"))
    assert len(files) >= 5
    for f in files:
        problems = validate(json.loads(f.read_text(encoding="utf-8")), RESPONSE_JSON_SCHEMA)
        assert not problems, (f.name, problems[:3])


def test_validator_catches_non_conforming_replies():
    good = json.loads((SAMPLES / "mixed.json").read_text(encoding="utf-8"))
    bad = copy.deepcopy(good)
    bad["medications"][0]["dose"]["text"] = None                  # null is not allowed
    assert validate(bad, RESPONSE_JSON_SCHEMA)
    bad = copy.deepcopy(good)
    bad["medications"][0]["dose"]["status"] = "probably"
    assert validate(bad, RESPONSE_JSON_SCHEMA)
    bad = copy.deepcopy(good)
    del bad["medications"][0]["frequency"]
    assert validate(bad, RESPONSE_JSON_SCHEMA)


def test_prompt_does_not_duplicate_the_schema_and_keeps_the_safety_rules():
    assert '"medications": [' not in SYSTEM_PROMPT and "JSON SHAPE" not in SYSTEM_PROMPT
    for rule in ("Never guess a medication name", "Never assume a frequency",
                 "Do not translate", "not_specified", "unclear"):
        assert rule in SYSTEM_PROMPT
