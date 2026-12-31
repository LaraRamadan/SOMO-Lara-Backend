"""Small, dependency-free helpers (language detection, text-marker detection)."""
from __future__ import annotations

import hashlib
import re
from typing import Optional

_ARABIC_RANGES = (
    (0x0600, 0x06FF),  # Arabic
    (0x0750, 0x077F),  # Arabic Supplement
    (0x08A0, 0x08FF),  # Arabic Extended-A
    (0xFB50, 0xFDFF),  # Presentation Forms-A
    (0xFE70, 0xFEFF),  # Presentation Forms-B
)


def is_arabic_char(ch: str) -> bool:
    """True for any character in the Arabic blocks (letters, digits, marks, punctuation)."""
    o = ord(ch)
    return any(lo <= o <= hi for lo, hi in _ARABIC_RANGES)


def _is_arabic_letter(ch: str) -> bool:
    return is_arabic_char(ch) and ch.isalpha()


def _is_latin_letter(ch: str) -> bool:
    return ch.isalpha() and (ch.isascii() or "\u00c0" <= ch <= "\u024f")


def has_arabic(text: Optional[str]) -> bool:
    return bool(text) and any(is_arabic_char(c) for c in text)


def detect_language(text: Optional[str]) -> str:
    """Detect the language of ONE field from its script.

    Returns ``"ar"`` (Arabic letters only), ``"en"`` (Latin letters only),
    ``"mixed"`` (both) or ``"unknown"`` (no letters, e.g. just digits).
    Digits, units symbols and punctuation are neutral. The check is
    deterministic, so a model cannot mislabel a field's language.
    """
    if not text:
        return "unknown"
    arabic = sum(1 for c in text if _is_arabic_letter(c))
    latin = sum(1 for c in text if _is_latin_letter(c))
    if arabic and latin:
        return "mixed"
    if arabic:
        return "ar"
    if latin:
        return "en"
    return "unknown"


def is_rtl_text(text: str) -> bool:
    """First-strong-character rule: True if the first letter is Arabic."""
    for c in text:
        if _is_arabic_letter(c):
            return True
        if _is_latin_letter(c):
            return False
    return False


# --------------------------------------------------------------- model-output hygiene
_NOT_SPECIFIED_MARKERS = {
    "not specified", "not-specified", "n/a", "na", "none", "null", "unknown", "nil",
    "not written", "not available", "not mentioned", "not provided", "missing",
    "-", "--", "---", "—", "–",
    "غير محدد", "غير مذكور", "لا يوجد", "لا شيء", "غير متوفر",
}
_UNCLEAR_SUBSTRINGS = (
    "illegible", "unreadable", "unclear", "cannot read", "can't read", "not legible",
    "غير واضح", "غير مقروء", "غير مقروءة", "pharmacist verification",
)


def classify_marker(text: Optional[str]) -> Optional[str]:
    """Detect when a model put a placeholder where real text belongs.

    Returns ``"not_specified"``, ``"unclear"`` or ``None`` (real text).
    """
    if text is None:
        return "not_specified"
    t = text.strip().lower()
    if not t:
        return "not_specified"
    if t in _NOT_SPECIFIED_MARKERS:
        return "not_specified"
    if any(s in t for s in _UNCLEAR_SUBSTRINGS):
        return "unclear"
    stripped = re.sub(r"[\s\.\-_,;:!|/\\()\[\]{}]", "", t)
    if stripped and all(c in "?\ufffd\u25a1" for c in stripped):
        return "unclear"
    return None


def strip_code_fences(raw: str) -> str:
    """Remove ```json ... ``` fences that models sometimes add."""
    s = raw.strip()
    if s.startswith("```"):
        s = re.sub(r"^```[a-zA-Z0-9_-]*\s*", "", s)
        s = re.sub(r"\s*```\s*$", "", s)
    return s.strip()


def sha256_hex(data: bytes) -> str:
    return hashlib.sha256(data).hexdigest()
