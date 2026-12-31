import io
import math

import pytest
from PIL import Image

from helpers import synthetic_prescription
from medscript_ai.errors import (
    CorruptedImageError, EmptyImageError, InvalidImageError, PoorImageQualityError,
    UnsupportedImageFormatError,
)
from medscript_ai.image_processing.image_preprocessing import (
    assess_quality, check_quality_or_raise, encode_for_api, load_image, preprocess_image,
)


def test_loads_png_and_jpeg_and_pil():
    for fmt in ("PNG", "JPEG"):
        li = load_image(synthetic_prescription(fmt=fmt))
        assert li.format == fmt and li.image.mode == "RGB"
    pil = Image.new("RGB", (400, 400), "white")
    assert load_image(pil).format == "PIL"


def test_empty_bytes_rejected():
    with pytest.raises(EmptyImageError):
        load_image(b"")


def test_corrupted_image_rejected():
    good = synthetic_prescription()
    with pytest.raises(CorruptedImageError):
        load_image(good[: len(good) // 3])


def test_unsupported_format_rejected():
    buf = io.BytesIO()
    Image.new("RGB", (300, 300), "white").save(buf, "GIF")
    with pytest.raises(UnsupportedImageFormatError):
        load_image(buf.getvalue())
    with pytest.raises(UnsupportedImageFormatError):
        load_image(b"this is not an image at all")


def test_missing_file_rejected():
    with pytest.raises(InvalidImageError):
        load_image("/nonexistent/file.png")


def test_blank_and_tiny_images_raise_but_blurry_only_warns():
    blank = load_image(Image.new("RGB", (800, 800), "white"))
    with pytest.raises(EmptyImageError):
        check_quality_or_raise(assess_quality(blank.image))
    tiny = Image.new("RGB", (100, 100), "white")
    tiny.putpixel((10, 10), (0, 0, 0))
    for x in range(20, 80):
        tiny.putpixel((x, 50), (0, 0, 0))
    with pytest.raises(PoorImageQualityError):
        check_quality_or_raise(assess_quality(tiny))
    small_ok = Image.open(io.BytesIO(synthetic_prescription(size=(500, 700))))
    q = assess_quality(small_ok)
    assert "LOW_RESOLUTION" in q.issues
    check_quality_or_raise(q)  # a warning, not an error


def test_preprocess_preserves_original_and_limits_size():
    data = synthetic_prescription(size=(3000, 4000))
    li = load_image(data)
    res = preprocess_image(li)
    assert res.original.original_bytes == data
    assert max(res.processed.size) <= 2000 + 1
    assert any(s.startswith("downscaled") for s in res.steps)


def test_deskew_corrects_tilted_page():
    img = Image.open(io.BytesIO(synthetic_prescription()))
    tilted = img.rotate(5, expand=True, fillcolor="white")  # 5 degrees counter-clockwise
    buf = io.BytesIO(); tilted.save(buf, "PNG")
    res = preprocess_image(load_image(buf.getvalue()))
    assert -6.5 < res.deskew_angle < -3.5, res.deskew_angle
    assert any(s.startswith("deskewed") for s in res.steps)


def test_encode_for_api_returns_jpeg_under_limit():
    data, mt = encode_for_api(Image.open(io.BytesIO(synthetic_prescription())), max_bytes=500_000)
    assert mt == "image/jpeg" and len(data) <= 500_000
