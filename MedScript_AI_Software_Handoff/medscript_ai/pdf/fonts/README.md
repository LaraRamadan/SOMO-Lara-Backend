# Arabic fonts for the PDF generator

Arabic and mixed-language PDFs need an embedded Unicode font that contains the Arabic
**presentation forms**. This project is built and tested around **Noto Naskh Arabic**.
English-only PDFs do not need these files.

## Files to place in THIS folder
Required (static TrueType, not "variable" fonts):

    NotoNaskhArabic-Regular.ttf
    NotoNaskhArabic-Bold.ttf

Optional (nicer Latin letters next to Arabic): `NotoSans-Regular.ttf`, `NotoSans-Bold.ttf`.
Alternative Arabic family: `NotoSansArabic-Regular.ttf` + `NotoSansArabic-Bold.ttf`.
Also keep the `OFL.txt` licence file that comes with the download next to the fonts.

## Where to download
* Google Fonts: <https://fonts.google.com/noto/specimen/Noto+Naskh+Arabic> -> "Get font" / "Download all".
  If the ZIP contains a `static` folder, use the files from it; the variable `[wght]` font will not work.
* Source project: <https://github.com/notofonts/arabic>

## Windows quick steps (PowerShell, from the project folder)
    Expand-Archive "$HOME\Downloads\Noto_Naskh_Arabic.zip" -DestinationPath "$env:TEMP\noto"
    Get-ChildItem "$env:TEMP\noto" -Recurse -Filter "NotoNaskhArabic-*.ttf"   # find the static files
    Copy-Item "$env:TEMP\noto\static\NotoNaskhArabic-Regular.ttf" .\medscript_ai\pdf\fonts\
    Copy-Item "$env:TEMP\noto\static\NotoNaskhArabic-Bold.ttf"    .\medscript_ai\pdf\fonts\
    Copy-Item "$env:TEMP\noto\OFL.txt" .\medscript_ai\pdf\fonts\
(Adjust the paths to whatever the first two commands show.) To keep fonts elsewhere, set
`MEDSCRIPT_FONT_DIR` to that folder.

## Verify
    python -m medscript_ai.doctor
should print `[OK  ] Arabic font  NotoNaskhArabic-Regular.ttf`.

## Licence
Noto fonts are licensed under the **SIL Open Font License, Version 1.1**
(<https://openfontlicense.org>). See `FONT_LICENSE_NOTICE.md`.
