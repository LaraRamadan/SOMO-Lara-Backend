# AI Integration Guide (for the Software Engineering team)

You only need to import one package: `medscript_ai`. No server, DB or UI is included.

## 1. Install
```bash
pip install -r /path/to/MedScript_AI/requirements.txt
pip install /path/to/MedScript_AI      # uses pyproject.toml; or just copy the medscript_ai/ folder
```
Alternatively copy the `medscript_ai/` folder into your backend repo or add the project root to `PYTHONPATH`.
Place the Arabic font files in `medscript_ai/pdf/fonts/` (see README → *Arabic fonts*).

## 2. Configure (environment variables)
`GEMINI_API_KEY` is required (create one at https://aistudio.google.com/apikey); `GEMINI_MODEL` selects the Gemini model (default `gemini-3.5-flash-lite`). All others are optional – see `.env.example`. Run `python -m medscript_ai.doctor` after installing: it checks Python, packages, Arabic fonts and the key, and prints the fix for anything missing.
Set them in your deployment's secret store; the component also reads a `.env` file for local work.
Never commit keys. A missing key raises/returns `MISSING_API_KEY`. Prescriptions are personal health data: check Google's Gemini API data-use terms for your tier before sending real images.

## 3. Call it
```python
from medscript_ai import process_prescription

result = process_prescription(
    image,                       # str/Path, bytes, binary file object (e.g. upload.file) or PIL image
    "/data/pdfs/rx_123.pdf",     # where to write the PDF (omit to use MEDSCRIPT_OUTPUT_DIR)
    language="auto",             # "auto" | "en" | "ar" | "bilingual"  (e.g. pass the user's UI language)
)
```
`process_prescription` does **not raise** for expected failures; it returns a `PrescriptionResult`:

| field | meaning |
|---|---|
| `success` | `False` = technical failure → read `error` |
| `needs_verification` | `True` = processed, but something is unclear/missing – show a clear warning in the UI |
| `data` | `PrescriptionData` (patient, medications, warnings, metadata) |
| `schedule` | `MedicationSchedule` – the patient‑friendly structure (same content as the PDF) |
| `pdf_path` | file path of the generated PDF |
| `error` | `{code, message, category, retryable}`; `message` is safe to show users |

JSON for your API: `result.model_dump(mode="json")` or `result.model_dump_json()`.
To return the PDF without touching disk: `render_medication_pdf(result.data, language="auto") -> bytes`.

Step‑by‑step alternative: `analyze_prescription(image)` → `validate_prescription` (already applied) →
`generate_medication_schedule(data)` → `generate_medication_pdf(data, path)`.
Create `PrescriptionAgent(settings=...)` once and reuse it if you want a shared client.

### FastAPI example (in YOUR codebase)
```python
from uuid import uuid4
from fastapi import FastAPI, UploadFile
from medscript_ai import process_prescription
app = FastAPI()

@app.post("/prescriptions")
async def upload(file: UploadFile, lang: str = "auto"):
    result = process_prescription(await file.read(), f"/data/pdfs/{uuid4()}.pdf", language=lang)
    return result.model_dump(mode="json")       # run in a threadpool/worker: the call is blocking (seconds)
```

## 4. Reading the data
Each value is an `ExtractedField`: `original_text`, `language` (`ar|en|mixed|unknown`), `status`.
```python
m = result.data.medications[0]
m.medication_name.original_text      # "Panadol"   (never translated)
m.dose.original_text, m.dose.language  # "حبتين", Language.ARABIC
m.administration_time.status          # not_specified -> nothing was invented
```
Fields: `medication_name, strength, dose, frequency, administration_time, duration, route,
food_instructions, additional_instructions, other_information`.

## 5. Errors vs. unclear prescriptions
| Situation | How it appears |
|---|---|
| Bad upload | `success=False`, codes `EMPTY_IMAGE`, `UNSUPPORTED_IMAGE_FORMAT`, `CORRUPTED_IMAGE`, `IMAGE_TOO_LARGE`, `POOR_IMAGE_QUALITY` (category `input` → ask the user for another photo) |
| Config | `MISSING_DEPENDENCY`, `MISSING_API_KEY`, `AUTHENTICATION_ERROR` (Gemini reports an invalid key as HTTP 400), `FONT_NOT_FOUND`, `CONFIGURATION_ERROR` (category `configuration` → ops problem, not the user's) |
| Service | `NETWORK_ERROR` (incl. timeouts), `QUOTA_EXCEEDED` (HTTP 429; not retryable if billing is required – check `error.retryable`), `VISION_API_ERROR`, `UNEXPECTED_MODEL_RESPONSE` – `retryable=True` → retry with backoff |
| Safety | `CONTENT_BLOCKED` – Gemini's safety filter declined the image; `retryable=False`; ask for a clearer photo or manual reading |
| Output | `PDF_GENERATION_ERROR` |
| **Unclear handwriting** | **`success=True`, `needs_verification=True`**; fields have `status="unclear"`; see `data.warnings` |

With `raise_on_error=True` (or the lower‑level functions) the same conditions raise `MedScriptError` subclasses from `medscript_ai.errors`.

## 6. Missing and unclear fields
* `not_specified` – not written on the prescription (PDF: “Not Specified” / “غير محدد”).
* `unclear` – written but unreadable (PDF: “Unclear – Pharmacist Verification Required” / “غير واضح – يرجى مراجعة الصيدلي”). `original_text` is `null`.
* Show `data.warnings` (each has `message_en`, `message_ar`, `severity`, `medication_number`, `field_name`).
* Do **not** display `uncertain_reading`, and do not fill gaps yourself. Keep the PDF disclaimer.
* `data.metadata.model_confidence` is a review signal only, never proof of accuracy.

## 7. Languages
Arabic, English and mixed input are handled automatically; each field keeps its own language. Pass `language="ar"`/`"en"` to match your UI, or `"bilingual"`. Your UI should render Arabic values right‑to‑left.

## 8. Operational notes
* Temporary Gemini overload (HTTP 503) and timeouts (504) are retried automatically with exponential backoff (max 3 requests per image); if it still fails you get `VISION_API_ERROR`/`NETWORK_ERROR` with `retryable=True` – retry later from your side, ideally with backoff.
* One call = one vision API request (several seconds; the default model thinks adaptively); run it in a worker/thread, not on the event loop.
* The original upload is never modified; `data.metadata.image_sha256` identifies it. Store/delete images per your privacy policy – prescriptions are personal health data.
* Logs contain error codes only, never API keys, images or extracted text.
