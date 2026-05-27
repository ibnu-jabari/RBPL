"""
PBI-028 — Testing & bug fixing keseluruhan sistem
Sprint 5: Laporan & Arsip (PB-05)

Unit test mencakup:
  - PBI-023: Validasi Pembayaran (Sprint 4)
  - PBI-024: Dashboard Laporan
  - PBI-025: Filter & Pencarian Transaksi
  - PBI-027: Arsip Laporan

Jalankan: python -m pytest pbi_028_testing.py -v
      atau: python pbi_028_testing.py
"""

import os
import sys
import shutil
import tempfile
import unittest
from datetime import date

# ── Import modul yang diuji ───────────────────────────────────────────────────
sys.path.insert(0, os.path.dirname(__file__))

# PBI-023
from pbi_023_validasi_pembayaran import (
    ValidasiPembayaranService, Pembayaran,
    StatusValidasi, StatusPembayaran
)

# PBI-024
from pbi_024_dashboard_laporan import (
    DashboardLaporanService, TransaksiKeuangan as TrxDashboard
)

# PBI-025
from pbi_025_filter_pencarian import (
    PencarianTransaksiService,
    TransaksiKeuangan as TrxFilter,
    FilterTransaksi
)

# PBI-027
from pbi_027_arsip_laporan import (
    ArsipLaporanService, FormatLaporan
)


# ─────────────────────────────────────────────────────────────────────────────
# Helper: buat DB pembayaran dummy
# ─────────────────────────────────────────────────────────────────────────────

def buat_db_pembayaran():
    return {
        "PAY-001": Pembayaran("PAY-001", "ORD-001", StatusPembayaran.DP,
                              5_000_000, "bukti1.jpg",
                              bukti_kesepakatan="kes1.pdf", total_harga=12_000_000),
        "PAY-002": Pembayaran("PAY-002", "ORD-001", StatusPembayaran.PELUNASAN,
                              7_000_000, "bukti2.jpg", total_harga=12_000_000),
        "PAY-003": Pembayaran("PAY-003", "ORD-002", StatusPembayaran.DP,
                              2_000_000, "bukti3.jpg", total_harga=8_000_000),
    }

AKUNTAN = {"id": "U003", "nama": "Budi", "role": "Akuntan"}
ADMIN   = {"id": "U001", "nama": "Andi", "role": "Admin"}


# ─────────────────────────────────────────────────────────────────────────────
# Tests: PBI-023 Validasi Pembayaran
# ─────────────────────────────────────────────────────────────────────────────

class TestValidasiPembayaran(unittest.TestCase):

    def setUp(self):
        self.db  = buat_db_pembayaran()
        self.svc = ValidasiPembayaranService(self.db)

    def test_akuntan_dapat_validasi(self):
        p = self.svc.validasi(AKUNTAN, "PAY-001", StatusValidasi.DP_VALID)
        self.assertEqual(p.status_validasi, StatusValidasi.DP_VALID)
        self.assertEqual(p.divalidasi_oleh, AKUNTAN["id"])

    def test_admin_tidak_bisa_validasi(self):
        with self.assertRaises(PermissionError):
            self.svc.validasi(ADMIN, "PAY-001", StatusValidasi.VALID)

    def test_tidak_valid_wajib_catatan(self):
        with self.assertRaises(ValueError):
            self.svc.validasi(AKUNTAN, "PAY-003", StatusValidasi.TIDAK_VALID)

    def test_tidak_valid_dengan_catatan_berhasil(self):
        p = self.svc.validasi(AKUNTAN, "PAY-003", StatusValidasi.TIDAK_VALID,
                              catatan="Nominal kurang.")
        self.assertEqual(p.status_validasi, StatusValidasi.TIDAK_VALID)
        self.assertEqual(p.catatan_akuntan, "Nominal kurang.")

    def test_tidak_bisa_validasi_ulang_tanpa_override(self):
        self.svc.validasi(AKUNTAN, "PAY-001", StatusValidasi.VALID)
        with self.assertRaises(ValueError):
            self.svc.validasi(AKUNTAN, "PAY-001", StatusValidasi.TIDAK_VALID)

    def test_override_validasi_berhasil(self):
        self.svc.validasi(AKUNTAN, "PAY-001", StatusValidasi.VALID)
        p = self.svc.validasi(AKUNTAN, "PAY-001", StatusValidasi.TIDAK_VALID,
                              catatan="Koreksi.", override=True)
        self.assertEqual(p.status_validasi, StatusValidasi.TIDAK_VALID)

    def test_dp_nominal_full_diupgrade_ke_valid(self):
        # PAY-001: nominal 5jt dari total 12jt → DP Valid
        p = self.svc.validasi(AKUNTAN, "PAY-001", StatusValidasi.DP_VALID)
        self.assertEqual(p.status_validasi, StatusValidasi.DP_VALID)

    def test_get_daftar_pending(self):
        pending = self.svc.get_daftar_pending()
        self.assertEqual(len(pending), 3)
        self.svc.validasi(AKUNTAN, "PAY-001", StatusValidasi.VALID)
        pending_after = self.svc.get_daftar_pending()
        self.assertEqual(len(pending_after), 2)

    def test_ringkasan_validasi(self):
        self.svc.validasi(AKUNTAN, "PAY-001", StatusValidasi.DP_VALID)
        self.svc.validasi(AKUNTAN, "PAY-002", StatusValidasi.VALID)
        r = self.svc.ringkasan_validasi("ORD-001")
        self.assertEqual(r["total_nominal"], 12_000_000)
        self.assertEqual(r["total_valid"],   12_000_000)
        self.assertEqual(r["sisa_belum_valid"], 0)

    def test_id_tidak_ada(self):
        with self.assertRaises(ValueError):
            self.svc.validasi(AKUNTAN, "PAY-999", StatusValidasi.VALID)


# ─────────────────────────────────────────────────────────────────────────────
# Tests: PBI-024 Dashboard Laporan
# ─────────────────────────────────────────────────────────────────────────────

def buat_db_transaksi():
    return [
        TrxDashboard("T001","ORD-001","Pak Hendra","DP",       5_000_000,"DP Valid",  date(2025,4,3)),
        TrxDashboard("T002","ORD-001","Pak Hendra","Pelunasan",7_000_000,"Valid",      date(2025,4,20)),
        TrxDashboard("T003","ORD-002","Bu Sari",   "DP",       3_000_000,"DP Valid",  date(2025,4,10)),
        TrxDashboard("T004","ORD-003","Pak Doni",  "DP",       4_500_000,"DP Valid",  date(2025,5,2)),
        TrxDashboard("T005","ORD-003","Pak Doni",  "Pelunasan",6_500_000,"Valid",      date(2025,5,18)),
        TrxDashboard("T006","ORD-004","Bu Rina",   "DP",       2_000_000,"Tidak Valid",date(2025,5,5)),
    ]


class TestDashboardLaporan(unittest.TestCase):

    def setUp(self):
        self.svc = DashboardLaporanService(buat_db_transaksi())

    def test_ringkasan_april(self):
        r = self.svc.ringkasan_periode(date(2025, 4, 1), date(2025, 4, 30))
        self.assertEqual(r.total_pemasukan, 15_000_000)  # T001+T002+T003 valid
        self.assertEqual(r.total_dp,         8_000_000)  # T001(5jt) + T003(3jt)
        self.assertEqual(r.total_pelunasan,  7_000_000)
        self.assertEqual(r.jumlah_transaksi, 3)

    def test_filter_tidak_valid_dikecualikan(self):
        r = self.svc.ringkasan_periode(date(2025, 5, 1), date(2025, 5, 31),
                                       hanya_valid=True)
        # T006 Tidak Valid harus dikecualikan
        self.assertNotIn(2_000_000, [t.nominal for t in r.transaksi])

    def test_include_tidak_valid(self):
        r = self.svc.ringkasan_periode(date(2025, 5, 1), date(2025, 5, 31),
                                       hanya_valid=False)
        self.assertEqual(r.jumlah_transaksi, 3)  # T004, T005, T006

    def test_statistik_per_pelanggan(self):
        stats = self.svc.statistik_per_pelanggan(date(2025, 4, 1), date(2025, 4, 30))
        nama  = [s["nama_pelanggan"] for s in stats]
        self.assertIn("Pak Hendra", nama)
        self.assertIn("Bu Sari", nama)
        hendra = next(s for s in stats if s["nama_pelanggan"] == "Pak Hendra")
        self.assertEqual(hendra["total"], 12_000_000)

    def test_top_pesanan(self):
        tops = self.svc.top_pesanan(date(2025, 4, 1), date(2025, 5, 31), n=2)
        self.assertEqual(len(tops), 2)
        self.assertEqual(tops[0]["id_pesanan"], "ORD-001")  # 12jt tertinggi


# ─────────────────────────────────────────────────────────────────────────────
# Tests: PBI-025 Filter & Pencarian
# ─────────────────────────────────────────────────────────────────────────────

def buat_db_filter():
    return [
        TrxFilter("T001","ORD-001","Pak Hendra","DP",       5_000_000,"DP Valid",  date(2025,4,3)),
        TrxFilter("T002","ORD-001","Pak Hendra","Pelunasan",7_000_000,"Valid",      date(2025,4,20)),
        TrxFilter("T003","ORD-002","Bu Sari",   "DP",       3_000_000,"DP Valid",  date(2025,4,10)),
        TrxFilter("T004","ORD-003","Pak Doni",  "DP",       4_500_000,"DP Valid",  date(2025,5,2)),
        TrxFilter("T005","ORD-003","Pak Doni",  "Pelunasan",6_500_000,"Valid",      date(2025,5,18)),
        TrxFilter("T006","ORD-004","Bu Rina",   "DP",       2_000_000,"Tidak Valid",date(2025,5,5)),
    ]


class TestFilterPencarian(unittest.TestCase):

    def setUp(self):
        self.svc = PencarianTransaksiService(buat_db_filter())

    def test_tanpa_filter_semua_muncul(self):
        h = self.svc.cari(FilterTransaksi())
        self.assertEqual(h.total_ditemukan, 6)

    def test_filter_tanggal(self):
        h = self.svc.cari(FilterTransaksi(
            tanggal_mulai=date(2025, 4, 1),
            tanggal_selesai=date(2025, 4, 30)
        ))
        self.assertEqual(h.total_ditemukan, 3)

    def test_filter_nama_pelanggan_substring(self):
        h = self.svc.cari(FilterTransaksi(nama_pelanggan="sari"))
        self.assertEqual(h.total_ditemukan, 1)
        self.assertEqual(h.data[0].nama_pelanggan, "Bu Sari")

    def test_filter_status(self):
        h = self.svc.cari(FilterTransaksi(
            status_validasi=["DP Valid"]
        ))
        ids = [t.id for t in h.data]
        self.assertIn("T001", ids)
        self.assertNotIn("T002", ids)

    def test_filter_jenis_pelunasan(self):
        h = self.svc.cari(FilterTransaksi(jenis="Pelunasan"))
        self.assertEqual(h.total_ditemukan, 2)

    def test_filter_nominal_range(self):
        h = self.svc.cari(FilterTransaksi(
            nominal_min=4_000_000, nominal_max=7_000_000
        ))
        for t in h.data:
            self.assertGreaterEqual(t.nominal, 4_000_000)
            self.assertLessEqual(t.nominal, 7_000_000)

    def test_sort_nominal_desc(self):
        h = self.svc.cari(FilterTransaksi(), sort_by="nominal", sort_asc=False)
        nominals = [t.nominal for t in h.data]
        self.assertEqual(nominals, sorted(nominals, reverse=True))

    def test_paginasi(self):
        h_p1 = self.svc.cari(FilterTransaksi(), halaman=1, per_halaman=2)
        h_p2 = self.svc.cari(FilterTransaksi(), halaman=2, per_halaman=2)
        self.assertEqual(len(h_p1.data), 2)
        self.assertEqual(h_p1.total_halaman, 3)
        ids_p1 = {t.id for t in h_p1.data}
        ids_p2 = {t.id for t in h_p2.data}
        self.assertTrue(ids_p1.isdisjoint(ids_p2))

    def test_filter_kombinasi(self):
        h = self.svc.cari(FilterTransaksi(
            tanggal_mulai=date(2025, 5, 1),
            tanggal_selesai=date(2025, 5, 31),
            jenis="DP",
            status_validasi=["DP Valid"],
        ))
        self.assertEqual(h.total_ditemukan, 1)
        self.assertEqual(h.data[0].id, "T004")


# ─────────────────────────────────────────────────────────────────────────────
# Tests: PBI-027 Arsip Laporan
# ─────────────────────────────────────────────────────────────────────────────

class TestArsipLaporan(unittest.TestCase):

    def setUp(self):
        self.tmpdir = tempfile.mkdtemp(prefix="rkpl_test_")
        self.svc    = ArsipLaporanService(self.tmpdir)
        # Dummy file
        self.dummy  = tempfile.NamedTemporaryFile(suffix=".pdf", delete=False)
        self.dummy.write(b"%PDF-dummy")
        self.dummy.close()

    def tearDown(self):
        shutil.rmtree(self.tmpdir, ignore_errors=True)
        os.unlink(self.dummy.name)

    def _simpan(self, **kw):
        return self.svc.simpan(
            self.dummy.name,
            date(2025, 4, 1), date(2025, 4, 30),
            FormatLaporan.PDF,
            dibuat_oleh="Budi",
            **kw,
        )

    def test_simpan_berhasil(self):
        m = self._simpan()
        self.assertTrue(m.id_arsip.startswith("ARS-"))
        self.assertTrue(os.path.exists(m.path_file))

    def test_metadata_tersimpan(self):
        m  = self._simpan(keterangan="Test April")
        detail = self.svc.detail(m.id_arsip)
        self.assertEqual(detail["keterangan"], "Test April")
        self.assertEqual(detail["dibuat_oleh"], "Budi")

    def test_daftar_mengembalikan_arsip(self):
        self._simpan()
        self._simpan()
        daftar = self.svc.daftar()
        self.assertEqual(len(daftar), 2)

    def test_filter_tahun(self):
        self._simpan()
        daftar = self.svc.daftar(tahun=2025)
        self.assertEqual(len(daftar), 1)
        daftar_2024 = self.svc.daftar(tahun=2024)
        self.assertEqual(len(daftar_2024), 0)

    def test_hapus_soft_delete(self):
        m = self._simpan()
        self.svc.hapus(m.id_arsip, dihapus_oleh="Admin")
        daftar = self.svc.daftar()
        self.assertEqual(len(daftar), 0)
        # File fisik masih ada
        self.assertTrue(os.path.exists(m.path_file))

    def test_detail_setelah_hapus_error(self):
        m = self._simpan()
        self.svc.hapus(m.id_arsip, "Admin")
        with self.assertRaises(KeyError):
            self.svc.detail(m.id_arsip)

    def test_file_sumber_tidak_ada(self):
        with self.assertRaises(FileNotFoundError):
            self.svc.simpan(
                "/tidak/ada/file.pdf",
                date(2025, 4, 1), date(2025, 4, 30),
                FormatLaporan.PDF, "Budi"
            )

    def test_statistik(self):
        self._simpan()
        self._simpan()
        stat = self.svc.statistik()
        self.assertEqual(stat["total_arsip"], 2)
        self.assertEqual(stat["total_pdf"], 2)


# ─────────────────────────────────────────────────────────────────────────────
# Runner
# ─────────────────────────────────────────────────────────────────────────────

if __name__ == "__main__":
    loader  = unittest.TestLoader()
    suite   = unittest.TestSuite()

    for cls in [
        TestValidasiPembayaran,
        TestDashboardLaporan,
        TestFilterPencarian,
        TestArsipLaporan,
    ]:
        suite.addTests(loader.loadTestsFromTestCase(cls))

    runner = unittest.TextTestRunner(verbosity=2)
    result = runner.run(suite)
    sys.exit(0 if result.wasSuccessful() else 1)