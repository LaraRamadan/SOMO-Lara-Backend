"""Font discovery and registration for the PDF generator.

Arabic needs an embedded Unicode font that contains the Arabic *presentation
forms* (used after letter shaping). Preferred: Noto Naskh Arabic or Noto Sans
Arabic (SIL Open Font License - free to bundle and redistribute).
See README "Arabic fonts" for how to obtain them.
"""
from __future__ import annotations

import logging
from dataclasses import dataclass
from pathlib import Path
from typing import Optional

from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont

from medscript_ai.config import Settings
from medscript_ai.errors import FontNotFoundError
from medscript_ai.utils.helpers import is_arabic_char

logger = logging.getLogger(__name__)

# (regular, bold) static TTF file names looked up in the font directory.
ARABIC_CANDIDATES = [
    ("NotoNaskhArabic-Regular.ttf", "NotoNaskhArabic-Bold.ttf"),
    ("NotoSansArabic-Regular.ttf", "NotoSansArabic-Bold.ttf"),
]
LATIN_CANDIDATES = [
    ("NotoSans-Regular.ttf", "NotoSans-Bold.ttf"),
    ("DejaVuSans.ttf", "DejaVuSans-Bold.ttf"),
]
# Common install locations of the same Noto fonts on Linux.
SYSTEM_DIRS = [
    Path("/usr/share/fonts/truetype/noto"),
    Path("/usr/share/fonts/opentype/noto"),
    Path("/usr/share/fonts/noto"),
]
# Last-resort fallback (Bitstream Vera licence, redistributable) - Linux only.
DEJAVU_DIR = Path("/usr/share/fonts/truetype/dejavu")

# Glyphs that must exist for shaped Arabic text to render.
_ARABIC_PROBE = (0xFE8D, 0xFEE3, 0xFEFB, 0xFE91)


@dataclass(frozen=True)
class FontSet:
    latin_regular: str
    latin_bold: str
    arabic_regular: Optional[str]
    arabic_bold: Optional[str]
    arabic_source: Optional[str] = None

    def font_for(self, ch: str, bold: bool) -> str:
        use_arabic = is_arabic_char(ch) and self.arabic_regular is not None
        if use_arabic:
            return (self.arabic_bold or self.arabic_regular) if bold else self.arabic_regular  # type: ignore[return-value]
        return self.latin_bold if bold else self.latin_regular


def _glyphs(font_name: str) -> Optional[dict]:
    try:
        return pdfmetrics.getFont(font_name).face.charToGlyph  # type: ignore[attr-defined]
    except AttributeError:
        return None  # built-in Type1 font


def has_glyph(font_name: str, ch: str) -> bool:
    table = _glyphs(font_name)
    if table is None:  # Helvetica etc.: WinAnsi only
        try:
            ch.encode("cp1252")
            return True
        except UnicodeEncodeError:
            return False
    return ord(ch) in table


def _register(name: str, path: Path) -> bool:
    try:
        if name not in pdfmetrics.getRegisteredFontNames():
            pdfmetrics.registerFont(TTFont(name, str(path)))
        return True
    except Exception as exc:  # corrupted / variable / unsupported font
        logger.warning("Could not load font %s: %s", path.name, exc)
        return False


def _find_pair(candidates, dirs, allow_missing_bold=True):
    for directory in dirs:
        for regular, bold in candidates:
            r = directory / regular
            if r.is_file():
                b = directory / bold
                return r, (b if b.is_file() else None)
    return None


def load_fonts(settings: Settings, need_arabic: bool) -> FontSet:
    """Register and return the fonts to use.

    Raises:
        FontNotFoundError: Arabic is needed but no suitable font was found.
    """
    dirs = [settings.font_dir]
    sys_dirs = SYSTEM_DIRS + [DEJAVU_DIR] if settings.allow_system_font_fallback else []

    # ---- Arabic font
    ar_reg = ar_bold = ar_src = None
    if need_arabic:
        pair = _find_pair(ARABIC_CANDIDATES, dirs + sys_dirs)
        if pair is None and settings.allow_system_font_fallback:
            pair = _find_pair([("DejaVuSans.ttf", "DejaVuSans-Bold.ttf")], [DEJAVU_DIR])
            if pair:
                logger.warning(
                    "Noto Arabic font not found; using DejaVu Sans as a fallback. "
                    "Install Noto Naskh Arabic for best results (see README)."
                )
        if pair is None:
            raise FontNotFoundError(
                "Arabic PDF output needs an Arabic font, but none was found. Download the static fonts "
                "'NotoNaskhArabic-Regular.ttf' and 'NotoNaskhArabic-Bold.ttf' (SIL Open Font License) and "
                f"copy them into '{settings.font_dir}' (or set MEDSCRIPT_FONT_DIR). "
                "See README.md, section 'Arabic fonts', then run: python -m medscript_ai.doctor",
                details="arabic font missing",
            )
        reg_path, bold_path = pair
        if not _register("MSAI-Arabic", reg_path):
            raise FontNotFoundError(
                f"The Arabic font '{reg_path.name}' could not be loaded. Use a static (not variable) TTF.",
            )
        ar_reg, ar_src = "MSAI-Arabic", reg_path.name
        if bold_path and _register("MSAI-Arabic-Bold", bold_path):
            ar_bold = "MSAI-Arabic-Bold"
        else:
            ar_bold = ar_reg
        missing = [hex(c) for c in _ARABIC_PROBE if not has_glyph(ar_reg, chr(c))]
        if missing:
            raise FontNotFoundError(
                f"The font '{reg_path.name}' lacks Arabic presentation-form glyphs ({', '.join(missing)}), "
                "so Arabic cannot be shaped correctly. Use Noto Naskh Arabic or Noto Sans Arabic.",
            )

    # ---- Latin font
    lat_reg, lat_bold = "Helvetica", "Helvetica-Bold"
    lpair = _find_pair(LATIN_CANDIDATES, dirs + sys_dirs)
    if lpair and _register("MSAI-Latin", lpair[0]):
        lat_reg = "MSAI-Latin"
        lat_bold = "MSAI-Latin-Bold" if lpair[1] and _register("MSAI-Latin-Bold", lpair[1]) else lat_reg
    elif ar_reg and all(has_glyph(ar_reg, c) for c in "AaZz09"):
        lat_reg, lat_bold = ar_reg, ar_bold or ar_reg  # Arabic font also covers Latin
    return FontSet(lat_reg, lat_bold, ar_reg, ar_bold, ar_src)
