"""Bilingual (English / Arabic) fixed texts used by validation, schedule and PDF.

Only *interface wording* lives here. Prescription content is never translated.
"""
from __future__ import annotations

# (english, arabic)
FIELD_LABELS: dict[str, tuple[str, str]] = {
    "medication_name": ("Medication Name", "اسم الدواء"),
    "strength": ("Strength", "التركيز"),
    "dose": ("Dose / Quantity", "الجرعة / الكمية"),
    "frequency": ("Frequency", "عدد مرات الاستخدام"),
    "administration_time": ("Administration Time", "وقت الاستخدام"),
    "duration": ("Duration", "مدة العلاج"),
    "route": ("Route", "طريقة الاستخدام"),
    "food_instructions": ("Food Instructions", "التعليمات المتعلقة بالطعام"),
    "additional_instructions": ("Additional Instructions", "تعليمات إضافية"),
    "other_information": ("Other Information", "معلومات أخرى"),
    "patient_name": ("Patient Name", "اسم المريض"),
    "prescription_date": ("Prescription Date", "تاريخ الوصفة"),
    "doctor_name": ("Doctor", "الطبيب"),
    "general_notes": ("Notes", "ملاحظات"),
    "verification_status": ("Verification Status", "حالة التحقق"),
}

NOT_SPECIFIED = ("Not Specified", "غير محدد")
UNCLEAR = ("Unclear – Pharmacist Verification Required", "غير واضح – يرجى مراجعة الصيدلي")

TEXTS: dict[str, tuple[str, str]] = {
    "title": ("Patient Medication Schedule", "جدول الأدوية للمريض"),
    "report_date": ("Report Date", "تاريخ التقرير"),
    "medication_n": ("Medication {n}", "الدواء رقم {n}"),
    "section_details": ("Report Details", "تفاصيل التقرير"),
    "section_medications": ("Medications", "الأدوية"),
    "section_notes": ("Other Notes on the Prescription", "ملاحظات أخرى على الوصفة"),
    "section_missing": ("Missing or Unclear Information", "معلومات ناقصة أو غير واضحة"),
    "section_verification": ("Verification Notes", "ملاحظات التحقق"),
    "section_disclaimer": ("Medical Disclaimer", "إخلاء مسؤولية طبي"),
    "important_title": ("Important", "هام"),
    "important_body": (
        "Some information below could not be read clearly or is missing. "
        "Please check it with your pharmacist or doctor before taking any medication.",
        "بعض المعلومات أدناه غير واضحة أو ناقصة. "
        "يرجى التأكد منها مع الصيدلي أو الطبيب قبل تناول أي دواء.",
    ),
    "verify_required": ("Pharmacist verification required", "يرجى التحقق من الصيدلي"),
    "please_check": ("Please check", "يرجى التحقق من"),
    "none_flagged": (
        "No fields were marked as missing or unclear. Please still check this report "
        "against your original prescription.",
        "لم يتم تحديد أي حقل على أنه ناقص أو غير واضح. "
        "يرجى مع ذلك مقارنة هذا التقرير بالوصفة الأصلية.",
    ),
    "no_medications": (
        "No medications could be identified in the uploaded image.",
        "لم يتم التعرف على أي أدوية في الصورة المرفوعة.",
    ),
    "note_compare": (
        "Compare this report with your original prescription.",
        "قارن هذا التقرير بالوصفة الأصلية.",
    ),
    "note_not_specified": (
        "“Not Specified” means the information is not written on the prescription. "
        "Nothing has been added or assumed.",
        "عبارة “غير محدد” تعني أن المعلومة غير مكتوبة في الوصفة. لم تتم إضافة أي شيء أو افتراضه.",
    ),
    "note_unclear": (
        "“Unclear” means something is written but could not be read reliably. "
        "Ask a pharmacist to confirm it.",
        "عبارة “غير واضح” تعني أن هناك شيئاً مكتوباً لكن لم يمكن قراءته بشكل موثوق. "
        "اطلب من الصيدلي تأكيده.",
    ),
    "note_original_wording": (
        "Medication names, doses and instructions are shown exactly as read from the "
        "prescription, in their original language.",
        "تظهر أسماء الأدوية والجرعات والتعليمات كما قُرئت من الوصفة تماماً وبلغتها الأصلية.",
    ),
    "page_n_of_m": ("Page {n} of {m}", "صفحة {n} من {m}"),
}

DISCLAIMER_EN = (
    "This report was generated using AI from an uploaded prescription image. It is not a "
    "replacement for the original prescription or professional medical advice. All medication "
    "names, doses, and instructions must be verified by a licensed pharmacist or prescribing "
    "doctor before use."
)
DISCLAIMER_AR = (
    "تم إنشاء هذا التقرير باستخدام الذكاء الاصطناعي بناءً على صورة الوصفة الطبية. لا يُعد هذا "
    "التقرير بديلاً عن الوصفة الأصلية أو استشارة الطبيب أو الصيدلي. يجب التأكد من أسماء الأدوية "
    "والجرعات وتعليمات الاستخدام مع الصيدلي أو الطبيب قبل تناول أي دواء."
)

#: image-quality issue code -> (english, arabic)
QUALITY_MESSAGES: dict[str, tuple[str, str]] = {
    "LOW_RESOLUTION": (
        "The image has a low resolution, so some writing may have been misread.",
        "دقة الصورة منخفضة، لذلك قد تكون بعض الكتابة قد قُرئت بشكل خاطئ.",
    ),
    "BLURRY": (
        "The image looks blurry, so some writing may have been misread.",
        "الصورة تبدو غير حادة، لذلك قد تكون بعض الكتابة قد قُرئت بشكل خاطئ.",
    ),
    "LOW_CONTRAST": (
        "The writing has low contrast against the paper.",
        "تباين الكتابة مع الورق ضعيف.",
    ),
    "DARK": (
        "The image is very dark.",
        "الصورة مظلمة جداً.",
    ),
}


def label(key: str, lang: str) -> str:
    """Return a field label in ``'en'`` or ``'ar'``."""
    en, ar = FIELD_LABELS[key]
    return ar if lang == "ar" else en


def text(key: str, lang: str, **fmt: object) -> str:
    en, ar = TEXTS[key]
    return (ar if lang == "ar" else en).format(**fmt)
