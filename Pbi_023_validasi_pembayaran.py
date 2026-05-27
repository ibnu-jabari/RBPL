"""
PBI-023 — Implementasi fitur validasi pembayaran oleh Akuntan
Sprint 4: Pembayaran & Validasi (PB-04)

Fitur: Akuntan dapat memvalidasi pembayaran yang dicatat Admin
       dengan status: Valid, Tidak Valid, DP Valid
"""

from datetime import datetime
from enum import Enum


class StatusValidasi(Enum):
    PENDING   = "Pending"
    VALID     = "Valid"
    DP_VALID  = "DP Valid"
    TIDAK_VALID = "Tidak Valid"


class StatusPembayaran(Enum):
    DP         = "DP"
    PELUNASAN  = "Pelunasan"


# ──────────────────────────────────────────────────────────────────────────────
# Model
# ──────────────────────────────────────────────────────────────────────────────

class Pembayaran:
    """Representasi satu record pembayaran yang dicatat Admin."""

    def __init__(
        self,
        id_pembayaran: str,
        id_pesanan: str,
        jenis: StatusPembayaran,
        nominal: float,
        bukti_pembayaran: str,
        bukti_kesepakatan: str | None = None,
        total_harga: float | None = None,
    ):
        self.id_pembayaran     = id_pembayaran
        self.id_pesanan        = id_pesanan
        self.jenis             = jenis
        self.nominal           = nominal
        self.bukti_pembayaran  = bukti_pembayaran
        self.bukti_kesepakatan = bukti_kesepakatan
        self.total_harga       = total_harga
        self.status_validasi   = StatusValidasi.PENDING
        self.catatan_akuntan   = None
        self.divalidasi_oleh   = None
        self.waktu_validasi    = None
        self.dicatat_pada      = datetime.now()

    def __repr__(self):
        return (
            f"<Pembayaran {self.id_pembayaran} | {self.jenis.value} "
            f"Rp{self.nominal:,.0f} | {self.status_validasi.value}>"
        )


# ──────────────────────────────────────────────────────────────────────────────
# Service — Validasi Pembayaran
# ──────────────────────────────────────────────────────────────────────────────

class ValidasiPembayaranService:
    """
    Service yang menangani logika validasi pembayaran oleh Akuntan.

    Business rules:
    - Hanya pengguna dengan role 'Akuntan' yang dapat memvalidasi.
    - Pembayaran yang sudah Valid / Tidak Valid tidak dapat divalidasi ulang
      kecuali di-override secara eksplisit.
    - Jika jenis == DP dan nominal >= total_harga, otomatis disarankan VALID
      (bukan DP_VALID).
    - Catatan wajib diisi jika status = Tidak Valid.
    """

    def __init__(self, db):
        self.db = db  # dict simulasi: {id_pembayaran: Pembayaran}

    def _get_pembayaran(self, id_pembayaran: str) -> Pembayaran:
        p = self.db.get(id_pembayaran)
        if not p:
            raise ValueError(f"Pembayaran '{id_pembayaran}' tidak ditemukan.")
        return p

    def _cek_role(self, user: dict):
        if user.get("role") != "Akuntan":
            raise PermissionError("Hanya Akuntan yang dapat memvalidasi pembayaran.")

    def _cek_status_final(self, pembayaran: Pembayaran, override: bool):
        final = {StatusValidasi.VALID, StatusValidasi.TIDAK_VALID}
        if pembayaran.status_validasi in final and not override:
            raise ValueError(
                f"Pembayaran sudah berstatus '{pembayaran.status_validasi.value}'. "
                "Gunakan override=True untuk mengubahnya."
            )

    # ── public API ─────────────────────────────────────────────────────────────

    def get_daftar_pending(self) -> list[Pembayaran]:
        """Kembalikan semua pembayaran yang belum divalidasi."""
        return [p for p in self.db.values()
                if p.status_validasi == StatusValidasi.PENDING]

    def validasi(
        self,
        user: dict,
        id_pembayaran: str,
        status: StatusValidasi,
        catatan: str | None = None,
        override: bool = False,
    ) -> Pembayaran:
        """
        Validasi satu pembayaran.

        Args:
            user            : dict berisi 'id', 'nama', 'role'
            id_pembayaran   : ID pembayaran yang akan divalidasi
            status          : StatusValidasi.VALID | DP_VALID | TIDAK_VALID
            catatan         : wajib jika status = TIDAK_VALID
            override        : izinkan ubah status final

        Returns:
            Objek Pembayaran yang sudah diperbarui.
        """
        self._cek_role(user)
        pembayaran = self._get_pembayaran(id_pembayaran)
        self._cek_status_final(pembayaran, override)

        if status == StatusValidasi.PENDING:
            raise ValueError("Status tujuan tidak boleh 'Pending'.")

        if status == StatusValidasi.TIDAK_VALID and not catatan:
            raise ValueError("Catatan wajib diisi jika status = Tidak Valid.")

        # Saran otomatis: jika DP tapi nominal sudah cover total → VALID
        if (
            status == StatusValidasi.DP_VALID
            and pembayaran.total_harga
            and pembayaran.nominal >= pembayaran.total_harga
        ):
            status = StatusValidasi.VALID

        pembayaran.status_validasi  = status
        pembayaran.catatan_akuntan  = catatan
        pembayaran.divalidasi_oleh  = user["id"]
        pembayaran.waktu_validasi   = datetime.now()

        return pembayaran

    def bulk_validasi(
        self,
        user: dict,
        payload: list[dict],
    ) -> list[Pembayaran]:
        """
        Validasi banyak pembayaran sekaligus.

        payload contoh:
            [{"id": "PAY-001", "status": StatusValidasi.VALID, "catatan": None}, ...]
        """
        hasil = []
        errors = []
        for item in payload:
            try:
                p = self.validasi(
                    user=user,
                    id_pembayaran=item["id"],
                    status=item["status"],
                    catatan=item.get("catatan"),
                )
                hasil.append(p)
            except Exception as e:
                errors.append({"id": item["id"], "error": str(e)})

        if errors:
            print(f"[WARN] {len(errors)} pembayaran gagal divalidasi:")
            for e in errors:
                print(f"  • {e['id']}: {e['error']}")

        return hasil

    def ringkasan_validasi(self, id_pesanan: str) -> dict:
        """Hitung ringkasan status validasi pembayaran untuk satu pesanan."""
        records = [p for p in self.db.values() if p.id_pesanan == id_pesanan]
        total_nominal = sum(p.nominal for p in records)
        total_valid   = sum(
            p.nominal for p in records
            if p.status_validasi in {StatusValidasi.VALID, StatusValidasi.DP_VALID}
        )
        return {
            "id_pesanan"    : id_pesanan,
            "jumlah_record" : len(records),
            "total_nominal" : total_nominal,
            "total_valid"   : total_valid,
            "sisa_belum_valid": total_nominal - total_valid,
            "detail": [
                {
                    "id"     : p.id_pembayaran,
                    "jenis"  : p.jenis.value,
                    "nominal": p.nominal,
                    "status" : p.status_validasi.value,
                }
                for p in records
            ],
        }


# ──────────────────────────────────────────────────────────────────────────────
# Demo / manual test
# ──────────────────────────────────────────────────────────────────────────────

if __name__ == "__main__":
    # Setup data dummy
    db = {
        "PAY-001": Pembayaran(
            id_pembayaran="PAY-001",
            id_pesanan="ORD-001",
            jenis=StatusPembayaran.DP,
            nominal=5_000_000,
            bukti_pembayaran="bukti_dp_001.jpg",
            bukti_kesepakatan="kesepakatan_001.pdf",
            total_harga=12_000_000,
        ),
        "PAY-002": Pembayaran(
            id_pembayaran="PAY-002",
            id_pesanan="ORD-001",
            jenis=StatusPembayaran.PELUNASAN,
            nominal=7_000_000,
            bukti_pembayaran="bukti_pelunasan_001.jpg",
            total_harga=12_000_000,
        ),
        "PAY-003": Pembayaran(
            id_pembayaran="PAY-003",
            id_pesanan="ORD-002",
            jenis=StatusPembayaran.DP,
            nominal=2_000_000,
            bukti_pembayaran="bukti_dp_002.jpg",
            total_harga=8_000_000,
        ),
    }

    svc = ValidasiPembayaranService(db)
    akuntan = {"id": "USR-003", "nama": "Budi (Akuntan)", "role": "Akuntan"}
    admin   = {"id": "USR-001", "nama": "Andi (Admin)",   "role": "Admin"}

    print("=== Daftar Pending ===")
    for p in svc.get_daftar_pending():
        print(" ", p)

    print("\n=== Validasi PAY-001 sebagai DP Valid ===")
    p = svc.validasi(akuntan, "PAY-001", StatusValidasi.DP_VALID)
    print(" ", p)

    print("\n=== Validasi PAY-002 sebagai Valid ===")
    p = svc.validasi(akuntan, "PAY-002", StatusValidasi.VALID)
    print(" ", p)

    print("\n=== Validasi PAY-003 sebagai Tidak Valid (tanpa catatan) → error ===")
    try:
        svc.validasi(akuntan, "PAY-003", StatusValidasi.TIDAK_VALID)
    except ValueError as e:
        print(" ERROR:", e)

    print("\n=== Validasi PAY-003 sebagai Tidak Valid (dengan catatan) ===")
    p = svc.validasi(akuntan, "PAY-003", StatusValidasi.TIDAK_VALID,
                     catatan="Nominal tidak sesuai kesepakatan.")
    print(" ", p)

    print("\n=== Coba validasi oleh Admin → error ===")
    try:
        svc.validasi(admin, "PAY-001", StatusValidasi.VALID)
    except PermissionError as e:
        print(" ERROR:", e)

    print("\n=== Ringkasan ORD-001 ===")
    import json
    print(json.dumps(svc.ringkasan_validasi("ORD-001"), indent=2, default=str))