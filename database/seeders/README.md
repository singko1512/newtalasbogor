# Apply lookup Data Aplikasi ke database development

Dokumen ini berisi langkah untuk memasukkan pilihan combo Data Aplikasi ke tabel lookup di database development. Nama tabel yang digunakan adalah **`app_md_lookup`** (terpisah dari `app_pmd_lookup` yang dipakai Asesmen PEMDI & Risiko).

Seeder hanya mengisi data lookup; tidak membuat atau mengubah struktur tabel. Pastikan tabel `app_md_lookup` sudah tersedia (via `php artisan migrate`) sebelum menjalankannya.

## Data yang ditambahkan

Seeder mengelola 64 pilihan pada 12 kode berikut:

| `code_lookup` | Jumlah |
| --- | ---: |
| `APP_MODE` | 4 |
| `APP_HOST` | 6 |
| `APP_STATE` | 3 |
| `APP_USER` | 5 |
| `MOD_APPTYPE` | 9 |
| `MOD_CRUD` | 9 |
| `MOD_API` | 5 |
| `APP_ANGGARAN` | 3 |
| `APP_SMARTCITY` | 7 |
| `APP_TINDAKLANJUT` | 4 |
| `APP_SIASPBE` | 5 |
| `APP_LAYPEMDI` | 4 |
| **Total** | **64** |

Rincian label dan urutannya ada di `AplikasiLookupSeeder.php`.

## Cara menerapkan ke database development

1. Pastikan konfigurasi `.env` menunjuk ke database **development**, bukan production.
2. Dari root project, hapus cache konfigurasi agar Laravel membaca `.env` terbaru:

   ```bash
   php artisan config:clear
   ```

3. Pastikan koneksi dan nama database yang aktif sudah benar:

   ```bash
   php artisan config:show database.default
   php artisan config:show database.connections.mysql.database
   ```

4. Jalankan **seeder ini saja**:

   ```bash
   php artisan db:seed --class="Database\Seeders\AplikasiLookupSeeder" --no-interaction
   ```

   Jangan jalankan `php artisan db:seed` tanpa nama class jika hanya ingin menerapkan perubahan lookup ini.

## Verifikasi di phpMyAdmin

Pilih database development, lalu jalankan:

```sql
SELECT code_lookup, COUNT(*) AS jumlah
FROM app_md_lookup
WHERE flag_del = 0
  AND code_lookup IN (
    'APP_MODE',
    'APP_HOST',
    'APP_STATE',
    'APP_USER',
    'MOD_APPTYPE',
    'MOD_CRUD',
    'MOD_API',
    'APP_ANGGARAN',
    'APP_SMARTCITY',
    'APP_TINDAKLANJUT',
    'APP_SIASPBE',
    'APP_LAYPEMDI'
  )
GROUP BY code_lookup
ORDER BY code_lookup;
```

Hasilnya harus berisi 12 kode dengan jumlah sesuai tabel di atas.

## Catatan keamanan data

- Seeder aman dijalankan ulang: pasangan `code_lookup` dan `value_lookup` yang sudah ada tidak dimasukkan lagi.
- `id_lookup` tidak di-hardcode. ID baru ditentukan dari nilai terbesar yang sudah ada di database development, sehingga tidak bergantung pada ID database sumber.
- ID dan metadata baris lookup yang sudah ada dipertahankan. Untuk nilai target yang sudah ada, seeder hanya menyesuaikan `order_lookup` jika urutannya berbeda.
- Baris baru memakai `id_user = 1`, waktu saat seeder dijalankan untuk `tgl_data`, dan `flag_del = 0`.
- Buat backup database development sebelum menerapkan perubahan.
