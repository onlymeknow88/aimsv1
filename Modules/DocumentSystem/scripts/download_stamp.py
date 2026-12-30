import sys
import fitz  # PyMuPDF


def add_timestamp_footer(page, text):
    """
    Cetak teks informasi unduh (Date & Jam) pada footer kanan-bawah halaman PDF.
    Gunakan derotation_matrix agar posisi presisi pada orientasi portrait, landscape, maupun rotasi 90 derajat.
    """
    rect = page.rect
    dest_rect = fitz.Rect(36, rect.height - 25, rect.width - 36, rect.height - 10)
    derot_rect = dest_rect * page.derotation_matrix
    page.insert_textbox(
        derot_rect,
        text,
        fontsize=8,
        fontname="helv",
        color=(0.35, 0.35, 0.35),
        align=fitz.TEXT_ALIGN_RIGHT,
        rotate=page.rotation,
    )


def main():
    if len(sys.argv) < 4:
        print("Usage: download_stamp.py <input_pdf> <output_pdf> <timestamp_text>")
        sys.exit(1)

    input_pdf = sys.argv[1]
    output_pdf = sys.argv[2]
    timestamp_text = sys.argv[3]

    try:
        doc = fitz.open(input_pdf)
    except Exception as e:
        print(f"Error opening source PDF: {e}")
        sys.exit(1)

    for page in doc:
        add_timestamp_footer(page, timestamp_text)

    try:
        doc.save(output_pdf)
        doc.close()
        print("Success")
    except Exception as e:
        print(f"Error saving output PDF: {e}")
        sys.exit(1)


if __name__ == "__main__":
    main()
