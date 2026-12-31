"""Image validation, quality assessment and readability enhancement.

Guarantees:

* The original bytes are kept untouched (``LoadedImage.original_bytes``).
* Enhancement only changes *presentation* (size, tilt, noise, contrast). It
  never binarises, crops content, or draws anything onto the prescription.
* 90 / 180 degree rotations are handled through EXIF orientation and by the
  vision model itself (the prompt tells it to read rotated images).
"""
from __future__ import annotations

import io
import os
from dataclasses import dataclass, field
from pathlib import Path
from typing import BinaryIO, Union

import cv2
import numpy as np
from PIL import Image, ImageOps, UnidentifiedImageError

from medscript_ai.config import Settings
from medscript_ai.errors import (
    CorruptedImageError,
    EmptyImageError,
    ImageTooLargeError,
    InvalidImageError,
    PoorImageQualityError,
    UnsupportedImageFormatError,
)
from medscript_ai.utils.helpers import sha256_hex

ImageSource = Union[str, "os.PathLike[str]", bytes, bytearray, Image.Image, BinaryIO]

SUPPORTED_FORMATS = {"PNG", "JPEG", "WEBP", "BMP"}
MAX_PIXELS = 100_000_000

_PNG_MAGIC = b"\x89PNG\r\n\x1a\n"
_JPEG_MAGIC = b"\xff\xd8\xff"

# Quality thresholds (tuned for photographed / scanned prescriptions).
BLANK_STD = 3.0
LOW_CONTRAST_STD = 20.0
DARK_MEAN = 70.0
BLUR_VARIANCE = 40.0


@dataclass
class LoadedImage:
    image: Image.Image              # RGB, EXIF-oriented working copy
    original_bytes: bytes           # untouched input, for reference
    format: str                     # "PNG", "JPEG", ... or "PIL"
    sha256: str
    original_size: tuple[int, int]  # (width, height) as received


@dataclass
class QualityReport:
    width: int
    height: int
    sharpness: float
    contrast: float
    brightness: float
    is_blank: bool = False
    issues: list[str] = field(default_factory=list)


@dataclass
class PreprocessResult:
    original: LoadedImage
    processed: Image.Image
    steps: list[str]
    quality: QualityReport
    deskew_angle: float = 0.0       # correction applied, degrees (cv2 convention: +ve = CCW)


# ------------------------------------------------------------------------- loading
def _read_bytes(source: ImageSource) -> tuple[bytes, Union[Image.Image, None]]:
    if isinstance(source, Image.Image):
        buf = io.BytesIO()
        source.convert("RGBA" if source.mode in ("RGBA", "LA", "P") else "RGB").save(buf, "PNG")
        return buf.getvalue(), source
    if isinstance(source, (bytes, bytearray)):
        return bytes(source), None
    if isinstance(source, (str, os.PathLike)):
        path = Path(source)
        if not path.is_file():
            raise InvalidImageError("The image file was not found.")
        try:
            return path.read_bytes(), None
        except OSError:
            raise InvalidImageError("The image file could not be read.")
    if hasattr(source, "read"):
        data = source.read()  # type: ignore[union-attr]
        if not isinstance(data, (bytes, bytearray)):
            raise InvalidImageError("The uploaded object did not provide binary data.")
        return bytes(data), None
    raise InvalidImageError(
        "Unsupported image input. Provide a file path, bytes, a binary file object or a PIL image."
    )


def load_image(source: ImageSource, *, max_bytes: int = 15 * 1024 * 1024) -> LoadedImage:
    """Validate and load an image.

    Raises:
        EmptyImageError, UnsupportedImageFormatError, CorruptedImageError,
        ImageTooLargeError, InvalidImageError.
    """
    data, pil_in = _read_bytes(source)
    if not data:
        raise EmptyImageError("The uploaded file is empty (0 bytes).")
    if len(data) > max_bytes:
        raise ImageTooLargeError(
            f"The image is larger than the allowed {max_bytes // (1024 * 1024)} MB."
        )

    try:
        probe = Image.open(io.BytesIO(data))
        fmt = (probe.format or "").upper()
        w, h = probe.size
    except UnidentifiedImageError:
        if data.startswith(_PNG_MAGIC) or data.startswith(_JPEG_MAGIC):
            raise CorruptedImageError()
        raise UnsupportedImageFormatError()
    except Image.DecompressionBombError:
        raise ImageTooLargeError()
    except (OSError, ValueError, SyntaxError):
        raise CorruptedImageError()

    if fmt not in SUPPORTED_FORMATS:
        raise UnsupportedImageFormatError(
            f"Unsupported image format ({fmt or 'unknown'}). Please upload a PNG or JPG/JPEG image."
        )
    if w <= 0 or h <= 0:
        raise EmptyImageError()
    if w * h > MAX_PIXELS:
        raise ImageTooLargeError()

    try:
        img = Image.open(io.BytesIO(data))
        img.load()  # decodes fully: surfaces truncated / corrupted data
    except Image.DecompressionBombError:
        raise ImageTooLargeError()
    except (OSError, ValueError, SyntaxError):
        raise CorruptedImageError()

    img = ImageOps.exif_transpose(img)
    if img.mode in ("RGBA", "LA") or (img.mode == "P" and "transparency" in img.info):
        rgba = img.convert("RGBA")
        bg = Image.new("RGBA", rgba.size, (255, 255, 255, 255))
        img = Image.alpha_composite(bg, rgba).convert("RGB")
    else:
        img = img.convert("RGB")

    return LoadedImage(
        image=img,
        original_bytes=data,
        format="PIL" if pil_in is not None else fmt,
        sha256=sha256_hex(data),
        original_size=(w, h),
    )


# --------------------------------------------------------------------------- quality
def _to_gray(img: Image.Image) -> np.ndarray:
    return cv2.cvtColor(np.array(img.convert("RGB")), cv2.COLOR_RGB2GRAY)


def assess_quality(img: Image.Image, settings: Settings | None = None) -> QualityReport:
    """Measure resolution, sharpness, contrast and brightness."""
    min_warn = settings.min_image_side_warning if settings else 600
    gray = _to_gray(img)
    h, w = gray.shape
    # Normalise scale so the sharpness metric is comparable between image sizes.
    scale = 1000.0 / max(h, w)
    small = cv2.resize(gray, None, fx=scale, fy=scale, interpolation=cv2.INTER_AREA) if scale < 1 else gray
    sharp = float(cv2.Laplacian(small, cv2.CV_64F).var())
    contrast = float(gray.std())
    brightness = float(gray.mean())

    report = QualityReport(w, h, sharp, contrast, brightness)
    report.is_blank = contrast < BLANK_STD
    if min(w, h) < min_warn:
        report.issues.append("LOW_RESOLUTION")
    if not report.is_blank:
        if sharp < BLUR_VARIANCE:
            report.issues.append("BLURRY")
        if contrast < LOW_CONTRAST_STD:
            report.issues.append("LOW_CONTRAST")
        if brightness < DARK_MEAN:
            report.issues.append("DARK")
    return report


def check_quality_or_raise(report: QualityReport, settings: Settings | None = None) -> None:
    """Raise only for images that cannot possibly be read; everything else is a warning."""
    min_err = settings.min_image_side_error if settings else 150
    if report.is_blank:
        raise EmptyImageError("The image appears to be blank.")
    if min(report.width, report.height) < min_err:
        raise PoorImageQualityError()


# ---------------------------------------------------------------------------- deskew
def estimate_skew_angle(gray: np.ndarray, max_angle: float = 15.0) -> float:
    """Estimate the rotation (degrees, cv2 convention) that makes text lines horizontal.

    Projection-profile method: the correct angle maximises the variance of the
    row sums of the ink mask. Returns 0.0 when there is no clear improvement.
    """
    h, w = gray.shape
    scale = 800.0 / max(h, w)
    small = cv2.resize(gray, None, fx=scale, fy=scale, interpolation=cv2.INTER_AREA) if scale < 1 else gray
    small = cv2.GaussianBlur(small, (3, 3), 0)
    ink = cv2.adaptiveThreshold(
        small, 255, cv2.ADAPTIVE_THRESH_GAUSSIAN_C, cv2.THRESH_BINARY_INV, 31, 15
    )
    if ink.sum() == 0:
        return 0.0
    hh, ww = ink.shape
    centre = (ww / 2.0, hh / 2.0)

    def score(angle: float) -> float:
        m = cv2.getRotationMatrix2D(centre, angle, 1.0)
        rot = cv2.warpAffine(ink, m, (ww, hh), flags=cv2.INTER_NEAREST)
        return float(np.var(rot.sum(axis=1, dtype=np.float64)))

    base = score(0.0)
    best_angle, best = 0.0, base
    for a in np.arange(-max_angle, max_angle + 0.01, 1.0):
        s = score(float(a))
        if s > best:
            best, best_angle = s, float(a)
    for a in np.arange(best_angle - 1.0, best_angle + 1.01, 0.25):
        s = score(float(a))
        if s > best:
            best, best_angle = s, float(a)
    if base > 0 and best < base * 1.05:
        return 0.0
    return best_angle


def _rotate_bound(bgr: np.ndarray, angle: float) -> np.ndarray:
    """Rotate without cropping; fill new corners with the page background colour."""
    h, w = bgr.shape[:2]
    centre = (w / 2.0, h / 2.0)
    m = cv2.getRotationMatrix2D(centre, angle, 1.0)
    cos, sin = abs(m[0, 0]), abs(m[0, 1])
    nw, nh = int(h * sin + w * cos), int(h * cos + w * sin)
    m[0, 2] += nw / 2.0 - centre[0]
    m[1, 2] += nh / 2.0 - centre[1]
    border = np.median(bgr.reshape(-1, 3), axis=0).tolist()
    return cv2.warpAffine(bgr, m, (nw, nh), flags=cv2.INTER_CUBIC,
                          borderMode=cv2.BORDER_CONSTANT, borderValue=border)


# ------------------------------------------------------------------------ preprocessing
def preprocess_image(loaded: LoadedImage, settings: Settings | None = None) -> PreprocessResult:
    """Improve readability. Returns the processed image plus a log of what was done."""
    max_side = settings.max_image_side if settings else 2000
    steps: list[str] = []
    bgr = cv2.cvtColor(np.array(loaded.image), cv2.COLOR_RGB2BGR)

    h, w = bgr.shape[:2]
    if max(h, w) > max_side:
        s = max_side / max(h, w)
        bgr = cv2.resize(bgr, None, fx=s, fy=s, interpolation=cv2.INTER_AREA)
        steps.append(f"downscaled_to_{max_side}px")

    quality = assess_quality(Image.fromarray(cv2.cvtColor(bgr, cv2.COLOR_BGR2RGB)), settings)

    gray = cv2.cvtColor(bgr, cv2.COLOR_BGR2GRAY)
    angle = 0.0
    if not quality.is_blank:
        angle = estimate_skew_angle(gray)
        if 0.5 <= abs(angle) <= 15.0:
            bgr = _rotate_bound(bgr, angle)
            steps.append(f"deskewed_{angle:+.2f}deg")
        else:
            angle = 0.0

    bgr = cv2.bilateralFilter(bgr, d=5, sigmaColor=25, sigmaSpace=25)
    steps.append("denoised")

    if quality.contrast < 55.0 or quality.brightness < 100.0 or quality.brightness > 215.0:
        lab = cv2.cvtColor(bgr, cv2.COLOR_BGR2LAB)
        l, a, b = cv2.split(lab)
        l = cv2.createCLAHE(clipLimit=2.0, tileGridSize=(8, 8)).apply(l)
        bgr = cv2.cvtColor(cv2.merge((l, a, b)), cv2.COLOR_LAB2BGR)
        steps.append("contrast_enhanced")

    if "BLURRY" in quality.issues:
        blur = cv2.GaussianBlur(bgr, (0, 0), 1.2)
        bgr = cv2.addWeighted(bgr, 1.6, blur, -0.6, 0)
        steps.append("sharpened")

    processed = Image.fromarray(cv2.cvtColor(bgr, cv2.COLOR_BGR2RGB))
    return PreprocessResult(loaded, processed, steps, quality, angle)


def encode_for_api(image: Image.Image, max_bytes: int = 4_500_000) -> tuple[bytes, str]:
    """Encode as JPEG under ``max_bytes`` (vision APIs limit image size)."""
    img = image.convert("RGB")
    for _ in range(6):
        for q in (92, 85, 75):
            buf = io.BytesIO()
            img.save(buf, "JPEG", quality=q, optimize=True)
            if buf.tell() <= max_bytes:
                return buf.getvalue(), "image/jpeg"
        img = img.resize((int(img.width * 0.85), int(img.height * 0.85)), Image.LANCZOS)
    raise ImageTooLargeError()
