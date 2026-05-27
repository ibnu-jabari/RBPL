"""
PBI-025 — Implementasi filter & pencarian transaksi
Sprint 5: Laporan & Arsip (PB-05)

Fitur: filter berdasarkan tanggal, pelanggan, dan status validasi
"""

from datetime import date
from dataclasses import dataclass
from typing import Optional


@dataclass
class TransaksiKeuangan:
    id: str
    id_pesanan: str
    nama_pelanggan: str
    jenis: str            # "DP" | "Pelunasan"
    nominal: float
    status_validasi: str  # "Valid" | "DP Valid" | "Tidak Valid" | "Pending"
    tanggal: date


@dataclass
class FilterTransaksi:
    """Parameter filter yang bisa dikombinasikan bebas (semua opsional)."""
    tanggal_mulai:   Optional[date] = None
    tanggal_selesai: Optional[date] = None
    nama_pelanggan:  Optional[str]  = None   # substring, case-insensitive
    status_validasi: Optional[list[str]] = None  # e.g. ["Valid", "DP Valid"]
    jenis:           Optional[str]  = None   # "DP" | "Pelunasan"
    id_pesanan:      Optional[str]  = None
    nominal_min:     Optional[float] = None
    nominal_max:     Optional[float] = None


@dataclass
class HasilPencarian:
    filter_digunakan: FilterTransaksi
    total_ditemukan:  int
    total_nominal:    float
    halaman:          int
    total_halaman:    int
    data:             list[TransaksiKeuangan]


class PencarianTransaksiService:
    """
    Service untuk filter & pencarian transaksi keuangan.

    Mendukung:
    - Multi-filter kombinasi bebas
    - Pencarian teks nama pelanggan
    - Sorting (tanggal / nominal / pelanggan)
    - Paginasi
    """

    DEFAULT_PER_HALAMAN = 10

    def __init__(self, db: list[TransaksiKeuangan]):
        self.db = db

    def cari(
        self,
        filter: FilterTransaksi,
        sort_by: str = "tanggal",     # "tanggal" | "nominal" | "pelanggan"
        sort_asc: bool = False,
        halaman: int = 1,
        per_halaman: int = DEFAULT_PER_HALAMAN,
    ) -> HasilPencarian:
        """
        Cari dan filter transaksi.

        Returns:
            HasilPencarian dengan data yang sudah difilter, diurutkan, dan dipaginasi.
        """
        hasil = list(self.db)

        # ── Filter ──────────────────────────────────────────────────────────
        if filter.tanggal_mulai:
            hasil = [t for t in hasil if t.tanggal >= filter.tanggal_mulai]

        if filter.tanggal_selesai:
            hasil = [t for t in hasil if t.tanggal <= filter.tanggal_selesai]

        if filter.nama_pelanggan:
            q = filter.nama_pelanggan.lower()
            hasil = [t for t in hasil if q in t.nama_pelanggan.lower()]

        if filter.status_validasi:
            hasil = [t for t in hasil if t.status_validasi in filter.status_validasi]

        if filter.jenis:
            hasil = [t for t in hasil if t.jenis == filter.jenis]

        if filter.id_pesanan:
            hasil = [t for t in hasil if t.id_pesanan == filter.id_pesanan]

        if filter.nominal_min is not None:
            hasil = [t for t in hasil if t.nominal >= filter.nominal_min]

        if filter.nominal_max is not None:
            hasil = [t for t in hasil if t.nominal <= filter.nominal_max]

        # ── Sort ────────────────────────────────────────────────────────────
        key_map = {
            "tanggal"  : lambda t: t.tanggal,
            "nominal"  : lambda t: t.nominal,
            "pelanggan": lambda t: t.nama_pelanggan.lower(),
        }
        key_fn = key_map.get(sort_by, key_map["tanggal"])
        hasil.sort(key=key_fn, reverse=not sort_asc)

        # ── Paginasi ────────────────────────────────────────────────────────
        total        = len(hasil)
        total_nominal = sum(t.nominal for t in hasil)
        total_hal    = max(1, (total + per_halaman - 1) // per_halaman)
        halaman      = max(1, min(halaman, total_hal))
        offset       = (halaman - 1) * per_halaman
        data_hal     = hasil[offset: offset + per_halaman]

        return HasilPencarian(
            filter_digunakan = filter,
            total_ditemukan  = total,
            total_nominal    = total_nominal,
            halaman          = halaman,
            total_halaman    = total_hal,
            data             = data_hal,
        )

    def cetak_hasil(self, h: HasilPencarian):
        sep = "─" * 80
        print(sep)
        print(f"  Ditemukan: {h.total_ditemukan} transaksi  |  "
              f"Total: Rp {h.total_nominal:,.0f}  |  "
              f"Hal {h.halaman}/{h.total_halaman}")
        print(sep)
        print(f"  {'ID':<8} {'Pesanan':<10} {'Pelanggan':<15} "
              f"{'Jenis':<12} {'Nominal':>14} {'Status':<14} {'Tanggal'}")
        print(sep)
        for t in h.data:
            print(f"  {t.id:<8} {t.id_pesanan:<10} {t.nama_pelanggan:<15} "
                  f"{t.jenis:<12} Rp {t.nominal:>12,.0f} "
                  f"{t.status_validasi:<14} {t.tanggal.strftime('%d %b %Y')}")
        print(sep)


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

    svc = PencarianTransaksiService(db)

    print("=== Filter: hanya DP Valid + DP Valid, sort nominal desc ===")
    f1 = FilterTransaksi(status_validasi=["DP Valid"])
    h1 = svc.cari(f1, sort_by="nominal", sort_asc=False)
    svc.cetak_hasil(h1)

    print("\n=== Filter: pelanggan 'sari', semua status ===")
    f2 = FilterTransaksi(nama_pelanggan="sari")
    h2 = svc.cari(f2, sort_by="tanggal", sort_asc=True)
    svc.cetak_hasil(h2)

    print("\n=== Filter: Mei 2025, jenis Pelunasan ===")
    f3 = FilterTransaksi(
        tanggal_mulai=date(2025, 5, 1),
        tanggal_selesai=date(2025, 5, 31),
        jenis="Pelunasan",
    )
    h3 = svc.cari(f3)
    svc.cetak_hasil(h3)

    print("\n=== Filter: nominal 3jt–7jt ===")
    f4 = FilterTransaksi(nominal_min=3_000_000, nominal_max=7_000_000)
    h4 = svc.cari(f4, sort_by="nominal")
    svc.cetak_hasil(h4)