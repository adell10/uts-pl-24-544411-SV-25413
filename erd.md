# ERD — Rencana Mampir

```mermaid
erDiagram
    users ||--o{ cafes : "memiliki"
    users ||--o{ cafe_plans : "membuat"
    cafes ||--o| cafe_plans : "direncanakan (maks. 1)"

    users {
        bigint id PK
        string name
        string email UK
    }
    cafes {
        bigint id PK
        bigint user_id FK
        string name
        enum status "visited | wishlist"
    }
    cafe_plans {
        bigint id PK
        bigint user_id FK "NOT NULL"
        bigint cafe_id FK,UK "NOT NULL"
        date planned_on "NOT NULL"
        string note "NULL, maks 100"
        timestamp created_at
        timestamp updated_at
    }
```

## Tabel baru: `cafe_plans`
| Kolom | Tipe | Null | Aturan |
|---|---|---|---|
| `id` | bigint, PK | tidak | auto increment |
| `user_id` | bigint, FK → `users.id` | tidak | `ON DELETE CASCADE` |
| `cafe_id` | bigint, FK → `cafes.id` | tidak | `ON DELETE CASCADE`, **UNIQUE** |
| `planned_on` | date | tidak | |
| `note` | varchar(100) | **ya** | |
| `created_at`, `updated_at` | timestamp | ya | |

**Index unik gabungan:** `(user_id, planned_on)`, sehingga satu pengguna hanya punya satu rencana per tanggal.

## Relasi
- `users` 1 — N `cafe_plans`
- `cafes` 1 — 0..1 `cafe_plans` (dijaga oleh `UNIQUE(cafe_id)`)

## Aturan: siapa yang menegakkan
| Aturan | Ditegakkan oleh |
|---|---|
| Satu kafe maksimal satu rencana | **Database**: `UNIQUE(cafe_id)` (+ validasi supaya balasannya 422, bukan 500) |
| Satu tanggal maksimal satu rencana per pengguna | **Database**: `UNIQUE(user_id, planned_on)` (+ validasi) |
| Rencana selalu punya pengguna, kafe, dan tanggal | **Database**: `NOT NULL` |
| Kafe/pengguna dihapus → rencananya ikut hilang | **Database**: `FOREIGN KEY … ON DELETE CASCADE` |
| Catatan boleh kosong, maksimal 100 karakter | **Database**: `NULL`, `varchar(100)` |
| Hanya kafe *wishlist* | **Aplikasi** (status tersimpan di tabel lain, tidak bisa dicek oleh constraint) |
| Maksimal 3 rencana aktif | **Aplikasi** (bergantung pada tanggal hari ini) |
| Tanggal tidak boleh sebelum hari ini | **Aplikasi** (bergantung pada tanggal hari ini) |
| `cafe_id` harus milik pengguna yang sama | **Aplikasi** (validasi `exists` dengan `where user_id`) |
