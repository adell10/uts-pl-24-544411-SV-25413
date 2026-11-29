# Plan — Rencana Mampir

Setiap langkah = **satu commit**, dengan pesan commit persis seperti yang tertulis di bawah.
Langkah dikerjakan berurutan, dan setiap langkah punya cara cek "selesai / gagal" sendiri.

| # | Langkah | Pesan commit | Selesai jika… |
|---|---|---|---|
| 1 | Tulis PRD, ERD, kontrak API, dan rencana kerja | `docs(plans): PRD, ERD, openapi dan plan fitur rencana mampir` | `PRD.md`, `erd.md`, `openapi.yaml`, `plan.md` ada di root repo; `openapi.yaml` valid (bisa dibuka di editor.swagger.io tanpa error) |
| 2 | Bentuk data: migrasi `cafe_plans`, model `CafePlan`, relasi, factory | `feat(db): tabel cafe_plans dengan unique dan foreign key` | `php artisan migrate:fresh --seed` sukses; 19 test lama tetap hijau; tabel punya `UNIQUE(cafe_id)`, `UNIQUE(user_id, planned_on)`, FK `ON DELETE CASCADE` |
| 3 | Tes lebih dulu: `tests/Feature/CafePlanTest.php` untuk AC1–AC10 | `test(plans): acceptance criteria rencana mampir (merah)` | `php artisan test --filter=CafePlanTest` **merah** karena endpoint belum ada (404), bukan karena error sintaks |
| 4 | API: route, `CafePlanRequest`, `CafePlanController`, `CafePlanResource`, `APP_TIMEZONE=Asia/Jakarta` di compose | `feat(api): endpoint /api/plans sesuai openapi` | `php artisan test` **hijau semua** tanpa mengubah satu baris pun di `CafePlanTest.php` |
| 5 | Frontend: tombol & modal **Rencanakan mampir** di detail kafe, bagian **Rencana mampir** di halaman utama | `feat(frontend): rencanakan mampir dari detail kafe` | `npm run build` sukses; lewat `docker compose up -d --build`, AC11 bisa dilakukan di `http://localhost:8080` |
