"""
PBI-026 — Implementasi fitur generate & ekspor laporan ke PDF / Excel
Sprint 5: Laporan & Arsip (PB-05)

Dependencies: reportlab, openpyxl
    pip install reportlab openpyxl --break-system-packages
"""

import os
from datetime import date, datetime
from dataclasses import dataclass

# ──────────────────────────────────────────────────────────────────────────────
# Model (sama dengan PBI-024 / PBI-025)
# ──────────────────────────────────────────────────────────────────────────────

@dataclass
class TransaksiKeuangan:
    id: str
    id_pesanan: str
    nama_pelanggan: str
    jenis: str
    nominal: float
    status_validasi: str
    tanggal: date


# ──────────────────────────────────────────────────────────────────────────────
# PDF Exporter
# ──────────────────────────────────────────────────────────────────────────────

class LaporanPDFExporter:
    """Generate laporan keuangan periode ke file PDF menggunakan ReportLab."""

    def __init__(self, output_dir: str = "."):
        self.output_dir = output_dir

    def export(
        self,
        transaksi: list[TransaksiKeuangan],
        mulai: date,
        selesai: date,
        diekspor_oleh: str = "Sistem",
    ) -> str:
        from reportlab.lib.pagesizes import A4
        from reportlab.lib import colors
        from reportlab.lib.units import cm
        from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
        from reportlab.lib.enums import TA_CENTER, TA_LEFT
        from reportlab.platypus import (
            SimpleDocTemplate, Paragraph, Spacer, Table,
            TableStyle, HRFlowable
        )

        NAVY  = colors.HexColor("#1A3C6E")
        BLUE  = colors.HexColor("#2E6DAD")
        ALT   = colors.HexColor("#EEF4FB")
        WHITE = colors.white
        BORD  = colors.HexColor("#C5D6E8")

        fname = (
            f"Laporan_Keuangan_"
            f"{mulai.strftime('%Y%m%d')}_"
            f"{selesai.strftime('%Y%m%d')}.pdf"
        )
        fpath = os.path.join(self.output_dir, fname)

        doc = SimpleDocTemplate(
            fpath, pagesize=A4,
            leftMargin=2*cm, rightMargin=2*cm,
            topMargin=2*cm, bottomMargin=2*cm,
        )

        styles = getSampleStyleSheet()
        S = lambda n, **kw: ParagraphStyle(n, **kw)

        story = []

        # Header
        story.append(Paragraph(
            "LAPORAN KEUANGAN",
            S("H", fontSize=18, fontName="Helvetica-Bold",
              textColor=NAVY, alignment=TA_CENTER, spaceAfter=4)
        ))
        story.append(Paragraph(
            "UMKM Exterior dan Interior Bapak R",
            S("Sub", fontSize=11, fontName="Helvetica",
              textColor=BLUE, alignment=TA_CENTER, spaceAfter=4)
        ))
        story.append(Paragraph(
            f"Periode: {mulai.strftime('%d %B %Y')} — {selesai.strftime('%d %B %Y')}",
            S("Per", fontSize=10, fontName="Helvetica",
              textColor=colors.HexColor("#555"), alignment=TA_CENTER, spaceAfter=2)
        ))
        story.append(HRFlowable(width="100%", thickness=1.5, color=NAVY, spaceAfter=10))

        # Ringkasan
        valid_set = {"Valid", "DP Valid"}
        trx_valid = [t for t in transaksi if t.status_validasi in valid_set]
        total     = sum(t.nominal for t in trx_valid)
        total_dp  = sum(t.nominal for t in trx_valid if t.jenis == "DP")
        total_lns = sum(t.nominal for t in trx_valid if t.jenis == "Pelunasan")

        summary_data = [
            [Paragraph("<b>Keterangan</b>",
                       S("SH", fontSize=9, fontName="Helvetica-Bold",
                         textColor=WHITE, alignment=TA_CENTER)),
             Paragraph("<b>Nilai</b>",
                       S("SH2", fontSize=9, fontName="Helvetica-Bold",
                         textColor=WHITE, alignment=TA_CENTER))],
            ["Total Pemasukan (Valid)",   f"Rp {total:,.0f}"],
            ["  ├─ DP",                  f"Rp {total_dp:,.0f}"],
            ["  └─ Pelunasan",           f"Rp {total_lns:,.0f}"],
            ["Jumlah Transaksi Valid",    str(len(trx_valid))],
            ["Jumlah Seluruh Transaksi", str(len(transaksi))],
        ]
        ts_sum = TableStyle([
            ("BACKGROUND", (0,0), (-1,0), NAVY),
            ("ROWBACKGROUNDS", (0,1), (-1,-1), [ALT, WHITE]*5),
            ("GRID", (0,0), (-1,-1), 0.4, BORD),
            ("FONTNAME", (0,1), (-1,-1), "Helvetica"),
            ("FONTSIZE", (0,1), (-1,-1), 9),
            ("TOPPADDING", (0,0), (-1,-1), 5),
            ("BOTTOMPADDING", (0,0), (-1,-1), 5),
            ("LEFTPADDING", (0,0), (-1,-1), 8),
        ])
        t_sum = Table(summary_data, colWidths=[9*cm, 7.5*cm])
        t_sum.setStyle(ts_sum)
        story.append(t_sum)
        story.append(Spacer(1, 12))

        # Tabel detail
        story.append(Paragraph(
            "Detail Transaksi",
            S("DH", fontSize=12, fontName="Helvetica-Bold",
              textColor=NAVY, spaceBefore=4, spaceAfter=6)
        ))

        TD = S("TD", fontSize=8, fontName="Helvetica",
               textColor=colors.HexColor("#1A1A1A"), alignment=TA_LEFT)
        TH = S("TH", fontSize=8, fontName="Helvetica-Bold",
               textColor=WHITE, alignment=TA_CENTER)

        detail_data = [[
            Paragraph(h, TH)
            for h in ["No", "ID Trx", "Pesanan", "Pelanggan",
                      "Jenis", "Nominal", "Status", "Tanggal"]
        ]]
        for i, t in enumerate(sorted(transaksi, key=lambda x: x.tanggal), 1):
            detail_data.append([
                Paragraph(str(i), TD),
                Paragraph(t.id, TD),
                Paragraph(t.id_pesanan, TD),
                Paragraph(t.nama_pelanggan, TD),
                Paragraph(t.jenis, TD),
                Paragraph(f"Rp {t.nominal:,.0f}", TD),
                Paragraph(t.status_validasi, TD),
                Paragraph(t.tanggal.strftime("%d/%m/%Y"), TD),
            ])

        ts_det = TableStyle([
            ("BACKGROUND", (0,0), (-1,0), NAVY),
            ("ROWBACKGROUNDS", (0,1), (-1,-1), [ALT, WHITE]*100),
            ("GRID", (0,0), (-1,-1), 0.3, BORD),
            ("VALIGN", (0,0), (-1,-1), "MIDDLE"),
            ("TOPPADDING", (0,0), (-1,-1), 4),
            ("BOTTOMPADDING", (0,0), (-1,-1), 4),
            ("LEFTPADDING", (0,0), (-1,-1), 4),
        ])
        t_det = Table(
            detail_data,
            colWidths=[0.7*cm, 1.5*cm, 2*cm, 3*cm,
                       1.8*cm, 2.8*cm, 2*cm, 2.5*cm]
        )
        t_det.setStyle(ts_det)
        story.append(t_det)

        # Footer info
        story.append(Spacer(1, 14))
        story.append(HRFlowable(width="100%", thickness=0.5,
                                color=BORD, spaceAfter=4))
        story.append(Paragraph(
            f"Diekspor oleh: {diekspor_oleh}  |  "
            f"Dicetak pada: {datetime.now().strftime('%d %B %Y %H:%M')}",
            S("Foot", fontSize=8, fontName="Helvetica-Oblique",
              textColor=colors.HexColor("#888"), alignment=TA_CENTER)
        ))

        def footer(canvas, doc):
            canvas.setFont("Helvetica", 7)
            canvas.setFillColor(colors.HexColor("#888"))
            canvas.drawRightString(
                A4[0] - 2*cm, 1.2*cm, f"Halaman {doc.page}"
            )

        doc.build(story, onFirstPage=footer, onLaterPages=footer)
        return fpath


# ──────────────────────────────────────────────────────────────────────────────
# Excel Exporter
# ──────────────────────────────────────────────────────────────────────────────

class LaporanExcelExporter:
    """Generate laporan keuangan periode ke file Excel menggunakan openpyxl."""

    def __init__(self, output_dir: str = "."):
        self.output_dir = output_dir

    def export(
        self,
        transaksi: list[TransaksiKeuangan],
        mulai: date,
        selesai: date,
        diekspor_oleh: str = "Sistem",
    ) -> str:
        from openpyxl import Workbook
        from openpyxl.styles import (
            Font, PatternFill, Alignment, Border, Side, numbers
        )
        from openpyxl.utils import get_column_letter

        NAVY_HEX  = "1A3C6E"
        BLUE_HEX  = "2E6DAD"
        ALT_HEX   = "EEF4FB"
        DONE_HEX  = "D6EDDA"
        WARN_HEX  = "FFF3CD"
        ERR_HEX   = "F8D7DA"

        fname = (
            f"Laporan_Keuangan_"
            f"{mulai.strftime('%Y%m%d')}_"
            f"{selesai.strftime('%Y%m%d')}.xlsx"
        )
        fpath = os.path.join(self.output_dir, fname)

        wb = Workbook()

        # ── Sheet 1: Ringkasan ─────────────────────────────────────────────
        ws1 = wb.active
        ws1.title = "Ringkasan"

        def hdr_font(bold=True, size=11, color="FFFFFF"):
            return Font(name="Calibri", bold=bold, size=size, color=color)

        def cell_font(bold=False, size=10):
            return Font(name="Calibri", bold=bold, size=size)

        def fill(hex_color):
            return PatternFill("solid", fgColor=hex_color)

        def border_thin():
            s = Side(style="thin", color="C5D6E8")
            return Border(left=s, right=s, top=s, bottom=s)

        # Title
        ws1.merge_cells("A1:D1")
        ws1["A1"] = "LAPORAN KEUANGAN — UMKM Exterior dan Interior Bapak R"
        ws1["A1"].font = hdr_font(size=13, color=NAVY_HEX)
        ws1["A1"].alignment = Alignment(horizontal="center", vertical="center")
        ws1.row_dimensions[1].height = 28

        ws1.merge_cells("A2:D2")
        ws1["A2"] = (
            f"Periode: {mulai.strftime('%d %B %Y')} — {selesai.strftime('%d %B %Y')}"
            f"  |  Diekspor: {datetime.now().strftime('%d/%m/%Y %H:%M')}"
            f"  |  Oleh: {diekspor_oleh}"
        )
        ws1["A2"].font = Font(name="Calibri", size=9, italic=True, color="555555")
        ws1["A2"].alignment = Alignment(horizontal="center")

        valid_set = {"Valid", "DP Valid"}
        trx_valid = [t for t in transaksi if t.status_validasi in valid_set]
        total     = sum(t.nominal for t in trx_valid)
        total_dp  = sum(t.nominal for t in trx_valid if t.jenis == "DP")
        total_lns = sum(t.nominal for t in trx_valid if t.jenis == "Pelunasan")

        summary = [
            ("Total Pemasukan (Tervalidasi)", total),
            ("  DP", total_dp),
            ("  Pelunasan", total_lns),
            ("Jumlah Transaksi Valid", len(trx_valid)),
            ("Jumlah Seluruh Transaksi", len(transaksi)),
        ]

        row = 4
        for label, value in summary:
            ws1.cell(row=row, column=1, value=label).font = cell_font(bold=True)
            c = ws1.cell(row=row, column=2, value=value)
            c.font = cell_font()
            if isinstance(value, float):
                c.number_format = '#,##0'
            c.border = border_thin()
            ws1.cell(row=row, column=1).border = border_thin()
            if row % 2 == 0:
                ws1.cell(row=row, column=1).fill = fill(ALT_HEX)
                ws1.cell(row=row, column=2).fill = fill(ALT_HEX)
            row += 1

        ws1.column_dimensions["A"].width = 36
        ws1.column_dimensions["B"].width = 20

        # ── Sheet 2: Detail Transaksi ──────────────────────────────────────
        ws2 = wb.create_sheet("Detail Transaksi")

        headers = ["No", "ID Transaksi", "ID Pesanan", "Nama Pelanggan",
                   "Jenis", "Nominal (Rp)", "Status Validasi", "Tanggal"]
        col_w   = [5,    14,              12,            20,
                   12,   18,              16,             14]

        for col, (h, w) in enumerate(zip(headers, col_w), 1):
            c = ws2.cell(row=1, column=col, value=h)
            c.font      = hdr_font()
            c.fill      = fill(NAVY_HEX)
            c.alignment = Alignment(horizontal="center", vertical="center")
            c.border    = border_thin()
            ws2.column_dimensions[get_column_letter(col)].width = w
        ws2.row_dimensions[1].height = 22

        STATUS_FILL = {
            "Valid":       DONE_HEX,
            "DP Valid":    DONE_HEX,
            "Pending":     WARN_HEX,
            "Tidak Valid": ERR_HEX,
        }

        for i, t in enumerate(sorted(transaksi, key=lambda x: x.tanggal), 1):
            row_data = [
                i, t.id, t.id_pesanan, t.nama_pelanggan,
                t.jenis, t.nominal, t.status_validasi,
                t.tanggal.strftime("%d/%m/%Y")
            ]
            bg = ALT_HEX if i % 2 == 0 else "FFFFFF"
            for col, val in enumerate(row_data, 1):
                c = ws2.cell(row=i + 1, column=col, value=val)
                c.font      = cell_font()
                c.border    = border_thin()
                c.alignment = Alignment(
                    horizontal="center" if col in {1, 5, 7, 8} else "left",
                    vertical="center"
                )
                # Status column highlight
                if col == 7:
                    c.fill = fill(STATUS_FILL.get(t.status_validasi, bg))
                else:
                    c.fill = fill(bg)
                if col == 6:
                    c.number_format = '#,##0'

        # Auto-filter
        ws2.auto_filter.ref = f"A1:H{len(transaksi)+1}"
        ws2.freeze_panes    = "A2"

        wb.save(fpath)
        return fpath


# ──────────────────────────────────────────────────────────────────────────────
# Demo
# ──────────────────────────────────────────────────────────────────────────────

if __name__ == "__main__":
    db = [
        TransaksiKeuangan("T001", "ORD-001", "Pak Hendra", "DP",        5_000_000, "DP Valid",    date(2025, 4, 3)),
        TransaksiKeuangan("T002", "ORD-001", "Pak Hendra", "Pelunasan", 7_000_000, "Valid",        date(2025, 4, 20)),
        TransaksiKeuangan("T003", "ORD-002", "Bu Sari",    "DP",        3_000_000, "DP Valid",    date(2025, 4, 10)),
        TransaksiKeuangan("T004", "ORD-003", "Pak Doni",   "DP",        4_500_000, "DP Valid",    date(2025, 5, 2)),
        TransaksiKeuangan("T005", "ORD-003", "Pak Doni",   "Pelunasan", 6_500_000, "Valid",        date(2025, 5, 18)),
        TransaksiKeuangan("T006", "ORD-004", "Bu Rina",    "DP",        2_000_000, "Tidak Valid", date(2025, 5, 5)),
        TransaksiKeuangan("T007", "ORD-005", "Pak Joko",   "DP",        8_000_000, "DP Valid",    date(2025, 5, 25)),
        TransaksiKeuangan("T008", "ORD-006", "Bu Sari",    "Pelunasan", 5_500_000, "Valid",        date(2025, 5, 28)),
    ]

    mulai   = date(2025, 4, 1)
    selesai = date(2025, 5, 31)
    output  = "/tmp"

    print("Generating PDF...")
    pdf_exp = LaporanPDFExporter(output)
    pdf_path = pdf_exp.export(db, mulai, selesai, diekspor_oleh="Budi (Akuntan)")
    print(f"  → {pdf_path}")

    print("Generating Excel...")
    xl_exp = LaporanExcelExporter(output)
    xl_path = xl_exp.export(db, mulai, selesai, diekspor_oleh="Budi (Akuntan)")
    print(f"  → {xl_path}")