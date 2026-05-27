"""
PBI-005 — Unit Testing Sprint 1: Autentikasi & Otorisasi
Mencakup: PBI-001 (Schema), PBI-002 (Login), PBI-003 (RBAC), PBI-004 (Logout/Session)

Jalankan: python testing_sprint1.py
      atau: python -m pytest testing_sprint1.py -v
"""

import sys
import time
import unittest
from datetime import datetime, timedelta

from sprint1_auth import (
    AuthService, RBACMiddleware, UserManager,
    User, Session, Role, ROLE_PERMISSIONS,
    hash_password,
)


# ──────────────────────────────────────────────────────────────────────────────
# Fixtures
# ──────────────────────────────────────────────────────────────────────────────

def buat_user_db() -> dict[str, User]:
    return {
        "USR-001": User("USR-001", "admin1",    hash_password("admin123"),   "Andi Admin",    Role.ADMIN),
        "USR-002": User("USR-002", "desainer1", hash_password("desain123"),  "Bima Desainer", Role.DESAINER),
        "USR-003": User("USR-003", "akuntan1",  hash_password("akunt123"),   "Citra Akuntan", Role.AKUNTAN),
        "USR-004": User("USR-004", "nonaktif",  hash_password("pass123"),    "User NonAktif", Role.ADMIN,  aktif=False),
    }

def buat_auth(db=None) -> AuthService:
    return AuthService(db or buat_user_db())

def login_as(auth, username, password) -> str:
    """Helper: login dan kembalikan token."""
    return auth.login(username, password).token


# ══════════════════════════════════════════════════════════════════════════════
# PBI-001: Database Schema
# ══════════════════════════════════════════════════════════════════════════════

class TestDatabaseSchema(unittest.TestCase):
    """PBI-001 — Verifikasi struktur data (User, Role, Permission)."""

    def test_semua_role_terdefinisi(self):
        roles = list(Role)
        self.assertIn(Role.ADMIN, roles)
        self.assertIn(Role.DESAINER, roles)
        self.assertIn(Role.AKUNTAN, roles)

    def test_setiap_role_memiliki_permission(self):
        for role in Role:
            self.assertIn(role, ROLE_PERMISSIONS,
                          f"Role {role} tidak memiliki permission.")
            self.assertGreater(len(ROLE_PERMISSIONS[role]), 0,
                               f"Permission untuk {role} kosong.")

    def test_admin_memiliki_permission_user_management(self):
        perms = ROLE_PERMISSIONS[Role.ADMIN]
        for p in ["user:read", "user:write", "user:delete"]:
            self.assertIn(p, perms)

    def test_desainer_tidak_punya_akses_keuangan(self):
        perms = ROLE_PERMISSIONS[Role.DESAINER]
        for p in ["pembayaran:validate", "laporan:write", "arsip:write"]:
            self.assertNotIn(p, perms)

    def test_akuntan_tidak_bisa_hapus_pesanan(self):
        self.assertNotIn("pesanan:delete", ROLE_PERMISSIONS[Role.AKUNTAN])

    def test_user_model_field_lengkap(self):
        db = buat_user_db()
        u  = db["USR-001"]
        self.assertTrue(hasattr(u, "id"))
        self.assertTrue(hasattr(u, "username"))
        self.assertTrue(hasattr(u, "password_hash"))
        self.assertTrue(hasattr(u, "nama"))
        self.assertTrue(hasattr(u, "role"))
        self.assertTrue(hasattr(u, "aktif"))

    def test_password_tersimpan_sebagai_hash(self):
        db = buat_user_db()
        u  = db["USR-001"]
        self.assertNotEqual(u.password_hash, "admin123",
                            "Password harus disimpan dalam bentuk hash, bukan plain text.")
        self.assertEqual(len(u.password_hash), 64,
                         "Hash SHA-256 harus 64 karakter hex.")

    def test_hash_password_konsisten(self):
        h1 = hash_password("abc123")
        h2 = hash_password("abc123")
        self.assertEqual(h1, h2)

    def test_hash_password_berbeda_untuk_input_berbeda(self):
        self.assertNotEqual(hash_password("abc123"), hash_password("abc124"))


# ══════════════════════════════════════════════════════════════════════════════
# PBI-002: Login — Validasi Form
# ══════════════════════════════════════════════════════════════════════════════

class TestLoginValidasiForm(unittest.TestCase):
    """PBI-002 — Validasi input form login."""

    def setUp(self):
        self.auth = buat_auth()

    def test_username_kosong_ditolak(self):
        with self.assertRaises(ValueError) as ctx:
            self.auth.login("", "password123")
        self.assertIn("kosong", str(ctx.exception).lower())

    def test_password_kosong_ditolak(self):
        with self.assertRaises(ValueError) as ctx:
            self.auth.login("admin1", "")
        self.assertIn("kosong", str(ctx.exception).lower())

    def test_password_kurang_dari_6_karakter(self):
        with self.assertRaises(ValueError) as ctx:
            self.auth.login("admin1", "abc")
        self.assertIn("6", str(ctx.exception))

    def test_username_spasi_saja_ditolak(self):
        with self.assertRaises(ValueError):
            self.auth.login("   ", "password123")

    def test_keduanya_kosong_ditolak(self):
        with self.assertRaises(ValueError):
            self.auth.login("", "")


# ══════════════════════════════════════════════════════════════════════════════
# PBI-002: Login — Kredensial
# ══════════════════════════════════════════════════════════════════════════════

class TestLoginKredensial(unittest.TestCase):
    """PBI-002 — Verifikasi kredensial dan pembuatan sesi."""

    def setUp(self):
        self.auth = buat_auth()

    def test_login_berhasil_admin(self):
        sesi = self.auth.login("admin1", "admin123")
        self.assertIsInstance(sesi, Session)
        self.assertTrue(sesi.aktif)
        self.assertIsNotNone(sesi.token)

    def test_login_berhasil_desainer(self):
        sesi = self.auth.login("desainer1", "desain123")
        self.assertEqual(sesi.user_id, "USR-002")

    def test_login_berhasil_akuntan(self):
        sesi = self.auth.login("akuntan1", "akunt123")
        self.assertEqual(sesi.user_id, "USR-003")

    def test_username_salah_ditolak(self):
        with self.assertRaises(ValueError) as ctx:
            self.auth.login("salah_user", "admin123")
        self.assertIn("salah", str(ctx.exception).lower())

    def test_password_salah_ditolak(self):
        with self.assertRaises(ValueError) as ctx:
            self.auth.login("admin1", "wrongpass")
        self.assertIn("salah", str(ctx.exception).lower())

    def test_akun_nonaktif_ditolak(self):
        with self.assertRaises(ValueError) as ctx:
            self.auth.login("nonaktif", "pass123")
        self.assertIn("tidak aktif", str(ctx.exception).lower())

    def test_token_unik_setiap_login(self):
        t1 = self.auth.login("admin1", "admin123").token
        t2 = self.auth.login("desainer1", "desain123").token
        self.assertNotEqual(t1, t2)

    def test_token_panjang_minimal_32_karakter(self):
        t = self.auth.login("admin1", "admin123").token
        self.assertGreaterEqual(len(t), 32)

    def test_sesi_memiliki_waktu_kedaluwarsa(self):
        sesi = self.auth.login("admin1", "admin123")
        self.assertGreater(sesi.kedaluwarsa, sesi.dibuat_pada)

    def test_sesi_kedaluwarsa_8_jam(self):
        sesi = self.auth.login("admin1", "admin123")
        durasi = sesi.kedaluwarsa - sesi.dibuat_pada
        # Toleransi ±1 detik
        self.assertAlmostEqual(durasi.total_seconds(), 8 * 3600, delta=2)


# ══════════════════════════════════════════════════════════════════════════════
# PBI-002: Session Management
# ══════════════════════════════════════════════════════════════════════════════

class TestSessionManagement(unittest.TestCase):
    """PBI-002 — Manajemen sesi: ambil user, batas sesi, kedaluwarsa."""

    def setUp(self):
        self.auth = buat_auth()

    def test_get_user_dari_token_valid(self):
        token = login_as(self.auth, "admin1", "admin123")
        user  = self.auth.get_user_dari_token(token)
        self.assertEqual(user.username, "admin1")
        self.assertEqual(user.role, Role.ADMIN)

    def test_token_tidak_ada_raise_error(self):
        with self.assertRaises(ValueError):
            self.auth.get_user_dari_token("token_palsu_xxx")

    def test_sesi_tidak_aktif_ditolak(self):
        token = login_as(self.auth, "admin1", "admin123")
        self.auth.logout(token)
        with self.assertRaises(ValueError) as ctx:
            self.auth.get_user_dari_token(token)
        self.assertIn("berakhir", str(ctx.exception).lower())

    def test_sesi_kedaluwarsa_ditolak(self):
        token = login_as(self.auth, "admin1", "admin123")
        sesi  = self.auth.sessions[token]
        sesi.kedaluwarsa = datetime.now() - timedelta(seconds=1)  # paksa kedaluwarsa
        with self.assertRaises(ValueError) as ctx:
            self.auth.get_user_dari_token(token)
        self.assertIn("kedaluwarsa", str(ctx.exception).lower())

    def test_batas_maksimal_sesi_per_user(self):
        # Login 4 kali sebagai admin1 → sesi ke-1 harus dinonaktifkan
        tokens = []
        for _ in range(4):
            tokens.append(login_as(self.auth, "admin1", "admin123"))

        # 3 sesi aktif terbaru tetap valid
        for token in tokens[-3:]:
            user = self.auth.get_user_dari_token(token)
            self.assertEqual(user.username, "admin1")

        # Sesi pertama harus tidak aktif
        sesi_lama = self.auth.sessions[tokens[0]]
        self.assertFalse(sesi_lama.aktif)

    def test_multi_user_sesi_independen(self):
        t_admin   = login_as(self.auth, "admin1", "admin123")
        t_designer = login_as(self.auth, "desainer1", "desain123")
        u1 = self.auth.get_user_dari_token(t_admin)
        u2 = self.auth.get_user_dari_token(t_designer)
        self.assertNotEqual(u1.id, u2.id)


# ══════════════════════════════════════════════════════════════════════════════
# PBI-003: RBAC Middleware
# ══════════════════════════════════════════════════════════════════════════════

class TestRBAC(unittest.TestCase):
    """PBI-003 — Role-based access control."""

    def setUp(self):
        self.auth = buat_auth()
        self.rbac = RBACMiddleware(self.auth)
        self.t_admin    = login_as(self.auth, "admin1",    "admin123")
        self.t_desainer = login_as(self.auth, "desainer1", "desain123")
        self.t_akuntan  = login_as(self.auth, "akuntan1",  "akunt123")

    # Admin
    def test_admin_dapat_kelola_pesanan(self):
        for p in ["pesanan:read", "pesanan:write", "pesanan:delete"]:
            self.assertTrue(self.rbac.boleh(self.t_admin, p), f"Admin harus bisa {p}")

    def test_admin_dapat_kelola_user(self):
        for p in ["user:read", "user:write", "user:delete"]:
            self.assertTrue(self.rbac.boleh(self.t_admin, p))

    def test_admin_tidak_bisa_validasi_pembayaran(self):
        self.assertFalse(self.rbac.boleh(self.t_admin, "pembayaran:validate"))

    # Desainer
    def test_desainer_hanya_bisa_baca_pesanan(self):
        self.assertTrue(self.rbac.boleh(self.t_desainer,  "pesanan:read"))
        self.assertFalse(self.rbac.boleh(self.t_desainer, "pesanan:write"))
        self.assertFalse(self.rbac.boleh(self.t_desainer, "pesanan:delete"))

    def test_desainer_bisa_kelola_draft(self):
        self.assertTrue(self.rbac.boleh(self.t_desainer, "draft:read"))
        self.assertTrue(self.rbac.boleh(self.t_desainer, "draft:write"))

    def test_desainer_tidak_bisa_akses_keuangan(self):
        for p in ["pembayaran:validate", "laporan:read", "arsip:write"]:
            self.assertFalse(self.rbac.boleh(self.t_desainer, p))

    # Akuntan
    def test_akuntan_dapat_validasi_pembayaran(self):
        self.assertTrue(self.rbac.boleh(self.t_akuntan, "pembayaran:validate"))

    def test_akuntan_dapat_kelola_laporan(self):
        for p in ["laporan:read", "laporan:write", "arsip:read", "arsip:write"]:
            self.assertTrue(self.rbac.boleh(self.t_akuntan, p))

    def test_akuntan_tidak_bisa_hapus_pesanan(self):
        self.assertFalse(self.rbac.boleh(self.t_akuntan, "pesanan:delete"))

    # require() raises
    def test_require_raise_jika_tidak_punya_izin(self):
        with self.assertRaises(PermissionError) as ctx:
            self.rbac.require(self.t_desainer, "laporan:write")
        self.assertIn("Desainer", str(ctx.exception))

    def test_require_berhasil_jika_punya_izin(self):
        user = self.rbac.require(self.t_admin, "pesanan:write")
        self.assertEqual(user.role, Role.ADMIN)

    def test_require_token_invalid_raise_error(self):
        with self.assertRaises(ValueError):
            self.rbac.require("token_salah", "pesanan:read")

    # get_permissions
    def test_get_permissions_admin(self):
        perms = self.rbac.get_permissions(self.t_admin)
        self.assertIn("user:delete", perms)
        self.assertIn("pesanan:write", perms)

    def test_get_permissions_desainer(self):
        perms = self.rbac.get_permissions(self.t_desainer)
        self.assertIn("draft:write", perms)
        self.assertNotIn("user:write", perms)


# ══════════════════════════════════════════════════════════════════════════════
# PBI-004: Logout & Session Termination
# ══════════════════════════════════════════════════════════════════════════════

class TestLogout(unittest.TestCase):
    """PBI-004 — Logout dan penghapusan sesi."""

    def setUp(self):
        self.auth = buat_auth()

    def test_logout_berhasil(self):
        token = login_as(self.auth, "admin1", "admin123")
        result = self.auth.logout(token)
        self.assertTrue(result)

    def test_setelah_logout_token_tidak_valid(self):
        token = login_as(self.auth, "admin1", "admin123")
        self.auth.logout(token)
        with self.assertRaises(ValueError):
            self.auth.get_user_dari_token(token)

    def test_logout_token_tidak_ada(self):
        with self.assertRaises(KeyError):
            self.auth.logout("token_yang_tidak_ada")

    def test_logout_semua_sesi(self):
        t1 = login_as(self.auth, "admin1", "admin123")
        t2 = login_as(self.auth, "admin1", "admin123")
        t3 = login_as(self.auth, "admin1", "admin123")

        count = self.auth.logout_semua("USR-001")
        self.assertEqual(count, 3)

        for t in [t1, t2, t3]:
            with self.assertRaises(ValueError):
                self.auth.get_user_dari_token(t)

    def test_logout_semua_tidak_mempengaruhi_user_lain(self):
        t_admin    = login_as(self.auth, "admin1",    "admin123")
        t_desainer = login_as(self.auth, "desainer1", "desain123")

        self.auth.logout_semua("USR-001")

        # Sesi desainer masih aktif
        user = self.auth.get_user_dari_token(t_desainer)
        self.assertEqual(user.username, "desainer1")

    def test_logout_sesi_sudah_tidak_aktif_tidak_dihitung(self):
        t = login_as(self.auth, "admin1", "admin123")
        self.auth.logout(t)
        count = self.auth.logout_semua("USR-001")
        self.assertEqual(count, 0)

    def test_double_logout_token_yang_sama(self):
        token = login_as(self.auth, "admin1", "admin123")
        self.auth.logout(token)
        # Logout kedua: token ada tapi sudah tidak aktif, boleh saja (idempoten)
        result = self.auth.logout(token)
        self.assertTrue(result)


# ══════════════════════════════════════════════════════════════════════════════
# Bonus: UserManager
# ══════════════════════════════════════════════════════════════════════════════

class TestUserManager(unittest.TestCase):
    """PBI-004 (kelola user) — Admin mengelola data pengguna."""

    def setUp(self):
        self.db  = buat_user_db()
        self.mgr = UserManager(self.db)

    def test_tambah_user_baru(self):
        u = self.mgr.tambah("designer2", "des12345", "Doni Desainer", Role.DESAINER)
        self.assertIn(u.id, self.db)
        self.assertEqual(u.username, "designer2")

    def test_tambah_username_duplikat_ditolak(self):
        with self.assertRaises(ValueError) as ctx:
            self.mgr.tambah("admin1", "pass123", "Duplikat", Role.ADMIN)
        self.assertIn("sudah digunakan", str(ctx.exception))

    def test_tambah_password_pendek_ditolak(self):
        with self.assertRaises(ValueError):
            self.mgr.tambah("newuser", "abc", "Nama", Role.ADMIN)

    def test_ubah_nama_user(self):
        u = self.mgr.ubah("USR-001", nama="Andi Admin Updated")
        self.assertEqual(u.nama, "Andi Admin Updated")

    def test_ubah_role_user(self):
        u = self.mgr.ubah("USR-002", role=Role.AKUNTAN)
        self.assertEqual(u.role, Role.AKUNTAN)

    def test_ubah_password_user(self):
        self.mgr.ubah("USR-001", password="newpass456")
        self.assertEqual(self.db["USR-001"].password_hash, hash_password("newpass456"))

    def test_ubah_user_tidak_ada(self):
        with self.assertRaises(KeyError):
            self.mgr.ubah("USR-999", nama="Tidak Ada")

    def test_nonaktifkan_user(self):
        u = self.mgr.nonaktifkan("USR-002")
        self.assertFalse(u.aktif)

    def test_aktifkan_user(self):
        self.mgr.nonaktifkan("USR-002")
        u = self.mgr.aktifkan("USR-002")
        self.assertTrue(u.aktif)

    def test_hapus_user(self):
        self.mgr.hapus("USR-002")
        self.assertNotIn("USR-002", self.db)

    def test_hapus_user_tidak_ada(self):
        with self.assertRaises(KeyError):
            self.mgr.hapus("USR-999")

    def test_daftar_semua_user(self):
        self.assertGreaterEqual(len(self.mgr.daftar()), 4)

    def test_daftar_filter_role(self):
        admins = self.mgr.daftar(role=Role.ADMIN)
        for u in admins:
            self.assertEqual(u.role, Role.ADMIN)

    def test_daftar_filter_aktif(self):
        aktif = self.mgr.daftar(aktif_only=True)
        for u in aktif:
            self.assertTrue(u.aktif)
        # USR-004 nonaktif tidak boleh muncul
        ids = [u.id for u in aktif]
        self.assertNotIn("USR-004", ids)


# ──────────────────────────────────────────────────────────────────────────────
# Runner
# ──────────────────────────────────────────────────────────────────────────────

if __name__ == "__main__":
    loader = unittest.TestLoader()
    suite  = unittest.TestSuite()

    suites_order = [
        ("PBI-001 Database Schema",  TestDatabaseSchema),
        ("PBI-002 Login Form",       TestLoginValidasiForm),
        ("PBI-002 Login Kredensial", TestLoginKredensial),
        ("PBI-002 Session Mgmt",     TestSessionManagement),
        ("PBI-003 RBAC",             TestRBAC),
        ("PBI-004 Logout",           TestLogout),
        ("PBI-004 User Manager",     TestUserManager),
    ]

    for label, cls in suites_order:
        suite.addTests(loader.loadTestsFromTestCase(cls))

    print("=" * 65)
    print("  SPRINT 1 — Autentikasi & Otorisasi")
    print("  PBI-001 s/d PBI-005")
    print("=" * 65)

    runner = unittest.TextTestRunner(verbosity=2)
    result = runner.run(suite)

    total  = result.testsRun
    passed = total - len(result.failures) - len(result.errors)
    print(f"\n  Hasil: {passed}/{total} test passed")
    sys.exit(0 if result.wasSuccessful() else 1)