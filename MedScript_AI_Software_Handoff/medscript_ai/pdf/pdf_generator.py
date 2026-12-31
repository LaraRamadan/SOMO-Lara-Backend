"""Patient-friendly PDF generation with ReportLab (English, Arabic, mixed).

Language modes
    ``"en"``         English headings and layout
    ``"ar"``         Arabic headings, right-to-left layout
    ``"bilingual"``  English + Arabic headings (used for mixed prescriptions)
    ``"auto"``       chosen from the prescription's own text (default)

Prescription values are always printed exactly as extracted, in their own
language, whatever the heading language is.
"""
from __future__ import annotations

import io
import logging
from datetime import date
from pathlib import Path
from typing import Optional, Union

from reportlab.lib.pagesizes import A4
from reportlab.lib.units import mm
from reportlab.pdfgen import canvas as rl_canvas
from reportlab.platypus import KeepTogether, SimpleDocTemplate, Spacer
from reportlab.platypus.flowables import HRFlowable

from medscript_ai import labels as L
from medscript_ai.agent.schedule import generate_medication_schedule
from medscript_ai.config import Settings, load_settings
from medscript_ai.errors import InvalidDataError, MedScriptError, PdfGenerationError
from medscript_ai.models.prescription_schema import (
    ExtractedField,
    Language,
    MedicationSchedule,
    PrescriptionData,
    Severity,
    VerificationWarning,
    WarningCode,
)
from medscript_ai.pdf.fonts_manager import FontSet, load_fonts
from medscript_ai.pdf.layout import (
    ACCENT_FILL, ACCENT_FILL_DARK, BORDER, HEADING, MUTED, TEXT, WARN_BORDER, WARN_FILL, WARN_TEXT,
    WHITE, BandRow, FieldRow, Para, RichBlock, draw_text_line,
)
from medscript_ai.utils.helpers import has_arabic

logger = logging.getLogger(__name__)

PAGE_MARGIN = 18 * mm
SIZE_TITLE, SIZE_H, SIZE_CARD, SIZE_LABEL, SIZE_VALUE, SIZE_NAME, SIZE_NOTE = 24, 16, 14, 12, 13, 15.5, 12

_ISSUE_CODES = {
    WarningCode.UNCLEAR_FIELD, WarningCode.MISSING_FIELD, WarningCode.FIELD_MISMATCH,
    WarningCode.DOSE_WITHOUT_UNIT, WarningCode.NO_MEDICATIONS, WarningCode.NO_PRESCRIPTION_FOUND,
}
_NOTE_CODES = {WarningCode.LOW_CONFIDENCE, WarningCode.POOR_LEGIBILITY, WarningCode.IMAGE_QUALITY}


# ------------------------------------------------------------------- language helpers
def resolve_language(requested: str, schedule: MedicationSchedule) -> str:
    r = (requested or "auto").strip().lower()
    r = {"mixed": "bilingual", "both": "bilingual", "english": "en", "arabic": "ar"}.get(r, r)
    if r == "auto":
        dl = schedule.document_language
        return "en" if dl == Language.ENGLISH else "ar" if dl == Language.ARABIC else "bilingual"
    if r not in {"en", "ar", "bilingual"}:
        raise InvalidDataError("Unsupported PDF language option. Use 'auto', 'en', 'ar' or 'bilingual'.")
    return r


def _schedule_has_arabic(schedule: MedicationSchedule) -> bool:
    def walk(obj) -> bool:
        if isinstance(obj, str):
            return has_arabic(obj)
        if isinstance(obj, dict):
            return any(walk(v) for v in obj.values())
        if isinstance(obj, list):
            return any(walk(v) for v in obj)
        return False
    return walk(schedule.model_dump(mode="json"))


# ------------------------------------------------------------------ content builders
class _Ctx:
    def __init__(self, mode: str, fonts: FontSet):
        self.mode, self.fonts = mode, fonts
        self.rtl_layout = mode == "ar"
        self.align = "right" if self.rtl_layout else "auto"

    def langs(self) -> list[str]:
        return {"en": ["en"], "ar": ["ar"], "bilingual": ["en", "ar"]}[self.mode]

    def paras(self, pair: tuple[str, str], size: float, bold=False, color=TEXT, **fmt) -> list[Para]:
        out = []
        for lang in self.langs():
            t = pair[1] if lang == "ar" else pair[0]
            out.append(Para(t.format(**fmt) if fmt else t, size, bold, color, self.align))
        return out

    def field_label(self, key: str) -> list[Para]:
        return self.paras(L.FIELD_LABELS[key], SIZE_LABEL, True, HEADING)

    def text_label(self, key: str, **fmt) -> list[Para]:
        return self.paras(L.TEXTS[key], SIZE_LABEL, True, HEADING, **fmt)

    def value(self, f: ExtractedField, size=SIZE_VALUE, bold=False) -> list[Para]:
        if f.is_recognized:
            return [Para(f.original_text or "", size, bold, TEXT, self.align)]
        if f.is_unclear:
            return self.paras(L.UNCLEAR, size, True, WARN_TEXT)
        return self.paras(L.NOT_SPECIFIED, size, False, MUTED)

    def rowfn(self, label: list[Para], value: list[Para]) -> FieldRow:
        return FieldRow(label, value, self.fonts, rtl_layout=self.rtl_layout)


def _heading(ctx: _Ctx, key: str) -> list:
    block = RichBlock(ctx.paras(L.TEXTS[key], SIZE_H, True, HEADING), ctx.fonts,
                      space_before=14, space_after=3)
    block.keepWithNext = True
    rule = HRFlowable(width="100%", thickness=1.2, color=BORDER, spaceAfter=8)
    rule.keepWithNext = True
    return [block, rule]


def _warning_box(ctx: _Ctx, w: VerificationWarning) -> RichBlock:
    paras = []
    for lang in ctx.langs():
        paras.append(Para(w.message_ar if lang == "ar" else w.message_en, SIZE_NOTE, False,
                          WARN_TEXT if w.severity != Severity.INFO else TEXT, ctx.align))
    warn = w.severity != Severity.INFO
    return RichBlock(paras, ctx.fonts, pad=8, fill=WARN_FILL if warn else ACCENT_FILL,
                     border=WARN_BORDER if warn else BORDER, space_after=5)


def _verification_status_value(ctx: _Ctx, fields: list[str]) -> list[Para]:
    out = []
    for lang in ctx.langs():
        head = L.text("verify_required", lang)
        names = ("، " if lang == "ar" else ", ").join(L.label(k, lang) for k in fields)
        out.append(Para(f"{head}: {L.text('please_check', lang)} {names}", SIZE_VALUE, True,
                        WARN_TEXT, ctx.align))
    return out


def _medication_card(ctx: _Ctx, entry) -> list:
    med = entry.medication
    items: list = [
        BandRow(
            Para(L.text("medication_n", "en", n=entry.medication_number), SIZE_CARD, True, HEADING)
            if "en" in ctx.langs() else None,
            Para(L.text("medication_n", "ar", n=entry.medication_number), SIZE_CARD, True, HEADING)
            if "ar" in ctx.langs() else None,
            ctx.fonts,
        )
    ]
    rows = [
        ("medication_name", True), ("strength", False), ("dose", False), ("frequency", False),
        ("administration_time", False), ("duration", False), ("route", False),
        ("food_instructions", False), ("additional_instructions", False), ("other_information", False),
    ]
    optional = {"route", "other_information"}
    for key, is_name in rows:
        f = getattr(med, key)
        if key in optional and f.is_not_specified:
            continue
        items.append(ctx.rowfn(ctx.field_label(key),
                               ctx.value(f, SIZE_NAME if is_name else SIZE_VALUE, is_name)))
    if entry.needs_verification:
        items.append(FieldRow(ctx.field_label("verification_status"),
                              _verification_status_value(ctx, entry.fields_to_verify), ctx.fonts,
                              rtl_layout=ctx.rtl_layout, value_fill=WARN_FILL))
    return items


def _build_story(schedule: MedicationSchedule, ctx: _Ctx) -> list:
    story: list = []
    f = ctx.fonts

    def section(key: str, blocks: list) -> None:
        """Heading + first block are kept together so a heading is never orphaned."""
        head = _heading(ctx, key)
        if blocks:
            first = blocks[0] if isinstance(blocks[0], list) else [blocks[0]]
            story.append(KeepTogether(head + first))
            for b in blocks[1:]:
                story.append(KeepTogether(b) if isinstance(b, list) else b)
        else:
            story.extend(head)

    # 1. Title
    title_paras = [Para(p.text, p.size, p.bold, p.color, "center")
                   for p in ctx.paras(L.TEXTS["title"], SIZE_TITLE, True, HEADING)]
    story.append(RichBlock(title_paras, f, pad=14, fill=ACCENT_FILL, border=BORDER, space_after=12))

    # 2-3. Report date, patient (only if clearly available)
    rows = [ctx.rowfn(ctx.text_label("report_date"),
                      [Para(schedule.generated_on, SIZE_VALUE, False, TEXT, ctx.align)])]
    for key, fld in (("patient_name", schedule.patient_name),
                     ("prescription_date", schedule.prescription_date),
                     ("doctor_name", schedule.doctor_name)):
        if fld.is_recognized:
            rows.append(ctx.rowfn(ctx.field_label(key), ctx.value(fld)))
    story.append(KeepTogether(rows))
    story.append(Spacer(1, 10))

    if schedule.requires_verification:
        paras = ctx.paras(L.TEXTS["important_title"], SIZE_NOTE + 1, True, WARN_TEXT)
        for lang in ctx.langs():
            paras.append(Para(L.text("important_body", lang), SIZE_NOTE, False, WARN_TEXT, ctx.align))
        story.append(RichBlock(paras, f, pad=10, fill=WARN_FILL, border=WARN_BORDER, space_after=6))

    # 4. Medications
    if schedule.entries:
        blocks = []
        for entry in schedule.entries:
            card = _medication_card(ctx, entry)
            blocks.append(card[:1] + card[1:])   # list = one card; grouped below
            blocks.append(Spacer(1, 8))
    else:
        blocks = [RichBlock(ctx.paras(L.TEXTS["no_medications"], SIZE_VALUE), f, pad=8,
                            fill=ACCENT_FILL, border=BORDER, space_after=6)]
    section("section_medications", blocks)

    if schedule.general_notes:
        section("section_notes", [
            RichBlock([Para(n.original_text or "", SIZE_VALUE, False, TEXT, ctx.align)],
                      f, pad=8, fill=WHITE, border=BORDER, space_after=5)
            for n in schedule.general_notes])

    # 5. Missing / unclear information
    issues = [w for w in schedule.warnings if w.code in _ISSUE_CODES]
    if issues:
        section("section_missing", [_warning_box(ctx, w) for w in issues])
    else:
        section("section_missing", [RichBlock(ctx.paras(L.TEXTS["none_flagged"], SIZE_NOTE), f, pad=8,
                                              fill=ACCENT_FILL, border=BORDER, space_after=5)])

    # 6. Verification notes
    note_paras: list[Para] = []

    def bullet(pair: tuple[str, str]) -> None:
        for lang in ctx.langs():
            t = pair[1] if lang == "ar" else pair[0]
            note_paras.append(Para("• " + t, SIZE_NOTE, False, TEXT, ctx.align))

    for key in ("note_compare", "note_not_specified", "note_unclear", "note_original_wording"):
        bullet(L.TEXTS[key])
    for w in schedule.warnings:
        if w.code in _NOTE_CODES:
            bullet((w.message_en, w.message_ar))
    section("section_verification",
            [RichBlock(note_paras, f, pad=10, fill=ACCENT_FILL, border=BORDER, space_after=6)])

    # 7. Disclaimer
    dparas = [Para(L.DISCLAIMER_AR if lang == "ar" else L.DISCLAIMER_EN, 11.5, False, TEXT, ctx.align)
              for lang in ctx.langs()]
    section("section_disclaimer", [RichBlock(dparas, f, pad=10, fill=WHITE, border=BORDER, space_after=4)])
    return story


# ------------------------------------------------------------------------------- build
def _canvas_class(ctx: _Ctx):
    class _NumberedCanvas(rl_canvas.Canvas):
        def __init__(self, *a, **k):
            super().__init__(*a, **k)
            self._saved: list[dict] = []

        def showPage(self):
            self._saved.append(dict(self.__dict__))
            self._startPage()

        def save(self):
            total = len(self._saved)
            for state in self._saved:
                self.__dict__.update(state)
                self._footer(total)
                super().showPage()
            super().save()

        def _footer(self, total: int):
            w, _ = A4
            y = 9 * mm
            self.setStrokeColor(BORDER)
            self.setLineWidth(0.6)
            self.line(PAGE_MARGIN, y + 11, w - PAGE_MARGIN, y + 11)
            n = self._pageNumber
            parts = [L.text("page_n_of_m", lang, n=n, m=total) for lang in ctx.langs()]
            if ctx.mode == "bilingual":
                draw_text_line(self, parts[0], PAGE_MARGIN, w - PAGE_MARGIN, y, ctx.fonts, 10, False, MUTED, "left", False)
                draw_text_line(self, parts[1], PAGE_MARGIN, w - PAGE_MARGIN, y, ctx.fonts, 10, False, MUTED, "right", True)
            else:
                draw_text_line(self, parts[0], PAGE_MARGIN, w - PAGE_MARGIN, y, ctx.fonts, 10, False, MUTED,
                               "center", ctx.rtl_layout)
            draw_text_line(self, "MedScript AI", PAGE_MARGIN, w - PAGE_MARGIN, y, ctx.fonts, 10, False, MUTED,
                           "right" if ctx.mode == "en" else "left" if ctx.mode == "ar" else "center", False)
    return _NumberedCanvas


def render_medication_pdf(
    prescription_data: Union[PrescriptionData, MedicationSchedule],
    *,
    language: str = "auto",
    settings: Optional[Settings] = None,
    report_date: Optional[date] = None,
) -> bytes:
    """Render the PDF and return its bytes (handy for streaming from a backend)."""
    settings = settings or load_settings()
    try:
        schedule = (prescription_data if isinstance(prescription_data, MedicationSchedule)
                    else generate_medication_schedule(prescription_data, report_date))
        mode = resolve_language(language, schedule)
        need_arabic = mode != "en" or _schedule_has_arabic(schedule)
        fonts = load_fonts(settings, need_arabic)
        ctx = _Ctx(mode, fonts)

        buf = io.BytesIO()
        doc = SimpleDocTemplate(
            buf, pagesize=A4, leftMargin=PAGE_MARGIN, rightMargin=PAGE_MARGIN,
            topMargin=PAGE_MARGIN, bottomMargin=PAGE_MARGIN + 6 * mm,
            title=L.TEXTS["title"][0], author="MedScript AI",
            subject="Medication schedule generated by AI from a prescription image",
        )
        doc.build(_build_story(schedule, ctx), canvasmaker=_canvas_class(ctx))
        return buf.getvalue()
    except MedScriptError:
        raise
    except Exception as exc:
        logger.exception("PDF generation failed")
        raise PdfGenerationError(details=type(exc).__name__) from exc


def generate_medication_pdf(
    prescription_data: Union[PrescriptionData, MedicationSchedule],
    output_path: Union[str, Path],
    *,
    language: str = "auto",
    settings: Optional[Settings] = None,
    report_date: Optional[date] = None,
) -> Path:
    """Generate the patient PDF and return its path.

    The PDF is produced even when fields are missing or unclear; uncertain
    information is flagged for pharmacist verification and never shown as confirmed.
    """
    pdf_bytes = render_medication_pdf(prescription_data, language=language,
                                      settings=settings, report_date=report_date)
    path = Path(output_path)
    try:
        if path.is_dir():
            path = path / "medication_schedule.pdf"
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_bytes(pdf_bytes)
    except OSError:
        raise PdfGenerationError("The PDF could not be saved to the requested location.")
    return path
