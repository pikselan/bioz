<?php

declare(strict_types=1);

/*
 * The audiences Bioz is built for. Each entry drives:
 *  - its landing page /untuk/{key} (SEO title, description, copy, FAQ),
 *  - an example page shown as a phone preview,
 *  - a starter template for new bio pages (blocks are created hidden).
 *
 * "title" is the page title without the " · Bioz" suffix; keep it under about
 * 60 characters and the description under about 160.
 */
return [
    'afiliator' => [
        'label' => 'Afiliator',
        'icon' => 'ticket-percent',
        'summary' => 'Rekomendasi produk, kode voucher, dan statistik klik.',
        'title' => 'Link Bio & Shortlink untuk Afiliator Shopee dan TikTok',
        'description' => 'Satu halaman untuk semua link afiliasi: kartu produk, kode voucher yang bisa disalin, dan statistik klik. Shopee, Tokopedia, TikTok Shop.',
        'headline' => 'Semua rekomendasi produk Anda di satu link',
        'intro' => 'Pasang di bio TikTok atau Instagram: produk yang Anda ulas, kode voucher, dan media sosial. Bioz mencatat tombol mana yang paling sering diklik, jadi Anda tahu konten mana yang bekerja.',
        'features' => [
            ['shopping-bag', 'Kartu produk', 'Foto, harga, dan tombol beli dengan label marketplace otomatis. Paket Starter ke atas.'],
            ['ticket', 'Kode voucher sekali ketuk', 'Pengikut menyalin kode diskon tanpa mengetik ulang.'],
            ['chart-column', 'Statistik klik', 'Lihat link mana yang paling diminati, tanpa menyimpan alamat IP pengunjung.'],
            ['badge-check', 'Keterangan afiliasi', 'Catatan komisi tampil otomatis supaya pengikut tetap percaya.'],
        ],
        'faq' => [
            ['Bisakah memakai link afiliasi Shopee atau TikTok Shop?', 'Bisa. Tempel link afiliasi Anda; Bioz mengenali Shopee, Tokopedia, dan TikTok Shop untuk memberi label pada kartu produk.'],
            ['Apa itu sub-ID?', 'Penanda tambahan di link agar Anda tahu penjualan datang dari konten yang mana. Sub-ID dan UTM ditambahkan otomatis pada paket Starter ke atas.'],
        ],
        'theme' => ['accent_color' => '#7c3aed', 'button_style' => 'rounded', 'background' => 'gradient', 'theme' => 'auto'],
        'example' => ['slug' => 'rani', 'name' => 'Rani Suka Coba', 'bio' => 'Review jujur skincare & outfit, update tiap Jumat'],
        'blocks' => [
            ['type' => 'announcement', 'title' => 'Promo gajian sudah dimulai', 'text' => 'Pakai voucher di bawah sebelum kehabisan.'],
            ['type' => 'code', 'title' => 'Kode voucher toko', 'code' => 'RANI10', 'text' => 'Potongan 10% selama persediaan ada.'],
            ['type' => 'product', 'title' => 'Serum wajah yang saya pakai', 'price' => 89000, 'cta' => 'Cek di Shopee', 'affiliate' => true],
            ['type' => 'product', 'title' => 'Tas kerja muat laptop', 'price' => 159000, 'cta' => 'Lihat produk', 'affiliate' => true],
            ['type' => 'social', 'platforms' => ['instagram', 'tiktok', 'youtube']],
        ],
    ],

    'produk-digital' => [
        'label' => 'Penjual produk digital',
        'icon' => 'download',
        'summary' => 'E-book, template, preset, font, hingga kelas online.',
        'title' => 'Link Bio untuk Jual E-book, Template, dan Produk Digital',
        'description' => 'Tampilkan e-book, template, preset, dan kelas online dalam satu halaman lengkap dengan harga, tanya jawab, dan tombol pesan WhatsApp.',
        'headline' => 'Etalase produk digital yang siap dibagikan',
        'intro' => 'Kumpulkan semua karya digital Anda, lengkap dengan harga dan jawaban pertanyaan yang sering muncul. Pembayaran tetap lewat jalur pilihan Anda: toko digital, formulir, atau WhatsApp.',
        'features' => [
            ['package', 'Kartu produk', 'Sampul, harga, dan tombol ke tempat pembelian. Paket Starter ke atas.'],
            ['circle-question-mark', 'Tanya jawab', 'Jawab sekali soal pengiriman file dan lisensi, bukan berulang di DM.'],
            ['message-circle', 'WhatsApp siap kirim', 'Calon pembeli membuka chat dengan pesan yang sudah terisi.'],
            ['qr-code', 'QR code', 'Cantumkan di slide, poster, atau materi promosi.'],
        ],
        'faq' => [
            ['Apakah Bioz memproses pembayaran produk saya?', 'Tidak. Bioz adalah halaman link; pembayaran dilakukan di tempat yang Anda pilih, misalnya toko digital, formulir pemesanan, atau WhatsApp.'],
            ['Apakah bisa mengunggah file e-book di Bioz?', 'Belum. Simpan file di penyimpanan pilihan Anda, lalu bagikan linknya setelah pembayaran dikonfirmasi.'],
        ],
        'theme' => ['accent_color' => '#6d28d9', 'button_style' => 'rounded', 'background' => 'dots', 'theme' => 'auto'],
        'example' => ['slug' => 'studiolintang', 'name' => 'Studio Lintang', 'bio' => 'Template CV, preset foto, dan e-book desain'],
        'blocks' => [
            ['type' => 'product', 'title' => 'E-book Belajar Desain dari Nol', 'price' => 49000, 'cta' => 'Beli e-book', 'affiliate' => false],
            ['type' => 'product', 'title' => 'Paket 20 Template CV', 'price' => 35000, 'cta' => 'Ambil template', 'affiliate' => false],
            ['type' => 'faq', 'title' => 'Pertanyaan umum', 'items' => [
                ['q' => 'Bagaimana file dikirim?', 'a' => 'Link unduhan dikirim lewat WhatsApp setelah pembayaran dikonfirmasi.'],
                ['q' => 'Bisa dibuka di HP?', 'a' => 'Bisa, semua file berformat PDF dan dapat dibuka di HP maupun laptop.'],
            ]],
            ['type' => 'whatsapp', 'title' => 'Tanya dulu via WhatsApp', 'message' => 'Halo, saya mau tanya soal produk digitalnya.'],
        ],
    ],

    'kreator' => [
        'label' => 'Influencer & kreator',
        'icon' => 'clapperboard',
        'summary' => 'Video terbaru, semua media sosial, dan kontak kerja sama.',
        'title' => 'Link Bio untuk Influencer dan Content Creator',
        'description' => 'Satu link bio untuk Instagram, TikTok, dan YouTube: video terbaru, semua akun sosial, media kit, dan kontak kerja sama brand.',
        'headline' => 'Satu pintu menuju semua konten Anda',
        'intro' => 'Pengikut tidak perlu mencari-cari. Pasang video terbaru, semua akun sosial, dan jalur kerja sama untuk brand di satu halaman.',
        'features' => [
            ['square-play', 'Video & musik tertanam', 'Putar YouTube, Vimeo, atau Spotify langsung di halaman.'],
            ['share-2', 'Semua akun sosial', 'Instagram, TikTok, YouTube, X, Threads, dan lainnya dalam satu baris ikon.'],
            ['briefcase', 'Kontak kerja sama', 'Brand menghubungi Anda lewat WhatsApp atau email dengan satu ketukan.'],
            ['chart-column', 'Statistik kunjungan', 'Pantau tayangan halaman dan klik tiap tombol.'],
        ],
        'faq' => [
            ['Apakah bisa dipakai di bio Instagram dan TikTok?', 'Bisa. Salin alamat halaman Anda lalu tempel di kolom link profil.'],
            ['Bisakah memakai domain sendiri?', 'Bisa pada paket Premium, misalnya link.namaanda.com.'],
        ],
        'theme' => ['accent_color' => '#a21caf', 'button_style' => 'pill', 'background' => 'gradient', 'theme' => 'auto'],
        'example' => ['slug' => 'dimasjalan', 'name' => 'Dimas Jalan-Jalan', 'bio' => 'Cerita kota kecil dan kuliner dari Lampung'],
        'blocks' => [
            ['type' => 'embed', 'title' => 'Vlog terbaru'],
            ['type' => 'link', 'title' => 'Media kit & rate card', 'icon' => 'file-text'],
            ['type' => 'whatsapp', 'title' => 'Kerja sama brand', 'message' => 'Halo, saya ingin mengajak kerja sama.'],
            ['type' => 'social', 'platforms' => ['instagram', 'tiktok', 'youtube', 'x']],
        ],
    ],

    'gaming' => [
        'label' => 'Kreator gaming',
        'icon' => 'gamepad-2',
        'summary' => 'ID game, jadwal live, turnamen, dan komunitas.',
        'title' => 'Link Bio untuk Gamer dan Streamer: ID Game & Jadwal Live',
        'description' => 'Bagikan ID game, kode referral, jadwal live streaming, link Discord, dan info turnamen dalam satu halaman. Penonton tinggal ketuk untuk menyalin.',
        'headline' => 'Info mabar dan jadwal live di satu link',
        'intro' => 'Tidak perlu mengetik ID di kolom komentar terus. Penonton menyalin ID, melihat jadwal live, lalu bergabung ke Discord atau grup komunitas Anda.',
        'features' => [
            ['copy', 'Salin ID sekali ketuk', 'ID akun, nickname, dan kode referral tanpa salah ketik.'],
            ['calendar-clock', 'Jadwal live', 'Penonton tahu kapan harus mampir.'],
            ['users', 'Komunitas', 'Tombol ke Discord, grup WhatsApp, atau Telegram.'],
            ['trophy', 'Turnamen & highlight', 'Pengumuman pendaftaran dan video terbaik Anda.'],
        ],
        'faq' => [
            ['Bisakah menampilkan beberapa ID game?', 'Bisa. Tambahkan satu blok Kode / ID untuk tiap game.'],
            ['Apakah bisa mode gelap?', 'Bisa. Pilih tema gelap, terang, atau ikuti perangkat pengunjung.'],
        ],
        'theme' => ['accent_color' => '#7c3aed', 'button_style' => 'pill', 'background' => 'dots', 'theme' => 'dark'],
        'example' => ['slug' => 'rexgaming', 'name' => 'Raka "Rex" Pratama', 'bio' => 'Streamer mobile game, main bareng tiap malam'],
        'blocks' => [
            ['type' => 'code', 'title' => 'ID Mobile Legends', 'code' => '12345678 (2345)', 'text' => 'Nickname: RexID'],
            ['type' => 'schedule', 'title' => 'Jadwal live', 'items' => [
                ['when' => 'Senin 20.00', 'what' => 'Rank bareng penonton'],
                ['when' => 'Rabu 20.00', 'what' => 'Custom room'],
                ['when' => 'Sabtu 16.00', 'what' => 'Turnamen komunitas'],
            ]],
            ['type' => 'link', 'title' => 'Gabung Discord', 'icon' => 'users'],
            ['type' => 'social', 'platforms' => ['youtube', 'tiktok', 'twitch', 'discord']],
        ],
    ],

    'kuliner' => [
        'label' => 'Kreator kuliner',
        'icon' => 'chef-hat',
        'summary' => 'Resep lengkap dengan bahan, langkah, dan lama masak.',
        'title' => 'Link Bio Resep Masakan untuk Kreator Kuliner',
        'description' => 'Tulis resep lengkap dengan bahan, langkah, porsi, dan lama masak di halaman bio Anda, plus data terstruktur Recipe untuk mesin pencari.',
        'headline' => 'Resep Anda, rapi dan mudah dicari',
        'intro' => 'Pengikut yang menonton video masak Anda bisa membuka bahan dan langkahnya tanpa menunggu balasan DM. Setiap resep juga ditandai dengan data terstruktur Recipe yang dipahami mesin pencari.',
        'features' => [
            ['chef-hat', 'Blok resep', 'Foto, porsi, lama masak, bahan, dan langkah bernomor.'],
            ['list-checks', 'Daftar bahan bercentang', 'Pembaca bisa menandai bahan yang sudah disiapkan.'],
            ['search', 'Siap untuk pencarian', 'Data terstruktur Recipe membantu mesin pencari memahami resep Anda.'],
            ['square-play', 'Video masak', 'Sematkan video YouTube di samping resepnya.'],
        ],
        'faq' => [
            ['Apakah resep saya akan muncul di Google?', 'Halaman resep bisa diindeks dan memakai data terstruktur Recipe. Kapan dan bagaimana tampil di hasil pencarian tetap ditentukan Google; foto masakan membantu.'],
            ['Berapa banyak resep yang bisa ditulis?', 'Sebanyak batas blok per halaman paket Anda; paket gratis mencukupi untuk belasan resep.'],
        ],
        'theme' => ['accent_color' => '#9333ea', 'button_style' => 'rounded', 'background' => 'gradient', 'theme' => 'auto'],
        'example' => ['slug' => 'dapursari', 'name' => 'Dapur Mbak Sari', 'bio' => 'Resep rumahan anti gagal untuk anak kos dan keluarga'],
        'blocks' => [
            ['type' => 'recipe', 'title' => 'Sambal bawang 10 menit', 'text' => 'Pedas segar, teman ayam goreng.', 'servings' => '4 porsi', 'minutes' => 10,
                'ingredients' => ['15 cabai rawit', '5 siung bawang merah', '3 siung bawang putih', '1/2 sdt garam', '3 sdm minyak panas'],
                'steps' => ['Goreng sebentar cabai dan bawang hingga layu.', 'Ulek kasar bersama garam.', 'Siram minyak panas, aduk, sajikan.']],
            ['type' => 'recipe', 'title' => 'Ayam goreng lengkuas', 'text' => 'Gurih dengan serundeng renyah.', 'servings' => '6 potong', 'minutes' => 50,
                'ingredients' => ['1 ekor ayam, potong 6', '200 g lengkuas parut', '2 lembar daun salam', 'Bumbu halus: bawang, kunyit, ketumbar'],
                'steps' => ['Ungkep ayam dengan bumbu halus dan lengkuas hingga empuk.', 'Goreng ayam sampai keemasan.', 'Goreng sisa parutan lengkuas menjadi serundeng.']],
            ['type' => 'embed', 'title' => 'Video masak terbaru'],
            ['type' => 'link', 'title' => 'E-book 30 resep praktis', 'icon' => 'book-open'],
            ['type' => 'social', 'platforms' => ['instagram', 'tiktok', 'youtube']],
        ],
    ],

    'dosen' => [
        'label' => 'Dosen',
        'icon' => 'presentation',
        'summary' => 'Materi kuliah, jadwal bimbingan, dan publikasi.',
        'title' => 'Link Bio untuk Dosen: Materi Kuliah & Jadwal Bimbingan',
        'description' => 'Satu alamat untuk materi kuliah, jadwal bimbingan, publikasi, dan pengumuman kelas. Mahasiswa cukup membuka link atau memindai QR code.',
        'headline' => 'Materi kuliah dan jadwal bimbingan di satu alamat',
        'intro' => 'Tak perlu mengirim ulang tautan ke tiap kelas. Perbarui sekali, semua mahasiswa melihat versi terbaru. Tampilkan QR code di slide supaya bisa dipindai langsung di kelas.',
        'features' => [
            ['book-open', 'Materi per mata kuliah', 'Tombol ke folder materi, modul, atau rekaman kuliah.'],
            ['calendar-clock', 'Jadwal bimbingan', 'Jam konsultasi terlihat jelas, tanpa bolak-balik bertanya.'],
            ['qr-code', 'QR code di slide', 'Mahasiswa memindai dan langsung membuka materi.'],
            ['megaphone', 'Pengumuman kelas', 'Tenggat tugas dan perubahan jadwal di bagian atas.'],
        ],
        'faq' => [
            ['Bisakah mengganti link materi tanpa mengubah alamat?', 'Bisa. Alamat halaman tetap sama; Anda hanya mengganti tujuan tombolnya.'],
            ['Bisakah link materi diberi password?', 'Bisa dengan shortlink berpassword (paket Starter ke atas), lalu pasang shortlink itu sebagai tombol.'],
        ],
        'theme' => ['accent_color' => '#4f46e5', 'button_style' => 'rounded', 'background' => 'plain', 'theme' => 'auto'],
        'example' => ['slug' => 'bu-ratna', 'name' => 'Dr. Ratna Wulandari', 'bio' => 'Dosen Statistika, konsultasi Selasa dan Kamis'],
        'blocks' => [
            ['type' => 'announcement', 'title' => 'Pengumpulan proposal', 'text' => 'Batas akhir Jumat pukul 23.59 lewat formulir di bawah.'],
            ['type' => 'link', 'title' => 'Materi Statistika Dasar', 'icon' => 'book-open'],
            ['type' => 'link', 'title' => 'Formulir pengumpulan tugas', 'icon' => 'file-text'],
            ['type' => 'schedule', 'title' => 'Jadwal bimbingan', 'items' => [
                ['when' => 'Selasa 10.00', 'what' => 'Bimbingan skripsi, ruang 3.2'],
                ['when' => 'Kamis 13.00', 'what' => 'Konsultasi daring'],
            ]],
            ['type' => 'link', 'title' => 'Publikasi ilmiah', 'icon' => 'graduation-cap'],
        ],
    ],

    'mahasiswa' => [
        'label' => 'Mahasiswa',
        'icon' => 'backpack',
        'summary' => 'CV, portofolio, karya, dan kegiatan organisasi.',
        'title' => 'Link Bio untuk Mahasiswa: CV, Portofolio, dan Organisasi',
        'description' => 'Rangkum CV, portofolio proyek, sertifikat, dan pengalaman organisasi dalam satu link untuk lamaran magang, beasiswa, dan lomba.',
        'headline' => 'CV dan portofolio yang mudah dibuka siapa pun',
        'intro' => 'Cantumkan di email lamaran magang atau beasiswa: CV terbaru, proyek terbaik, sertifikat, dan cara menghubungi Anda, semua di satu halaman.',
        'features' => [
            ['file-text', 'CV & sertifikat', 'Satu tombol untuk unduh CV versi terbaru.'],
            ['briefcase', 'Proyek pilihan', 'Tautkan repositori, desain, atau tulisan terbaik.'],
            ['mail', 'Kontak cepat', 'Email, LinkedIn, atau WhatsApp dalam satu ketukan.'],
            ['qr-code', 'Di kartu nama', 'QR code untuk job fair dan seminar.'],
        ],
        'faq' => [
            ['Apakah gratis untuk mahasiswa?', 'Paket Free bisa dipakai siapa pun tanpa batas waktu dan cukup untuk portofolio.'],
            ['Bisakah menyembunyikan halaman dari Google?', 'Bisa. Matikan opsi mesin pencari di pengaturan halaman; link tetap bisa dibagikan.'],
        ],
        'theme' => ['accent_color' => '#6d28d9', 'button_style' => 'square', 'background' => 'plain', 'theme' => 'auto'],
        'example' => ['slug' => 'aldi', 'name' => 'Aldi Saputra', 'bio' => 'Mahasiswa Informatika, sedang mencari magang'],
        'blocks' => [
            ['type' => 'link', 'title' => 'Unduh CV', 'icon' => 'download'],
            ['type' => 'link', 'title' => 'Portofolio proyek', 'icon' => 'briefcase'],
            ['type' => 'link', 'title' => 'Sertifikat & penghargaan', 'icon' => 'star'],
            ['type' => 'profile', 'title' => 'Minat', 'text' => 'Pengembangan web, analisis data, dan desain antarmuka.'],
            ['type' => 'social', 'platforms' => ['linkedin', 'github', 'email']],
        ],
    ],

    'guru' => [
        'label' => 'Guru',
        'icon' => 'school',
        'summary' => 'Materi ajar, tugas, jadwal, dan info untuk orang tua.',
        'title' => 'Link Bio untuk Guru: Materi, Tugas, dan Jadwal Kelas',
        'description' => 'Kumpulkan materi ajar, lembar tugas, jadwal ulangan, dan info untuk orang tua dalam satu halaman kelas yang mudah dibuka dari HP.',
        'headline' => 'Satu halaman kelas untuk murid dan orang tua',
        'intro' => 'Bagikan sekali di grup kelas, lalu perbarui isinya kapan saja. Tidak ada lagi tautan tugas yang tenggelam di obrolan.',
        'features' => [
            ['book-open', 'Materi & tugas', 'Tombol ke modul, lembar kerja, dan formulir pengumpulan.'],
            ['calendar-days', 'Jadwal ulangan', 'Orang tua dan murid tahu apa yang perlu disiapkan.'],
            ['circle-question-mark', 'Tanya jawab', 'Aturan kelas dan izin sakit cukup dijelaskan sekali.'],
            ['smartphone', 'Ringan di HP', 'Terbuka di browser tanpa perlu memasang aplikasi.'],
        ],
        'faq' => [
            ['Apakah murid perlu membuat akun?', 'Tidak. Murid dan orang tua cukup membuka link atau memindai QR code.'],
            ['Amankah menaruh nomor saya?', 'Nomor pada tombol WhatsApp bisa dilihat siapa pun yang membuka halaman. Gunakan nomor khusus kelas bila perlu, atau matikan opsi mesin pencari.'],
        ],
        'theme' => ['accent_color' => '#4f46e5', 'button_style' => 'rounded', 'background' => 'gradient', 'theme' => 'auto'],
        'example' => ['slug' => 'kelas5b', 'name' => 'Kelas 5B bersama Pak Budi', 'bio' => 'Tugas dan materi, diperbarui setiap Senin'],
        'blocks' => [
            ['type' => 'announcement', 'title' => 'Ulangan IPA hari Kamis', 'text' => 'Pelajari bab ekosistem.'],
            ['type' => 'link', 'title' => 'Materi minggu ini', 'icon' => 'book-open'],
            ['type' => 'link', 'title' => 'Lembar tugas', 'icon' => 'file-text'],
            ['type' => 'schedule', 'title' => 'Jadwal ulangan', 'items' => [
                ['when' => 'Kamis', 'what' => 'IPA bab 3'],
                ['when' => 'Senin depan', 'what' => 'Matematika: pecahan'],
            ]],
            ['type' => 'faq', 'title' => 'Info untuk orang tua', 'items' => [
                ['q' => 'Bagaimana jika anak sakit?', 'a' => 'Kirim kabar lewat tombol di bawah; materi susulan dibagikan keesokan harinya.'],
            ]],
            ['type' => 'whatsapp', 'title' => 'Hubungi wali kelas', 'message' => 'Selamat siang Pak, saya orang tua dari '],
        ],
    ],

    'pelajar' => [
        'label' => 'Murid & pelajar',
        'icon' => 'pencil-ruler',
        'summary' => 'Karya, prestasi, dan catatan belajar, privasi terjaga.',
        'title' => 'Link Bio untuk Pelajar: Karya, Prestasi, dan Tugas',
        'description' => 'Halaman sederhana untuk karya, prestasi, dan catatan belajar siswa. Bisa disembunyikan dari mesin pencari dan cukup dibagikan lewat link atau QR.',
        'headline' => 'Tempat rapi untuk karya dan prestasimu',
        'intro' => 'Kumpulkan karya, sertifikat lomba, dan catatan belajarmu. Template pelajar otomatis disembunyikan dari mesin pencari. Jangan cantumkan nomor HP, alamat rumah, atau data pribadi lain.',
        'features' => [
            ['palette', 'Galeri karya', 'Tombol ke gambar, tulisan, atau video buatanmu.'],
            ['award', 'Prestasi', 'Sertifikat lomba dan kegiatan sekolah di satu tempat.'],
            ['shield-check', 'Privasi', 'Halaman tidak didaftarkan ke mesin pencari kecuali kamu mengizinkannya.'],
            ['qr-code', 'Mudah dibagikan', 'QR code untuk mading atau presentasi.'],
        ],
        'faq' => [
            ['Apakah halaman pelajar muncul di Google?', 'Template pelajar mematikan izin mesin pencari. Pemilik akun bisa mengubahnya di pengaturan halaman.'],
            ['Apa yang sebaiknya tidak ditaruh?', 'Nomor HP, alamat rumah, jadwal harian, atau foto kartu pelajar. Ajak orang tua atau guru memeriksa halaman sebelum dibagikan.'],
        ],
        'theme' => ['accent_color' => '#9333ea', 'button_style' => 'pill', 'background' => 'dots', 'theme' => 'auto'],
        'indexable' => false,
        'example' => ['slug' => 'karya-nadia', 'name' => 'Nadia, kelas 9', 'bio' => 'Suka menggambar dan sains'],
        'blocks' => [
            ['type' => 'profile', 'title' => 'Halo!', 'text' => 'Ini kumpulan karya dan catatan belajarku.'],
            ['type' => 'link', 'title' => 'Galeri gambar', 'icon' => 'camera'],
            ['type' => 'link', 'title' => 'Catatan IPA', 'icon' => 'book-open'],
            ['type' => 'link', 'title' => 'Sertifikat lomba', 'icon' => 'star'],
        ],
    ],

    'tutor' => [
        'label' => 'Tutor & bimbel',
        'icon' => 'notebook-pen',
        'summary' => 'Paket les, jadwal kelas, dan daftar lewat WhatsApp.',
        'title' => 'Link Bio untuk Tutor Les Privat dan Bimbel',
        'description' => 'Tampilkan paket les, jadwal kelas, testimoni, dan tanya jawab. Calon murid mendaftar lewat WhatsApp dengan pesan yang sudah terisi.',
        'headline' => 'Pendaftaran les jadi lebih cepat',
        'intro' => 'Orang tua dan murid melihat jadwal, biaya, dan jawaban umum di satu halaman, lalu menghubungi Anda dengan satu ketukan.',
        'features' => [
            ['message-circle', 'Daftar via WhatsApp', 'Chat terbuka dengan pesan pendaftaran otomatis.'],
            ['calendar-clock', 'Jadwal kelas', 'Hari, jam, dan jenjang dalam tabel yang rapi.'],
            ['circle-question-mark', 'Tanya jawab biaya', 'Kurangi pertanyaan berulang soal harga dan metode belajar.'],
            ['qr-code', 'QR di brosur', 'Orang tua memindai brosur dan langsung mendaftar.'],
        ],
        'faq' => [
            ['Bisakah menampilkan beberapa paket les?', 'Bisa, dengan tombol, kartu produk (Starter), atau daftar tanya jawab.'],
            ['Bisakah membuat halaman untuk tiap cabang?', 'Bisa. Paket Free mencakup dua halaman bio; paket Starter sepuluh.'],
        ],
        'theme' => ['accent_color' => '#7c3aed', 'button_style' => 'rounded', 'background' => 'gradient', 'theme' => 'auto'],
        'example' => ['slug' => 'cerdasbareng', 'name' => 'Bimbel Cerdas Bareng', 'bio' => 'Les Matematika dan Bahasa Inggris SD–SMA di Bandar Lampung'],
        'blocks' => [
            ['type' => 'whatsapp', 'title' => 'Daftar les percobaan', 'message' => 'Halo, saya ingin daftar les percobaan.'],
            ['type' => 'schedule', 'title' => 'Jadwal kelas', 'items' => [
                ['when' => 'Senin & Rabu', 'what' => 'Matematika SMP, 16.00'],
                ['when' => 'Selasa & Kamis', 'what' => 'Bahasa Inggris SD, 16.00'],
                ['when' => 'Sabtu', 'what' => 'Persiapan UTBK, 09.00'],
            ]],
            ['type' => 'faq', 'title' => 'Sering ditanyakan', 'items' => [
                ['q' => 'Berapa biaya per bulan?', 'a' => 'Mulai dari Rp200.000 untuk 8 pertemuan.'],
                ['q' => 'Apakah bisa les di rumah?', 'a' => 'Bisa untuk wilayah Bandar Lampung dengan biaya transport tambahan.'],
            ]],
            ['type' => 'link', 'title' => 'Testimoni orang tua', 'icon' => 'heart'],
        ],
    ],

    'toko' => [
        'label' => 'UMKM, toko & jasa',
        'icon' => 'store',
        'summary' => 'Menu atau katalog, jam buka, lokasi, dan pesan.',
        'title' => 'Link Bio untuk UMKM, Toko Online, dan Jasa',
        'description' => 'Satu link untuk katalog, toko Shopee atau Tokopedia, jam buka, lokasi, dan pesanan lewat WhatsApp. Cocok untuk warung, butik, dan jasa.',
        'headline' => 'Etalase ringkas untuk usaha Anda',
        'intro' => 'Pasang di bio, kemasan, atau meja kasir lewat QR code. Pelanggan melihat menu, jam buka, dan lokasi lalu langsung memesan.',
        'features' => [
            ['store', 'Katalog & harga', 'Kartu produk dengan foto dan harga (paket Starter ke atas).'],
            ['clock', 'Jam buka', 'Blok jadwal untuk hari dan jam layanan.'],
            ['message-circle', 'Pesan via WhatsApp', 'Pelanggan memesan dengan pesan yang sudah terisi.'],
            ['qr-code', 'QR di meja & kemasan', 'Unduh QR code vektor yang tajam di ukuran berapa pun.'],
        ],
        'faq' => [
            ['Bisakah tombol menuju Google Maps?', 'Bisa. Tempel link lokasi Google Maps usaha Anda pada tombol link.'],
            ['Apakah pelanggan perlu memasang aplikasi?', 'Tidak. Halaman terbuka di browser HP mana pun.'],
        ],
        'theme' => ['accent_color' => '#6d28d9', 'button_style' => 'rounded', 'background' => 'gradient', 'theme' => 'auto'],
        'example' => ['slug' => 'kopitepirel', 'name' => 'Kopi Tepi Rel', 'bio' => 'Kopi dan roti rumahan, buka setiap hari'],
        'blocks' => [
            ['type' => 'whatsapp', 'title' => 'Pesan antar', 'message' => 'Halo, saya mau pesan: '],
            ['type' => 'product', 'title' => 'Es kopi susu gula aren', 'price' => 15000, 'cta' => 'Pesan', 'affiliate' => false],
            ['type' => 'schedule', 'title' => 'Jam buka', 'items' => [
                ['when' => 'Senin–Jumat', 'what' => '07.00–21.00'],
                ['when' => 'Sabtu–Minggu', 'what' => '08.00–23.00'],
            ]],
            ['type' => 'link', 'title' => 'Lokasi di Google Maps', 'icon' => 'map-pin'],
            ['type' => 'social', 'platforms' => ['instagram', 'tiktok', 'shopee']],
        ],
    ],

    'komunitas' => [
        'label' => 'Komunitas & acara',
        'icon' => 'users',
        'summary' => 'Agenda, pendaftaran, pengumuman, dan kontak panitia.',
        'title' => 'Link Bio untuk Komunitas, Organisasi, dan Acara',
        'description' => 'Agenda kegiatan, formulir pendaftaran, pengumuman, dan kontak panitia dalam satu halaman. Bagikan lewat QR code di poster acara.',
        'headline' => 'Satu link untuk acara dan anggota',
        'intro' => 'Poster cukup memuat satu QR code. Agenda, formulir, dan pengumuman bisa diperbarui tanpa mencetak ulang.',
        'features' => [
            ['calendar-check', 'Agenda', 'Jadwal kegiatan yang selalu terbaru.'],
            ['file-text', 'Pendaftaran', 'Tombol ke formulir peserta atau anggota baru.'],
            ['megaphone', 'Pengumuman', 'Perubahan lokasi atau waktu di bagian teratas.'],
            ['users', 'Kelola bersama', 'Undang pengurus lain sebagai editor (paket Premium).'],
        ],
        'faq' => [
            ['Bisakah dikelola beberapa orang?', 'Bisa pada paket Premium dengan peran admin, editor, atau viewer.'],
            ['Bisakah tautan pendaftaran ditutup otomatis?', 'Bisa dengan shortlink berjadwal kedaluwarsa, lalu pasang shortlink itu sebagai tombol.'],
        ],
        'theme' => ['accent_color' => '#a21caf', 'button_style' => 'rounded', 'background' => 'gradient', 'theme' => 'auto'],
        'example' => ['slug' => 'bacalampung', 'name' => 'Komunitas Baca Lampung', 'bio' => 'Diskusi buku setiap Sabtu sore'],
        'blocks' => [
            ['type' => 'announcement', 'title' => 'Diskusi buku bulan ini', 'text' => 'Sabtu pukul 16.00 di taman kota.'],
            ['type' => 'link', 'title' => 'Daftar hadir', 'icon' => 'file-text'],
            ['type' => 'schedule', 'title' => 'Agenda', 'items' => [
                ['when' => 'Minggu ke-1', 'what' => 'Diskusi buku fiksi'],
                ['when' => 'Minggu ke-3', 'what' => 'Lapak baca gratis'],
            ]],
            ['type' => 'whatsapp', 'title' => 'Hubungi panitia', 'message' => 'Halo, saya ingin bergabung.'],
            ['type' => 'social', 'platforms' => ['instagram', 'telegram']],
        ],
    ],
];
