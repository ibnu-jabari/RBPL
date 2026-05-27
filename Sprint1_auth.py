"""
Sprint 1 — Autentikasi & Otorisasi (PB-01)
Implementasi: PBI-001 s/d PBI-005

PBI-001: Desain database schema (tabel users, roles, permissions)
PBI-002: Implementasi halaman login (form, validasi, session management)
PBI-003: Implementasi role-based access control middleware
PBI-004: Implementasi halaman logout dan manajemen sesi
PBI-005: Unit testing modul autentikasi dan otorisasi
"""

import hashlib
import secrets
from datetime import datetime, timedelta
from enum import Enum
from dataclasses import dataclass, field
from typing import Optional


# ══════════════════════════════════════════════════════════════════════════════
# PBI-001 — Database Schema (in-memory representation)
# ══════════════════════════════════════════════════════════════════════════════

class Role(Enum):
    ADMIN    = "Admin"
    DESAINER = "Desainer"
    AKUNTAN  = "Akuntan"


# Permissions per role
ROLE_PERMISSIONS: dict[Role, set[str]] = {
    Role.ADMIN: {
        "pesanan:read", "pesanan:write", "pesanan:delete",
        "pelanggan:read", "pelanggan:write", "pelanggan:delete",
        "user:read", "user:write", "user:delete",
        "pembayaran:write",
        "draft:read",
    },
    Role.DESAINER: {
        "pesanan:read",
        "draft:read", "draft:write",
    },
    Role.AKUNTAN: {
        "pesanan:read",
        "pembayaran:read", "pembayaran:validate",
        "laporan:read", "laporan:write",
        "arsip:read", "arsip:write",
    },
}


@dataclass
class User:
    id:         str
    username:   str
    password_hash: str
    nama:       str
    role:       Role
    aktif:      bool = True
    dibuat_pada: str = field(default_factory=lambda: datetime.now().isoformat())


@dataclass
class Session:
    token:      str
    user_id:    str
    dibuat_pada: datetime
    kedaluwarsa: datetime
    aktif:      bool = True


# ══════════════════════════════════════════════════════════════════════════════
# PBI-002 — Login (form validation + session management)
# ══════════════════════════════════════════════════════════════════════════════

def hash_password(plain: str) -> str:
    """Hash password menggunakan SHA-256 + salt."""
    salt = "rkpl_umkm_2025"
    return hashlib.sha256(f"{salt}{plain}".encode()).hexdigest()


class AuthService:
    """
    Service autentikasi: login, logout, validasi sesi.

    Business rules:
    - Username & password tidak boleh kosong.
    - Username harus unik di sistem.
    - Sesi berlaku selama SESSION_DURATION_HOURS jam.
    - Maksimal MAX_SESSIONS_PER_USER sesi aktif per user.
    - Login dengan akun non-aktif ditolak.
    """

    SESSION_DURATION_HOURS = 8
    MAX_SESSIONS_PER_USER  = 3

    def __init__(self, user_db: dict[str, User]):
        self.users: dict[str, User]     = user_db   # {user_id: User}
        self.sessions: dict[str, Session] = {}       # {token: Session}

    # ── Helpers ───────────────────────────────────────────────────────────────

    def _cari_user_by_username(self, username: str) -> Optional[User]:
        for u in self.users.values():
            if u.username == username:
                return u
        return None

    def _bersihkan_sesi_kedaluwarsa(self):
        now = datetime.now()
        for token, sesi in list(self.sessions.items()):
            if sesi.kedaluwarsa < now:
                sesi.aktif = False

    # ── Validasi input ────────────────────────────────────────────────────────

    @staticmethod
    def validasi_input_login(username: str, password: str):
        """Validasi field login sebelum dikirim ke DB."""
        errors = []
        if not username or not username.strip():
            errors.append("Username tidak boleh kosong.")
        if not password or not password.strip():
            errors.append("Password tidak boleh kosong.")
        if len(password) < 6:
            errors.append("Password minimal 6 karakter.")
        if errors:
            raise ValueError(" | ".join(errors))

    # ── Login ─────────────────────────────────────────────────────────────────

    def login(self, username: str, password: str) -> Session:
        """
        Proses login.

        Returns:
            Session aktif jika berhasil.
        Raises:
            ValueError  : validasi input gagal / kredensial salah / akun nonaktif.
        """
        self.validasi_input_login(username, password)
        self._bersihkan_sesi_kedaluwarsa()

        user = self._cari_user_by_username(username)
        if not user:
            raise ValueError("Username atau password salah.")

        if not user.aktif:
            raise ValueError("Akun tidak aktif. Hubungi administrator.")

        if user.password_hash != hash_password(password):
            raise ValueError("Username atau password salah.")

        # Batasi sesi aktif per user
        sesi_aktif = [s for s in self.sessions.values()
                      if s.user_id == user.id and s.aktif]
        if len(sesi_aktif) >= self.MAX_SESSIONS_PER_USER:
            # Hapus sesi terlama
            sesi_aktif.sort(key=lambda s: s.dibuat_pada)
            sesi_aktif[0].aktif = False

        token = secrets.token_hex(32)
        now   = datetime.now()
        sesi  = Session(
            token       = token,
            user_id     = user.id,
            dibuat_pada = now,
            kedaluwarsa = now + timedelta(hours=self.SESSION_DURATION_HOURS),
        )
        self.sessions[token] = sesi
        return sesi

    # ── Logout ────────────────────────────────────────────────────────────────

    def logout(self, token: str) -> bool:
        """Nonaktifkan sesi berdasarkan token."""
        sesi = self.sessions.get(token)
        if not sesi:
            raise KeyError("Token tidak ditemukan.")
        sesi.aktif = False
        return True

    def logout_semua(self, user_id: str) -> int:
        """Logout semua sesi aktif milik user. Kembalikan jumlah sesi yang ditutup."""
        count = 0
        for sesi in self.sessions.values():
            if sesi.user_id == user_id and sesi.aktif:
                sesi.aktif = False
                count += 1
        return count

    # ── Validasi sesi ─────────────────────────────────────────────────────────

    def get_user_dari_token(self, token: str) -> User:
        """
        Ambil user dari token sesi yang valid.
        Raises ValueError jika token tidak valid / kedaluwarsa / tidak aktif.
        """
        sesi = self.sessions.get(token)
        if not sesi:
            raise ValueError("Sesi tidak ditemukan.")
        if not sesi.aktif:
            raise ValueError("Sesi telah berakhir. Silakan login kembali.")
        if sesi.kedaluwarsa < datetime.now():
            sesi.aktif = False
            raise ValueError("Sesi kedaluwarsa. Silakan login kembali.")
        user = self.users.get(sesi.user_id)
        if not user or not user.aktif:
            raise ValueError("Akun tidak aktif.")
        return user


# ══════════════════════════════════════════════════════════════════════════════
# PBI-003 — RBAC Middleware
# ══════════════════════════════════════════════════════════════════════════════

class RBACMiddleware:
    """
    Role-Based Access Control.

    Penggunaan:
        rbac = RBACMiddleware(auth_service)
        rbac.require(token, "pesanan:write")  # raises jika tidak punya izin
        rbac.boleh(token, "laporan:write")    # True / False
    """

    def __init__(self, auth_service: AuthService):
        self.auth = auth_service

    def require(self, token: str, permission: str) -> User:
        """Pastikan user punya permission. Raise PermissionError jika tidak."""
        user = self.auth.get_user_dari_token(token)
        if permission not in ROLE_PERMISSIONS.get(user.role, set()):
            raise PermissionError(
                f"Role '{user.role.value}' tidak memiliki izin '{permission}'."
            )
        return user

    def boleh(self, token: str, permission: str) -> bool:
        """Cek permission tanpa raise exception."""
        try:
            self.require(token, permission)
            return True
        except (PermissionError, ValueError):
            return False

    def get_permissions(self, token: str) -> set[str]:
        """Kembalikan semua permission user yang sedang login."""
        user = self.auth.get_user_dari_token(token)
        return ROLE_PERMISSIONS.get(user.role, set())


# ══════════════════════════════════════════════════════════════════════════════
# PBI-004 — User Manager (kelola user oleh Admin)
# ══════════════════════════════════════════════════════════════════════════════

class UserManager:
    """Admin dapat menambah, mengubah, menonaktifkan, dan menghapus user."""

    def __init__(self, user_db: dict[str, User]):
        self.db = user_db
        self._counter = len(user_db) + 1

    def _new_id(self) -> str:
        uid = f"USR-{self._counter:03d}"
        self._counter += 1
        return uid

    def tambah(self, username: str, password: str, nama: str, role: Role) -> User:
        # Cek duplikat username
        for u in self.db.values():
            if u.username == username:
                raise ValueError(f"Username '{username}' sudah digunakan.")
        if len(password) < 6:
            raise ValueError("Password minimal 6 karakter.")

        uid  = self._new_id()
        user = User(
            id            = uid,
            username      = username,
            password_hash = hash_password(password),
            nama          = nama,
            role          = role,
        )
        self.db[uid] = user
        return user

    def ubah(
        self,
        user_id: str,
        nama: Optional[str] = None,
        role: Optional[Role] = None,
        password: Optional[str] = None,
    ) -> User:
        user = self.db.get(user_id)
        if not user:
            raise KeyError(f"User '{user_id}' tidak ditemukan.")
        if nama:
            user.nama = nama
        if role:
            user.role = role
        if password:
            if len(password) < 6:
                raise ValueError("Password minimal 6 karakter.")
            user.password_hash = hash_password(password)
        return user

    def nonaktifkan(self, user_id: str) -> User:
        user = self.db.get(user_id)
        if not user:
            raise KeyError(f"User '{user_id}' tidak ditemukan.")
        user.aktif = False
        return user

    def aktifkan(self, user_id: str) -> User:
        user = self.db.get(user_id)
        if not user:
            raise KeyError(f"User '{user_id}' tidak ditemukan.")
        user.aktif = True
        return user

    def hapus(self, user_id: str) -> bool:
        if user_id not in self.db:
            raise KeyError(f"User '{user_id}' tidak ditemukan.")
        del self.db[user_id]
        return True

    def daftar(self, role: Optional[Role] = None, aktif_only: bool = False) -> list[User]:
        hasil = list(self.db.values())
        if role:
            hasil = [u for u in hasil if u.role == role]
        if aktif_only:
            hasil = [u for u in hasil if u.aktif]
        return hasil