# Autentikasi & Aturan Umum API

Semua endpoint `/api/*` memakai **session login Laravel** (cookie), bukan token. Frontend (Blade + Alpine.js) memanggil API dari halaman yang sama setelah user login lewat form `/login`.

## Login (halaman web)

| Endpoint | Keterangan |
|---|---|
| `GET /login` | Form login (hanya untuk tamu) |
| `POST /login` | Kirim `username` dan `password` |
| `POST /logout` | Keluar, session dihapus |

**Body `POST /login`**

| Field | Tipe | Aturan |
|---|---|---|
| `username` | string | Wajib, maksimal 255 karakter |
| `password` | string | Wajib |

Berhasil → redirect ke `/tasks` (Tasklist). Gagal → kembali ke form dengan error `Username atau password salah.`

### Batas percobaan login

| Aturan | Nilai |
|---|---|
| Gagal login sebelum terkunci | **5 kali**, dihitung per **username + IP** |
| Lama terkunci | **30 detik** |
| Yang dihitung | Hanya login yang **gagal**; login berhasil menghapus hitungan |
| Selama terkunci | Password yang benar pun ditolak |
| Batas kasar per IP (anti-flood) | 30 request `POST /login` per menit → `429` |

Saat terkunci, form login menampilkan `Terlalu banyak percobaan login. Coba lagi dalam N detik.` dengan hitung mundur, dan tombol **Masuk** dinonaktifkan sampai waktunya habis (tetap muncul walau halaman di-refresh). Akun lain di jaringan yang sama tidak ikut terkunci.

## Header untuk setiap request `fetch()`

Gunakan helper `resources/js/http.js`, yang sudah mengirim header berikut:

```
Accept: application/json
X-Requested-With: XMLHttpRequest
X-CSRF-TOKEN: <isi <meta name="csrf-token">>
Content-Type: application/json   (kecuali upload FormData)
```

`X-CSRF-TOKEN` **wajib** untuk semua request selain `GET`.

## Format respons

- Data tunggal: `{ "data": { ... }, "message": "..." }`
- Daftar: `{ "data": [ ... ], "meta": { ... } }`
- Tanggal-waktu dikirim dalam ISO 8601 UTC, misalnya `2026-11-28T13:05:00Z`. Tanggal saja `YYYY-MM-DD`, jam saja `HH:MM`.

## Kode error umum

| Kode | Kapan | Contoh body |
|---|---|---|
| `401` | Belum login / session habis | `{ "message": "Silakan login terlebih dahulu." }` |
| `403` | Tidak berwenang | `{ "message": "Anda tidak memiliki akses untuk melakukan aksi ini." }` |
| `404` | Data tidak ada (atau sudah dihapus) | `{ "message": "Data tidak ditemukan." }` |
| `409` | Data sudah diubah orang lain (lihat *Versi* di [tasks.md](tasks.md)) atau kiriman ganda | `{ "message": "...", "current_version": 5 }` |
| `419` | Token CSRF kedaluwarsa | Muat ulang halaman |
| `422` | Validasi gagal / aturan bisnis dilanggar | `{ "message": "...", "errors": { "field": ["pesan"] } }` |
| `429` | Terlalu banyak request | — |
| `500` | Kesalahan server | Detail teknis tidak pernah dikirim; cek log server |

Tampilkan `errors.<field>[0]` di bawah field yang sesuai untuk `422`, dan `message` sebagai notifikasi untuk kode lain.

## Role

| Kode | Nama | Ringkasan hak |
|---|---|---|
| `ADM` | Admin | Semua divisi, semua fitur |
| `MGR` | Manager | Semua divisi: kelola tugas, review, agenda |
| `SPV` | Supervisor | Divisinya sendiri: kelola tugas, review, agenda internal; juga bisa jadi PIC |
| `EMP` | Staff | Mengerjakan tugas sebagai PIC (status, evidence, komentar) |
| `FRL` | Freelance | Sama seperti Staff |

Permission (tabel `permissions`): `task.view_all`, `task.create`, `task.update`, `task.delete`, `task.assign`, `task.review`, `task.change_status`, `calendar.manage`. Akun nonaktif (`is_active = false`) tidak melihat apa pun.
