- Pemahaman terhadap masalah

    Pada soal, saya menemukan masalah dalam flow yang berjalan tidak efisien karena
    1. siswa hanya menyertakan dokumen; Disini kurang efisien karena sebaiknya pemilik data langsung yang memasukkan ke sistem/excel.
    2. operator harus bekerja manual lagi menjadikan dokumen itu sebagai satu excel yang akan dianalisa asesor; Ini beresiko pada input data yang salah.
    3. asesor melakukan pengecekan manual satu persatu pada dokumen excel; Terkadang dokumen excel berisikan data siswa yang sudah jelas tidak perlu penilaian lebih lanjut.
    4. asesor harus memberitahukan manual kepada siswa progress request yang mereka ajukan; Tidak ada transparansi perkembangan request.
    5. jika siswa ingin memperbaiki data, operator harus mengulang pembuatan excel lagi dan flow dijalankan dari awal.

- Pendekatan penyelesaian masalah

    Pendekatan solusi yang saya ambil adalah sebagai berikut.
    - Pembuatan form online untuk melakukan input data dan dokumen oleh siswa.
    - Pembuatan sistem scoring sederhana untuk memberikan starting point bagi asesor dalam menilai request.
    - Pembuatan tracking request yang telah diajukan.
    - Siswa bisa mengajukan ulang request jika request sebelumnya sudah ditolak oleh asesor.
    
- Asumsi dan keputusan teknis beserta alasannya

    Saya menggunakan stack sederhana, PHP JS dan HTML dengan database SQLite. Berikut alasan pengambilan stack ini.
    - Maximal concurrent user diperkirakan 1000 siswa dan 1 asesor. Saya rasa jumlah ini bisa dihandle oleh PHP. Jika memang tidak bisa, kita bisa membuat multiple instance dari aplikasi yang sama dan membuat load balancer antar instance tersebut.
    - Aplikasi bersifat sementara. Proses pengajuan ini biasanya tidak dilakukan sepanjang tahun, tetapi pada periode tertentu. Kecepatan solusi teknologi sangat dibutuhkan disini.
    - Karena kecepatan lebih dibutuhkan dan juga untuk kebutuhan demonstrasi, SQLite digunakan agar aplikasi bisa langsung di deploy tanpa harus melakukan setup database server dan env. SQLite sendiri sudah cukup mengingat kebutuhan hanya untuk menyimpan data yang tidak terlalu kompleks.

- Cara menjalankan aplikasi

    - mempersiapkan environment php dengan ekstensi pdo_sqlite
    - masuk ke folder root aplikasi
    - jalankan server php dengan folder public sebagai entry point
        php -S localhost:8000 -t public

- Keterbatasan solusi dan potensi pengembangan

    solusi saat ini belum mencakup beberapa hal
    - tidak ada validasi dokumen yang diupload
    - tidak ada pencatatan aksi/pemindahan status yang dilakukan asesor
    - scoring masih menggunakan sistem penilaian sederhana

    potensi pengembangan
    - penerapan OCR pada dokumen yang di baca dan melakukan validasi keaslian dokumen dari hasil OCR tersebut
    - ada nya tabel logging yang menyimpan aksi yang dilakukan untuk masing-masing request
    - penambahan parameter scoring agar hasil penilaian sistem lebih akurat
    - penggunaan machine learning ketika asesor melakukan aksi pada request agar bobot penilaian parameter selalu berkembang menjadi lebih akurat.