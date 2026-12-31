import io
import re

import pytest

from helpers import font_available, load_sample, make_med, make_response, rec
from medscript_ai import labels as L
from medscript_ai.agent.extraction import parse_model_response
from medscript_ai.config import Settings
from medscript_ai.errors import FontNotFoundError, InvalidDataError, PdfGenerationError
from medscript_ai.pdf.pdf_generator import generate_medication_pdf, render_medication_pdf

try:
    import pdfplumber
except ImportError:  # pragma: no cover
    pdfplumber = None

MARGIN_PT = 18 * 72 / 25.4


def _pages(pdf_bytes):
    if pdfplumber is None:
        pytest.skip("pdfplumber not installed (pip install -r requirements-dev.txt)")
    return pdfplumber.open(io.BytesIO(pdf_bytes)).pages


def _text(pdf_bytes):
    return " ".join((p.extract_text() or "") for p in _pages(pdf_bytes))


def _has_arabic_glyphs(text):
    return any("\u0600" <= c <= "\u06ff" or "\ufb50" <= c <= "\ufeff" for c in text)


def _norm(s):
    return re.sub(r"\s+", " ", s)


def test_english_pdf_is_fully_english_and_needs_no_arabic_font():
    data = parse_model_response(load_sample("english"))
    s = Settings(font_dir=Settings().font_dir, allow_system_font_fallback=False)  # no Arabic font allowed
    pdf = render_medication_pdf(data, settings=s)
    assert pdf.startswith(b"%PDF")
    text = _text(pdf)
    assert "Patient Medication Schedule" in text and "Amoxicillin" in text
    assert not _has_arabic_glyphs(text)
    assert _norm(L.DISCLAIMER_EN) in _norm(text)


def test_arabic_pdf_uses_arabic_headings_and_content():
    if not font_available():
        pytest.skip("No Arabic-capable font found; see README 'Arabic fonts'")
    pdf = render_medication_pdf(parse_model_response(load_sample("arabic")))
    pages = _pages(pdf)
    text = _text(pdf)
    assert "Patient Medication Schedule" not in text          # no English headings
    assert _has_arabic_glyphs(text)
    # Arabic glyphs must be drawn with an embedded TrueType font, not a built-in Type1 font.
    ar_fonts = {c["fontname"] for p in pages for c in p.chars if _has_arabic_glyphs(c["text"])}
    assert ar_fonts and not any("Helvetica" in f for f in ar_fonts), ar_fonts


def test_mixed_pdf_has_both_languages_and_keeps_english_drug_name():
    if not font_available():
        pytest.skip("No Arabic-capable font found")
    pdf = render_medication_pdf(parse_model_response(load_sample("mixed")))
    text = _text(pdf)
    assert "Panadol" in text and "Augmentin" in text          # not translated
    assert "Patient Medication Schedule" in text and _has_arabic_glyphs(text)


def test_forced_language_options():
    if not font_available():
        pytest.skip("No Arabic-capable font found")
    data = parse_model_response(load_sample("english"))
    assert "Patient Medication Schedule" not in _text(render_medication_pdf(data, language="ar"))
    both = _text(render_medication_pdf(data, language="bilingual"))
    assert "Patient Medication Schedule" in both and _has_arabic_glyphs(both)
    with pytest.raises(InvalidDataError):
        render_medication_pdf(data, language="klingon")


def test_pdf_generated_when_fields_missing_or_unclear_and_never_shows_guess():
    if not font_available():
        pytest.skip("No Arabic-capable font found")
    data = parse_model_response(load_sample("unclear"))        # guess was "Amox??"
    text = _norm(_text(render_medication_pdf(data, language="en")))
    assert "Unclear" in text and "Pharmacist Verification Required" in text
    assert "Not Specified" in text
    assert "Amox" not in text                                  # uncertain reading never printed


def test_text_stays_inside_page_margins_and_multipage():
    if not font_available():
        pytest.skip("No Arabic-capable font found")
    data = parse_model_response(load_sample("many_medications"))
    for lang in ("en", "ar", "bilingual"):
        pages = _pages(render_medication_pdf(data, language=lang))
        assert len(pages) > 1
        for p in pages:
            for w in p.extract_words():
                assert w["x0"] >= MARGIN_PT - 2 and w["x1"] <= p.width - MARGIN_PT + 2, (lang, w)
                assert w["top"] >= 0 and w["bottom"] <= p.height


def test_very_long_text_is_not_truncated():
    long_text = "Take with water " * 120
    raw = make_response([make_med(medication_name=rec("Drug"), additional_instructions=rec(long_text.strip()))])
    pages = _pages(render_medication_pdf(parse_model_response(raw), language="en"))
    assert len(pages) >= 2
    full = _norm(_text(render_medication_pdf(parse_model_response(raw), language="en")))
    assert full.count("Take with water") == 120


def test_generate_to_file_and_directory(tmp=None):
    import tempfile, pathlib
    data = parse_model_response(load_sample("english"))
    with tempfile.TemporaryDirectory() as d:
        p = generate_medication_pdf(data, pathlib.Path(d) / "sub" / "out.pdf", language="en")
        assert p.exists() and p.read_bytes().startswith(b"%PDF")
        p2 = generate_medication_pdf(data, d, language="en")
        assert p2.name == "medication_schedule.pdf"


def test_missing_arabic_font_gives_clear_error():
    import tempfile, pathlib
    with tempfile.TemporaryDirectory() as d:
        s = Settings(font_dir=pathlib.Path(d), allow_system_font_fallback=False)
        with pytest.raises(FontNotFoundError) as e:
            render_medication_pdf(parse_model_response(load_sample("arabic")), settings=s)
        assert "Arabic" in e.value.user_message and "README" in e.value.user_message


def test_unwritable_output_path_raises_pdf_error():
    import tempfile, pathlib
    data = parse_model_response(load_sample("english"))
    with tempfile.TemporaryDirectory() as d:
        blocker = pathlib.Path(d) / "iam_a_file.txt"
        blocker.write_text("x")
        # the "folder" in the path is really a file, so it can never be created (any OS)
        with pytest.raises(PdfGenerationError):
            generate_medication_pdf(data, blocker / "sub" / "out.pdf", language="en")
