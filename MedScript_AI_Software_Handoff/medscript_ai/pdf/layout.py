"""Right-to-left / bidirectional text layout primitives for ReportLab.

ReportLab's ``Paragraph`` does not shape Arabic or reorder bidirectional text,
and doing shaping *before* wrapping breaks multi-line text. So this module:

1. wraps text in LOGICAL order (measuring the shaped width of each candidate line),
2. shapes each finished line (``arabic-reshaper``) and reorders it for display
   (``python-bidi``),
3. draws the line as runs, switching between the Arabic and the Latin font so
   English and Arabic can share one line or one cell.

Diacritics (harakat such as the tanween in "يومياً") are dropped when drawing,
because ReportLab cannot position combining marks; the stored data keeps them.
"""
from __future__ import annotations

import copy
import unicodedata
from dataclasses import dataclass
from functools import lru_cache
from typing import Optional

import arabic_reshaper
from reportlab.lib.colors import Color, HexColor
from reportlab.pdfbase.pdfmetrics import stringWidth
from reportlab.platypus import Flowable

try:  # python-bidi >= 0.5 exposes get_display at the top level
    from bidi import get_display
except ImportError:  # pragma: no cover - python-bidi 0.4.x
    from bidi.algorithm import get_display

from medscript_ai.pdf.fonts_manager import FontSet, has_glyph
from medscript_ai.utils.helpers import has_arabic, is_rtl_text

# ---- palette: white page, subtle light-blue accents
TEXT = HexColor("#1A1A1A")
MUTED = HexColor("#5F6B7A")
HEADING = HexColor("#1F4E79")
ACCENT_FILL = HexColor("#EAF3FB")
ACCENT_FILL_DARK = HexColor("#D5E7F7")
BORDER = HexColor("#7FA6CC")
WARN_TEXT = HexColor("#8A4B00")
WARN_FILL = HexColor("#FFF6E5")
WARN_BORDER = HexColor("#E0A84A")
WHITE = HexColor("#FFFFFF")

LEAD = 1.45  # line height / font size (Arabic needs generous leading)


# ------------------------------------------------------------------ text primitives
def shape_visual(text: str, rtl: bool) -> str:
    """Logical text -> visual-order string ready to draw left-to-right."""
    if not has_arabic(text):
        return text
    return get_display(arabic_reshaper.reshape(text), base_dir="R" if rtl else "L")


@lru_cache(maxsize=4096)
def _glyph_ok(font: str, ch: str) -> bool:
    return has_glyph(font, ch)


def split_runs(visual: str, fonts: FontSet, bold: bool) -> list[tuple[str, str]]:
    """Split a visual string into (font, text) runs; replaces unsupported glyphs by '?'."""
    runs: list[list[str]] = []
    for ch in visual:
        if unicodedata.category(ch) == "Cf":  # invisible direction marks etc.
            continue
        if ch in ("\t", "\u00a0"):
            ch = " "
        if ch == " ":
            font = runs[-1][0] if runs else (fonts.latin_bold if bold else fonts.latin_regular)
        else:
            font = fonts.font_for(ch, bold)
            if not _glyph_ok(font, ch):
                alt = fonts.latin_bold if bold else fonts.latin_regular
                if font == alt and fonts.arabic_regular:
                    alt = (fonts.arabic_bold or fonts.arabic_regular) if bold else fonts.arabic_regular
                if _glyph_ok(alt, ch):
                    font = alt
                else:
                    ch, font = "?", (fonts.latin_bold if bold else fonts.latin_regular)
        if runs and runs[-1][0] == font:
            runs[-1][1] += ch
        else:
            runs.append([font, ch])
    return [(f, t) for f, t in runs]


def measure(visual: str, fonts: FontSet, size: float, bold: bool) -> float:
    return sum(stringWidth(t, f, size) for f, t in split_runs(visual, fonts, bold))


def wrap_text(text: str, fonts: FontSet, size: float, bold: bool, max_width: float, rtl: bool) -> list[str]:
    """Greedy word wrap in logical order. Never truncates text."""
    def width(s: str) -> float:
        return measure(shape_visual(s, rtl), fonts, size, bold)

    lines: list[str] = []
    for para in text.replace("\r", "").split("\n"):
        words = para.split()
        if not words:
            lines.append("")
            continue
        cur = ""
        for w in words:
            cand = w if not cur else f"{cur} {w}"
            if width(cand) <= max_width:
                cur = cand
                continue
            if cur:
                lines.append(cur)
                cur = ""
            if width(w) <= max_width:
                cur = w
            else:  # a single very long word: break by characters
                piece = ""
                for ch in w:
                    if width(piece + ch) <= max_width or not piece:
                        piece += ch
                    else:
                        lines.append(piece)
                        piece = ch
                cur = piece
        lines.append(cur)
    return lines


def draw_text_line(
    canv, text: str, left: float, right: float, baseline: float, fonts: FontSet,
    size: float, bold: bool = False, color: Color = TEXT, align: str = "left",
    rtl: Optional[bool] = None,
) -> None:
    """Draw ONE logical line inside [left, right] with correct shaping and bidi order."""
    if rtl is None:
        rtl = is_rtl_text(text)
    runs = split_runs(shape_visual(text, rtl), fonts, bold)
    total = sum(stringWidth(t, f, size) for f, t in runs)
    if align == "right":
        x = right - total
    elif align == "center":
        x = left + (right - left - total) / 2.0
    else:
        x = left
    canv.setFillColor(color)
    for font, chunk in runs:
        canv.setFont(font, size)
        canv.drawString(x, baseline, chunk)
        x += stringWidth(chunk, font, size)


# ---------------------------------------------------------------------- paragraphs
@dataclass
class Para:
    text: str
    size: float = 13
    bold: bool = False
    color: Color = TEXT
    align: str = "auto"          # auto | left | right | center
    rtl: Optional[bool] = None   # None -> first-strong rule


@dataclass
class _Line:
    text: str
    para: Para
    rtl: bool
    leading: float
    before: float


def layout_paras(paras: list[Para], width: float, fonts: FontSet) -> tuple[list[_Line], float]:
    lines: list[_Line] = []
    height = 0.0
    for idx, p in enumerate(paras):
        rtl = p.rtl if p.rtl is not None else is_rtl_text(p.text)
        leading = p.size * LEAD
        for j, ln in enumerate(wrap_text(p.text, fonts, p.size, p.bold, width, rtl)):
            before = p.size * 0.3 if (idx > 0 and j == 0) else 0.0
            lines.append(_Line(ln, p, rtl, leading, before))
            height += leading + before
    return lines, height


def draw_lines(canv, lines: list[_Line], left: float, right: float, top: float, fonts: FontSet) -> None:
    y = top
    for ln in lines:
        y -= ln.before
        baseline = y - ln.leading * 0.5 - ln.para.size * 0.32
        align = ln.para.align
        if align == "auto":
            align = "right" if ln.rtl else "left"
        draw_text_line(canv, ln.text, left, right, baseline, fonts, ln.para.size,
                       ln.para.bold, ln.para.color, align, ln.rtl)
        y -= ln.leading


# ------------------------------------------------------------------------ flowables
class RichBlock(Flowable):
    """One or more paragraphs, optionally in a filled / bordered box. Splits across pages."""

    def __init__(self, paras: list[Para], fonts: FontSet, *, pad: float = 0.0,
                 fill: Optional[Color] = None, border: Optional[Color] = None,
                 space_after: float = 0.0, space_before: float = 0.0):
        super().__init__()
        self.paras, self.fonts, self.pad = paras, fonts, pad
        self.fill, self.border = fill, border
        self.spaceAfter, self.spaceBefore = space_after, space_before
        self._lines: Optional[list[_Line]] = None
        self._width = -1.0

    def wrap(self, aw, ah):
        if self._lines is None or self._width != aw:
            self._lines, h = layout_paras(self.paras, aw - 2 * self.pad, self.fonts)
            self._width = aw
        else:
            h = sum(l.leading + l.before for l in self._lines)
        self.width, self.height = aw, h + 2 * self.pad
        return self.width, self.height

    def split(self, aw, ah):
        self.wrap(aw, ah)
        avail, used, k = ah - 2 * self.pad, 0.0, 0
        assert self._lines is not None
        for ln in self._lines:
            if used + ln.leading + ln.before > avail:
                break
            used += ln.leading + ln.before
            k += 1
        if k == 0 or k == len(self._lines):
            return []
        a, b = copy.copy(self), copy.copy(self)
        a._lines, b._lines = self._lines[:k], self._lines[k:]
        b._lines[0] = _Line(b._lines[0].text, b._lines[0].para, b._lines[0].rtl, b._lines[0].leading, 0.0)
        return [a, b]

    def draw(self):
        c = self.canv
        if self.fill is not None or self.border is not None:
            c.setLineWidth(0.9)
            if self.fill is not None:
                c.setFillColor(self.fill)
            if self.border is not None:
                c.setStrokeColor(self.border)
            c.rect(0, 0, self.width, self.height, fill=int(self.fill is not None),
                   stroke=int(self.border is not None))
        draw_lines(c, self._lines or [], self.pad, self.width - self.pad,
                   self.height - self.pad, self.fonts)


class FieldRow(Flowable):
    """Label cell + value cell with visible borders (one row of a medication card)."""

    def __init__(self, label: list[Para], value: list[Para], fonts: FontSet, *,
                 rtl_layout: bool = False, label_frac: float = 0.36, pad: float = 6.5,
                 label_fill: Color = ACCENT_FILL, value_fill: Color = WHITE):
        super().__init__()
        self.label, self.value, self.fonts = label, value, fonts
        self.rtl_layout, self.label_frac, self.pad = rtl_layout, label_frac, pad
        self.label_fill, self.value_fill = label_fill, value_fill
        self._llines: Optional[list[_Line]] = None
        self._vlines: Optional[list[_Line]] = None
        self._width = -1.0

    @staticmethod
    def _h(lines):
        return sum(l.leading + l.before for l in lines)

    def wrap(self, aw, ah):
        self.label_w = aw * self.label_frac
        if self._llines is None or self._width != aw:
            self._llines, _ = layout_paras(self.label, self.label_w - 2 * self.pad, self.fonts)
            self._vlines, _ = layout_paras(self.value, aw - self.label_w - 2 * self.pad, self.fonts)
            self._width = aw
        self.width = aw
        self.height = max(self._h(self._llines), self._h(self._vlines)) + 2 * self.pad
        return self.width, self.height

    def split(self, aw, ah):
        self.wrap(aw, ah)
        assert self._vlines is not None and self._llines is not None
        avail, used, k = ah - 2 * self.pad, 0.0, 0
        for ln in self._vlines:
            if used + ln.leading + ln.before > avail:
                break
            used += ln.leading + ln.before
            k += 1
        if k == 0 or k == len(self._vlines):
            return []
        a, b = copy.copy(self), copy.copy(self)
        a._vlines, b._vlines = self._vlines[:k], self._vlines[k:]
        b._llines = []
        return [a, b]

    def draw(self):
        c, w, h = self.canv, self.width, self.height
        lw = self.label_w
        lx = w - lw if self.rtl_layout else 0.0
        vx = 0.0 if self.rtl_layout else lw
        c.setFillColor(self.value_fill)
        c.rect(vx, 0, w - lw, h, fill=1, stroke=0)
        c.setFillColor(self.label_fill)
        c.rect(lx, 0, lw, h, fill=1, stroke=0)
        c.setStrokeColor(BORDER)
        c.setLineWidth(0.9)
        c.rect(0, 0, w, h, fill=0, stroke=1)
        divider = w - lw if self.rtl_layout else lw
        c.line(divider, 0, divider, h)
        draw_lines(c, self._llines or [], lx + self.pad, lx + lw - self.pad, h - self.pad, self.fonts)
        draw_lines(c, self._vlines or [], vx + self.pad, vx + (w - lw) - self.pad, h - self.pad, self.fonts)


class BandRow(Flowable):
    """Single-line header band: text at the left and/or right edge."""

    def __init__(self, left: Optional[Para], right: Optional[Para], fonts: FontSet,
                 fill: Color = ACCENT_FILL_DARK, pad: float = 8.0):
        super().__init__()
        self.left, self.right, self.fonts, self.fill, self.pad = left, right, fonts, fill, pad
        self.keepWithNext = True

    def wrap(self, aw, ah):
        size = max(p.size for p in (self.left, self.right) if p is not None)
        self.width, self.height = aw, size * LEAD + 2 * self.pad
        return self.width, self.height

    def draw(self):
        c, w, h = self.canv, self.width, self.height
        c.setFillColor(self.fill)
        c.setStrokeColor(BORDER)
        c.setLineWidth(0.9)
        c.rect(0, 0, w, h, fill=1, stroke=1)
        for p, side in ((self.left, "left"), (self.right, "right")):
            if p is None:
                continue
            baseline = h / 2.0 - p.size * 0.32
            draw_text_line(c, p.text, self.pad, w - self.pad, baseline, self.fonts, p.size,
                           p.bold, p.color, side, p.rtl)
