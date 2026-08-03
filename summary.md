# Aplikasi Analisis MIDI — Ringkasan Mikroservis dan Panduan Pembuatan Halaman Web

## 1. Ringkasan proyek

Proyek ini adalah aplikasi web kecil untuk mengunggah file MIDI, menganalisis distribusi notenya, dan menampilkan halaman hasil tonality yang mudah dibaca.

Aplikasi ini dibangun dengan:

- CodeIgniter 4 sebagai framework web
- Python sebagai mesin analisis
- PostgreSQL sebagai lapisan penyimpanan data
- alur sederhana untuk unggah file dan render hasil

Hasil akhirnya adalah halaman yang memungkinkan pengguna:

1. mengunggah file MIDI,
2. menjalankan analisis,
3. menerima tampilan hasil yang mudah dibaca, mencakup:
   - format
   - kunci dominan
   - opsi enharmonik
   - histogram nada
   - ringkasan tonality seperti:
     "Tonality: A minor (confidence: 41.12%)"

## 2. Dekompisi gaya mikroservis

Meskipun ini bukan sistem mikroservis yang benar-benar terdistribusi, tanggung jawab aplikasi dapat diorganisasikan ke dalam komponen berikut dengan gaya layanan.

### 2.1 Layanan Ingest MIDI
Tujuan:
- menerima file MIDI yang diunggah
- memvalidasi bahwa file ada dan valid
- menyimpan file sementara di folder unggahan yang dapat ditulis
- menyerahkan file untuk dianalisis

Peran implementasi di aplikasi ini:
- ditangani oleh controller CodeIgniter yang bertanggung jawab atas request unggah
- endpoint unggah dihubungkan melalui alur route dan controller

### 2.2 Layanan Analisis MIDI
Tujuan:
- memeriksa file MIDI
- mengekstrak informasi nada
- menghitung histogram pitch
- menebak kunci dominan dan kecenderungan tonal dasar

Peran implementasi di aplikasi ini:
- diimplementasikan menggunakan Python dengan `mido`
- dijalankan sebagai perintah terpisah dari aplikasi web melalui `exec()`
- mengembalikan payload JSON terstruktur ke controller

### 2.3 Layanan Persistensi Hasil
Tujuan:
- menyimpan riwayat analisis, metadata file, dan output analisis

Peran implementasi di aplikasi ini:
- ditangani oleh `MidiLogModel` dan tabel PostgreSQL
- menyimpan nama file, kunci dominan, tipe format, dan output JSON mentah

### 2.4 Layanan Antrian / Worker
Tujuan:
- memisahkan pekerjaan besar atau lambat dari thread request utama

Peran implementasi di aplikasi ini:
- saat ini masih ringan dan bersifat sinkron
- analisis dipanggil langsung dari controller, tetapi ini adalah tempat yang tepat untuk pindah ke antrian worker nanti jika analisis menjadi lebih berat atau sering dipakai

### 2.5 Layanan Visualisasi
Tujuan:
- mengubah data analisis menjadi grafik dan teks ringkas yang ramah UI

Peran implementasi di aplikasi ini:
- view hasil menampilkan histogram dan ringkasan tonality
- view menerjemahkan payload JSON menjadi HTML yang rapi untuk browser

## 3. Yang dilakukan halaman hasil akhir

Halaman hasil yang ditampilkan kepada pengguna mencakup:

- kalimat tonality dalam bahasa yang mudah dibaca
- kunci dominan dan opsi enharmonik
- histogram kelas nada yang menunjukkan distribusi di seluruh A, A#, B, C, C#, D, D#, E, F, F#, G, G#
- payload analisis mentah yang dapat dilipat untuk debug dan inspeksi

Hal ini dilakukan agar hasil dapat dipahami oleh pengguna umum, bukan hanya dengan membaca raw JSON.

## 4. Proses pembangunan langkah demi langkah

### Langkah 1: mengembalikan bootstrap framework CodeIgniter

Aplikasi awalnya gagal boot karena framework mengharapkan file konfigurasi aplikasi CodeIgniter standar dan definisi path yang benar.

Yang diperbaiki:
- `app/Config/Paths.php`
- konfigurasi standar di `app/Config`
- struktur folder runtime yang bisa ditulis
- pengaturan bootstrap environment

Hal ini mengembalikan kemampuan untuk menjalankan:

```bash
php spark serve
```

### Langkah 2: memperbaiki masalah startup environment / server

Aplikasi membutuhkan konfigurasi `.env` yang valid dan resolusi path aplikasi yang benar.

Perbaikan penting:
- mengatur environment aplikasi ke `development`
- memastikan direktori sistem mengarah ke path vendor framework yang benar
- memastikan nilai path default aplikasi sudah valid

Setelah itu, situs dapat berjalan dengan sukses di:

- `http://localhost:8080`

### Langkah 3: mengembalikan rendering halaman normal

Controller/view scaffold yang hilang atau rusak membuat aplikasi menampilkan perilaku error renderer framework, bukan halaman kustom.

File yang dipulihkan atau diperbaiki:
- `app/Controllers/Home.php`
- `app/Controllers/BaseController.php`
- `app/Views/welcome_message.php`
- related error views

Hal ini mengembalikan kemampuan aplikasi untuk merender halaman HTML normal, bukan menampilkan pesan error generik.

### Langkah 4: menambahkan route unggah dan action controller

Alur unggah membutuhkan endpoint submit yang dapat dipanggil form.

Route yang ditambahkan secara efektif adalah:

- `POST midi/process`

Route ini terhubung ke method `MidiController::process()`.

### Langkah 5: menangani unggahan file dengan aman

Controller sekarang:

- membaca file yang diunggah dari request
- memvalidasi file sebelum digunakan
- menyimpannya ke folder upload yang dapat ditulis
- menjalankan script analisis Python
- menangkap output script
- mendekode JSON dari script

### Langkah 6: membangun analyzer MIDI Python

Script Python di `scripts/analyze_midi.py` melakukan analisis sebenarnya.

Script ini:

1. membuka file MIDI yang diunggah menggunakan `mido`
2. mem-parsing event `note_on` dan `note_off`
3. mengubah nomor nada menjadi pitch class (0-11)
4. membangun histogram distribusi nada
5. memilih pitch class yang paling sering sebagai indikator kunci dominan
6. menghitung opsi enharmonik
7. menebak hint tonality sederhana berdasarkan histogram
8. mengeluarkan JSON dengan field seperti:
   - `status`
   - `format`
   - `dominant_key`
   - `enharmonic_options`
   - `pitch_histogram`
   - `total_notes`
   - `top_pitch_classes`
   - `tonality_hint`
   - `tonality`
   - `confidence`
   - `triad_summary`

### Langkah 7: menghubungkan controller ke halaman hasil

Setelah JSON Python dibuat, controller:

- meneruskan payload analisis yang sudah didekode ke view
- menyimpan log ke database
- menghapus file sementara upload
- mengembalikan halaman hasil ke browser

### Langkah 8: mengganti view hasil yang kosong dengan halaman HTML yang rapi

Halaman hasil awalnya kosong atau terlalu mentah. Halaman itu kemudian diganti dengan halaman visual yang nyata di:

- `app/Views/midi_result_view.php`

Halaman ini menampilkan:
- kalimat ringkasan
- layout histogram
- field utama dalam format yang ramah pengguna
- JSON mentah dalam blok yang bisa dilipat

### Langkah 9: memperbaiki kompatibilitas database dan persistensi

Alur unggah juga menimbulkan masalah mismatch schema pada PostgreSQL.

`MidiLogModel` mengharapkan kolom timestamp seperti `updated_at`, namun tabel database belum memilikinya.

Migrasi ditambahkan:

- `app/Database/Migrations/20260803000000_AddUpdatedAtToMidiAnalysisLogs.php`

Hal ini menyelaraskan model dengan skema database dan memungkinkan langkah penyimpanan log selesai dengan benar.

## 5. Cara kerja CodeIgniter dalam proyek ini

CodeIgniter 4 adalah framework web PHP berbasis MVC.

Dalam aplikasi ini, alur runtime terlihat seperti berikut:

### Jalur request

1. Browser membuka halaman unggah atau mengirim form.
2. CodeIgniter menerima request melalui bootstrap framework.
3. Route aplikasi menentukan controller method yang akan menangani request.

### Route handling

Konfigurasi route di `app/Config/Routes.php` memetakan URL masuk ke action controller.

Untuk alur unggah dan analisis, route penting adalah endpoint POST yang mengarah ke `MidiController::process()`.

### Controller handling

`app/Controllers/MidiController.php` berisi handler request utama.

Controller ini bertanggung jawab untuk:
- mengambil file yang diunggah
- memvalidasi file
- memindahkannya ke folder upload yang dapat ditulis
- menjalankan script Python
- mendekode dan meneruskan output ke view

### Layer model

Layer model digunakan untuk menyimpan hasil analisis ke PostgreSQL.

`MidiLogModel` menangani:
- penyisipan baris data
- perilaku timestamp
- interaksi dengan konfigurasi database

### Layer view

HTML akhir dirender dari `app/Views/midi_result_view.php`.

Di sinilah halaman hasil yang mudah dibaca disusun:
- struktur HTML statis
- CSS untuk tata letak dan batang histogram
- output PHP dari payload controller

### Konfigurasi

Aplikasi sangat bergantung pada file konfigurasi CodeIgniter di `app/Config`.

File-file ini mengatur:
- resolusi path
- route
- perilaku environment
- pengaturan database
- boot behavior aplikasi

Pada proyek ini, banyak file harus dipulihkan agar framework bisa boot dengan benar.

## 6. Peran CodeIgniter dalam membuat layanan bekerja bersama

CodeIgniter bukan mesin analisis MIDI itu sendiri, tetapi ia adalah lapisan orkestrasi yang membuat alur berbasis layanan dapat digunakan.

Perannya dalam proyek ini adalah untuk:

1. menerima request browser dari halaman unggah
2. merutekan request ke action controller yang benar
3. memvalidasi dan menyimpan file upload ke folder upload yang dapat ditulis
4. menjalankan layanan analisis Python sebagai perintah terpisah
5. menerima response JSON dan mengubahnya menjadi payload yang siap ditampilkan halaman
6. menyimpan metadata dan output analisis ke PostgreSQL melalui layer model
7. merender view HTML hasil akhir untuk pengguna

Dalam praktiknya, CodeIgniter berperan sebagai “cangkang web” yang menghubungkan komponen ingest, processing, persistence, dan visualisasi.

Ini adalah poin arsitektural penting dalam laporan:

- script Python adalah layanan analisis
- PostgreSQL adalah layanan persistensi
- view HTML hasil adalah lapisan visualisasi
- CodeIgniter adalah controller request/response yang mengikat semuanya menjadi satu aplikasi yang bisa berjalan

## 7. Ringkasan siap laporan

Jika laporan ini dipakai sebagai dokumen teknis, inti yang perlu diambil adalah:

- aplikasi ini bukan deployment mikroservis yang sepenuhnya terdistribusi
- aplikasi ini adalah satu aplikasi web yang sengaja diuraikan menjadi tanggung jawab yang menyerupai layanan
- CodeIgniter menyediakan “lem” framework web yang memungkinkan semua tanggung jawab tersebut bekerja bersama dengan rapi

## 8. Logika analisis sebenarnya

Analyzer Python ini memang bersifat heuristik, bukan mesin teori musik profesional yang lengkap.

Ia menghitung:
- histogram nota berdasarkan pitch class
- pitch class dominan
- opsi enharmonik
- 3 pitch class teratas
- tebakan tonal sederhana seperti mayor atau minor
- skor confidence berdasarkan seberapa kuat pitch class yang mirip triad cocok dengan struktur mayor/minor

Artinya, sistem ini berguna untuk ringkasan tonality yang mudah dibaca, tetapi belum sepenuhnya menjadi mesin analisis harmonik yang lengkap.

## 9. Hasil pekerjaan

Aplikasi sekarang:

- boot dan melayani secara lokal melalui `php spark serve`
- memungkinkan unggah MIDI
- menganalisis file yang diunggah menggunakan Python
- menyimpan hasil ke PostgreSQL
- merender halaman hasil yang jauh lebih mudah dibaca bagi pengguna akhir

## 10. Catatan untuk pengembangan ke depan

Desain saat ini adalah fondasi yang kuat untuk pengembangan selanjutnya.

Evolusi yang mungkin dilakukan berikutnya:

1. memindahkan analisis Python ke layanan worker yang terpisah
2. menambahkan antrian seperti Redis / job queue / background worker
3. memecah tanggung jawab menjadi layanan independen:
   - ingest
   - analysis
   - persistence
   - visualization
4. meningkatkan mesin tonality dengan aturan teori musik yang lebih kuat dan analisis durasi nada yang berbobot

## 11. Interpretasi arsitektur singkat

Jika kita mendeskripsikan aplikasi ini dalam istilah mikroservis, arsitekturnya adalah:

- Frontend web: halaman CodeIgniter dan tampilan hasil
- Worker pemrosesan: script analisis MIDI Python
- Penyimpanan data: tabel log analisis PostgreSQL
- Lapisan presentasi: view HTML dengan visualisasi histogram

Implementasi saat ini adalah “arsitektur berorientasi layanan” secara semangat, tetapi masih berjalan sebagai satu proses aplikasi lokal, bukan sebagai mikroservis yang benar-benar dipisah jaringan.
