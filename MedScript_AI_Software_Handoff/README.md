# MedScript AI – AI Component

Reads a photo of a handwritten prescription (Arabic, English or mixed), extracts the medication
information **exactly as written**, flags anything missing or unclear, and produces a simple,
patient‑friendly PDF medication schedule.

This repository is **only the AI component** (an importable Python package + a small CLI). Frontend,
backend/API, database and authentication belong to the Software Engineering team – see
[`AI_Integration_Guide.md`](AI_Integration_Guide.md).

## Verification status (read this first)
| Item | Status |
|---|---|
| Default model `gemini-3.5-flash-lite` | **Checked against Google's model page** (stable/GA; inputs: text, image (PNG/JPEG/WEBP/HEIC/HEIF), video, audio, PDF; structured outputs supported; thinking supported incl. `low`; output limit 65,536) – read 2026‑12‑31. It replaced `gemini-3.8-flash`, which returned repeated HTTP 503 "high demand" errors. **Accuracy on difficult handwriting is not verified**; it is a lighter model, so compare it with `gemini-3.8-flash` on your own samples. |
| SDK usage (`genai.Client`, `types.Part.from_bytes`, `generate_content`, `response_mime_type` + `response_json_schema`, `media_resolution`, `HttpOptions(timeout in ms)`, `HttpRetryOptions`) | **Checked against Google's documentation.** |
| Error behaviour (invalid key = HTTP 400 `API_KEY_INVALID`, 429 `RESOURCE_EXHAUSTED`, 400 `FAILED_PRECONDITION`, 504 `DEADLINE_EXCEEDED`) | **Checked against Google's "API errors" page.** |
| A real Gemini call with a real key | **NOT executed by the author** (no key, no network, `google-genai` not installable in the authoring environment). Run `python -m medscript_ai.doctor --check-api` with your key. |
| Real handwriting accuracy | **NOT tested.** No real prescriptions were used. Evaluate it yourself. |
| Automated tests | Written. **Not run against the real dependencies by the author** (pydantic, arabic‑reshaper, python‑bidi, google‑genai, pytest could not be installed there). What *was* run: the pure‑Python schema tests (5 passed), plus checks of the backend's response‑handling and error‑mapping logic (the latter with a locally defined exception class, so SDK compatibility is not proven). **Please run `python -m pytest -v` and treat any failure as a bug report.** |

## What it does
1. Validates the image (PNG/JPG/JPEG/WEBP/BMP) and keeps the original bytes.
2. Preprocesses: EXIF rotation, downscale, slight‑tilt correction, mild denoise, contrast (CLAHE), sharpen if blurry.
3. Sends the image to **Google Gemini** (official `google-genai` SDK) with strict transcription rules and a JSON response schema (structured output).
4. Re‑validates the reply in code: per‑field status (`recognized` / `unclear` / `not_specified`), per‑field language (from the script), placeholder text from the model is never treated as real data.
5. Produces verification warnings and a schedule that never invents times.
6. Renders a PDF (ReportLab) with Arabic shaping (`arabic-reshaper`) and bidi ordering (`python-bidi`).

## Project layout
```
MedScript_AI/
├── main.py                      CLI demo (not the web app)
├── requirements.txt  requirements-dev.txt  pyproject.toml  pytest.ini  .env.example
├── README.md  AI_Integration_Guide.md
├── medscript_ai/
│   ├── __init__.py  _deps.py  doctor.py  config.py  errors.py  labels.py
│   ├── agent/  prescription_agent.py vision_analyzer.py extraction.py validation.py schedule.py
│   ├── image_processing/  image_preprocessing.py
│   ├── models/  prescription_schema.py
│   ├── prompts/ prescription_prompt.py
│   ├── pdf/  pdf_generator.py layout.py fonts_manager.py  fonts/ (README.md, FONT_LICENSE_NOTICE.md, put .ttf files here)
│   └── utils/  helpers.py
├── examples/  sample_responses/*.json   generate_samples.py   output/ (created by the script)
└── tests/
```

## Install on Windows (Python 3.10 or newer)
Install Python from <https://www.python.org/downloads/> (tick **"Add python.exe to PATH"**). Then open
**PowerShell** in the unzipped project folder:

```powershell
# 1. check Python (must print 3.10 or higher)
py -3 --version

# 2. create and activate a virtual environment
py -3 -m venv .venv
.\.venv\Scripts\Activate.ps1
#    If PowerShell blocks the script, run once:  Set-ExecutionPolicy -Scope CurrentUser RemoteSigned
#    Command Prompt (cmd.exe) instead:           .venv\Scripts\activate.bat

# 3. install everything (runtime + test tools)
python -m pip install --upgrade pip
python -m pip install -r requirements-dev.txt

# 4. configuration file
Copy-Item .env.example .env        # cmd.exe:  copy .env.example .env
notepad .env                       # replace your-api-key-here with your real key

# 5. Arabic fonts (see the next section), then check everything:
python -m medscript_ai.doctor
```
All packages install as pre‑built wheels on Windows; no compiler is needed.

Instead of `.env` you may set the key for the current window only:
`$env:GEMINI_API_KEY = "your-key"` (PowerShell) or `set GEMINI_API_KEY=your-key` (cmd.exe).
Never commit `.env`.

macOS / Linux: `python3 -m venv .venv && source .venv/bin/activate && python -m pip install -r requirements-dev.txt`.

### Arabic fonts (required for Arabic and mixed PDFs)
ReportLab's built‑in fonts cannot draw Arabic. Put the **static** TrueType files
`NotoNaskhArabic-Regular.ttf` and `NotoNaskhArabic-Bold.ttf` into `medscript_ai\pdf\fonts\`
(or any folder named in `MEDSCRIPT_FONT_DIR`). Download from
<https://fonts.google.com/noto/specimen/Noto+Naskh+Arabic> (use the files in the ZIP's `static` folder; the
variable `[wght]` font does not work) or <https://github.com/notofonts/arabic>. Step‑by‑step Windows commands are in
[`medscript_ai/pdf/fonts/README.md`](medscript_ai/pdf/fonts/README.md).

**Licence:** Noto fonts are © The Noto Project Authors, **SIL Open Font License 1.1**
(<https://openfontlicense.org>): free to use, embed in PDFs and redistribute with the software as long as the
copyright notice and licence text (`OFL.txt` from the download) stay with the font files. This project does not
ship the font files. See [`FONT_LICENSE_NOTICE.md`](medscript_ai/pdf/fonts/FONT_LICENSE_NOTICE.md). English‑only PDFs need no Arabic font.
If no Noto font is found, DejaVu Sans is used **on Linux only** (with a warning); on Windows a missing font gives a
`FONT_NOT_FOUND` error that tells you what to do.

## Get a Gemini API key
1. Sign in at <https://aistudio.google.com/apikey> with a Google account and choose **Create API key**.
2. Put it in `.env` as `GEMINI_API_KEY=...` (or set the environment variable, see above). Never commit it or share it.
3. If you get `QUOTA_EXCEEDED`, or Google reports that the free tier is unavailable in your country, enable billing for the key's project (<https://ai.google.dev/gemini-api/docs/billing>) and check <https://ai.google.dev/gemini-api/docs/rate-limits>.
4. Optional: `GEMINI_MODEL` (default `gemini-3.5-flash-lite`; pick another from <https://ai.google.dev/gemini-api/docs/models> – it must accept images and support structured output) and `GEMINI_THINKING_LEVEL`.

### If you see HTTP 503 ("high demand")
Gemini returns 503 when a model is overloaded. The component already retries **503 and 504 only** (up to 3 requests in total, waiting ~3 s then ~6 s plus jitter; quota errors 429 and key/config errors are never auto‑retried). If it still fails:
wait a minute and retry, or switch models by editing `GEMINI_MODEL` in your `.env` (for example `gemini-3.5-flash-lite` ↔ `gemini-3.8-flash`). A value already set in your `.env` always wins over the default in the code.
`GEMINI_THINKING_LEVEL=low` is supported by both models. `gemini-3.5-flash-lite` defaults to *minimal* thinking when the variable is empty.

## Check the installation
```powershell
python -m medscript_ai.doctor              # no network: Python, packages, fonts, key present?
python -m medscript_ai.doctor --check-api  # one tiny real request to verify key + model (negligible cost)
```
It prints `[OK  ]`, `[WARN]` or `[FAIL]` per item with the exact fix, and exits with code 1 if anything failed.

## Run
```powershell
# real analysis (needs GEMINI_API_KEY)
python main.py C:\path\to\prescription.jpg -o out\schedule.pdf
python main.py C:\path\to\prescription.jpg -o out\schedule.pdf -l ar --json out\result.json

# offline demo with a canned reply (does NOT read the image, no API call)
python main.py C:\path\to\any.png --mock-response examples\sample_responses\mixed.json -o out\demo.pdf
```
From Python:
```python
from medscript_ai import process_prescription
result = process_prescription(r"C:\path\to\rx.jpg", r"out\schedule.pdf")   # language="auto"
if result.success:
    print(result.needs_verification, result.pdf_path)
else:
    print(result.error.code, result.error.message)
```

## Sample PDFs
No pre-rendered PDFs are shipped (so that you see output made with *your* installed libraries and fonts):
```powershell
python examples\generate_samples.py     # writes examples\output\sample_{english,arabic,mixed,unclear}.pdf
```
The samples are built from canned model replies; they do not read an image or call the API.

## Tests
```powershell
python -m pytest -v                  # whole suite
python -m pytest tests\test_pdf.py -v
```
* Tests use **synthetic** images and a static fake *vision backend*; **no test calls the real API**.
* `tests/test_vision_backend.py` uses the real `google-genai` types/errors with a stub client object (no network) and is skipped (with a reason) if the SDK is missing.
* `tests/test_response_schema.py` and `tests/test_config.py` need no SDK.
* PDF tests that need an Arabic font are skipped with a message if none is installed; install the Noto fonts first to run them on the intended font.
* If packages are missing, pytest stops immediately with the list of packages to install.

## Main functions
| Function | Purpose |
|---|---|
| `analyze_prescription(image)` | image → validated `PrescriptionData` (calls the vision model) |
| `extract_medications(image)` | image → `list[Medication]` (own model call) |
| `validate_prescription(data)` | copy with warnings, language and `requires_verification` |
| `generate_medication_schedule(data)` | patient‑friendly `MedicationSchedule`, no invented times |
| `generate_medication_pdf(data, path, language="auto")` | writes the PDF, returns its `Path` |
| `render_medication_pdf(data)` | same, returns PDF `bytes` |
| `process_prescription(image, pdf_path)` | everything; returns `PrescriptionResult`, never raises by default |

## Error messages you may meet
| Code | Meaning / fix |
|---|---|
| `MISSING_DEPENDENCY` | a package is missing – the message lists the exact `pip` requirement; run `python -m medscript_ai.doctor` |
| `MISSING_API_KEY` | set `GEMINI_API_KEY` (`.env` or environment) |
| `AUTHENTICATION_ERROR` | key invalid/expired/no permission (Gemini reports an invalid key as HTTP 400) – check or recreate it |
| `QUOTA_EXCEEDED` | HTTP 429 or billing required – wait and retry; check limits/billing in Google AI Studio |
| `CONTENT_BLOCKED` | Gemini's safety filter declined the image – not retryable; use a clearer photo or read manually |
| `CONFIGURATION_ERROR` | e.g. unknown model name (`GEMINI_MODEL`), HTTP 400/404 from the API, invalid `.env` number |
| `FONT_NOT_FOUND` | Arabic font missing/unusable – see *Arabic fonts* |
| `NETWORK_ERROR` (incl. timeouts), `VISION_API_ERROR` | retryable service problems |
| `UNEXPECTED_MODEL_RESPONSE` | model reply truncated / empty / not valid JSON – retry |
| image codes (`EMPTY_IMAGE`, `UNSUPPORTED_IMAGE_FORMAT`, `CORRUPTED_IMAGE`, `IMAGE_TOO_LARGE`, `POOR_IMAGE_QUALITY`) | ask the user for another photo |

## Language behaviour
* Every field keeps its original text and script; names are never translated.
* PDF `language="auto"`: all‑English → English PDF; all‑Arabic → Arabic PDF (RTL layout); mixed (or no text) → bilingual headings. Force `"en"`, `"ar"` or `"bilingual"` to match your UI.
* Document language is computed from medication fields and notes (patient/doctor names ignored).
* ReportLab cannot position Arabic diacritics, so marks such as the tanween in “يومياً” are not drawn in the PDF (the stored data keeps them).

## Medical safety
Not a doctor or pharmacist; not clinically validated; accuracy is **not guaranteed**. Safeguards: strict prompt;
code‑level re‑validation; `Not Specified` ≠ `Unclear`; no units/frequency/time/duration invented; uncertain text never printed
as an instruction (`uncertain_reading` is for audit only – never show it to patients); model confidence is a review signal only;
disclaimer in every PDF. These cannot detect a model that *confidently misreads* clear‑looking handwriting, so the PDF always
tells the patient to verify with a pharmacist.

## Known limitations
* Only slight tilt is corrected; 90°/180° rotations rely on EXIF and the vision model.
* Bilingual PDFs are taller (two‑line labels): roughly one medication card per page.
* Gemini models may "think" before answering, so an analysis takes several seconds; `GEMINI_THINKING_LEVEL=low` is faster.
* Only the Gemini provider is implemented (the `VisionBackend` interface allows others).
* **Privacy:** prescriptions are personal health data. Before sending real patient images, read Google's Gemini API terms and data‑use policy for your tier (including whether submitted content may be used to improve Google products).
