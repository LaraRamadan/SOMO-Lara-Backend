from medscript_ai.utils.helpers import classify_marker, detect_language, strip_code_fences


def test_detect_language_per_field():
    assert detect_language("Panadol") == "en"
    assert detect_language("حبتين") == "ar"
    assert detect_language("مرتين يومياً") == "ar"
    assert detect_language("500 mg") == "en"
    assert detect_language("5 مل") == "ar"
    assert detect_language("Panadol حبتين") == "mixed"
    assert detect_language("500") == "unknown"
    assert detect_language("") == "unknown"
    assert detect_language(None) == "unknown"


def test_markers():
    assert classify_marker("N/A") == "not_specified"
    assert classify_marker("غير محدد") == "not_specified"
    assert classify_marker("") == "not_specified"
    assert classify_marker("illegible") == "unclear"
    assert classify_marker("غير واضح") == "unclear"
    assert classify_marker("???") == "unclear"
    assert classify_marker("Twice daily") is None
    assert classify_marker("مرتين يومياً") is None


def test_strip_code_fences():
    assert strip_code_fences('```json\n{"a": 1}\n```') == '{"a": 1}'
