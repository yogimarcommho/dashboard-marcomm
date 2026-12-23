<?php

/*
| Jenis catatan harian di Meja Kerja per profil.
| field: [label, tipe (text|number|date|select|url), pilihan (untuk select)]
| Kolom pertama selalu "Judul" dan "Tanggal" (otomatis).
*/

$cabang = ['Palembang', 'Betung', 'Prabumulih', 'Muara Enim', 'Lahat', 'Lubuk Linggau', 'Muratara'];
$cabangReview = ['Palembang', 'Prabumulih', 'Muara Enim', 'Lahat'];

return [
    'branches' => $cabang,
    'stock_branches' => array_merge($cabang, ['Gudang HO']),
    'far_branches' => ['Lubuk Linggau', 'Muratara'],

    'types' => [
        'kevin' => [
            'konten' => ['label' => 'Jadwal konten', 'title' => 'Judul konten', 'fields' => [
                'akun' => ['Akun', 'select', ['TAG', 'PAS']],
                'tahap' => ['Tahap', 'select', ['Ide', 'Syuting', 'Edit', 'Tayang']],
                'link' => ['Link', 'url'],
            ]],
            'lead' => ['label' => 'Log leads TikTok', 'title' => 'Nama calon customer', 'fields' => [
                'akun' => ['Akun', 'select', ['TAG', 'PAS']],
                'no_hp' => ['No. HP', 'text'],
                'kebutuhan' => ['Kebutuhan', 'text'],
                'penerima' => ['Diteruskan ke sales/SA', 'text'],
            ]],
        ],
        'kelly' => [
            'konten' => ['label' => 'Jadwal posting', 'title' => 'Judul posting', 'fields' => [
                'format' => ['Format', 'select', ['Reels', 'Carousel', 'Foto', 'Story']],
                'tahap' => ['Tahap', 'select', ['Ide', 'Produksi', 'Tayang']],
                'link' => ['Link', 'url'],
            ]],
            'iklan' => ['label' => 'Iklan Instagram', 'title' => 'Kode campaign', 'fields' => [
                'selesai' => ['Tanggal selesai', 'date'],
                'biaya' => ['Biaya (Rp)', 'number'],
                'laporan' => ['Laporan', 'select', ['Belum', 'Terunggah']],
            ]],
            'lead' => ['label' => 'Log leads organik', 'title' => 'Nama calon customer', 'fields' => [
                'no_hp' => ['No. HP', 'text'],
                'kebutuhan' => ['Kebutuhan', 'text'],
                'penerima' => ['Diteruskan ke sales/SA', 'text'],
            ]],
            'artikel' => ['label' => 'Liputan media (centang biru)', 'title' => 'Judul artikel', 'fields' => [
                'media' => ['Nama media', 'text'],
                'link' => ['URL', 'url'],
            ]],
        ],
        'bowo' => [
            'aset' => ['label' => 'Monitoring aset cabang', 'title' => 'Nama aset', 'fields' => [
                'cabang' => ['Cabang', 'select', $cabang],
                'kondisi' => ['Kondisi', 'select', ['Aman', 'Pudar', 'Rusak', 'Hilang']],
                'tindakan' => ['Tindakan', 'text'],
            ]],
        ],
        'rafi' => [
            'website' => ['label' => 'Update website', 'title' => 'Materi yang berubah', 'fields' => [
                'tayang' => ['Tanggal tayang', 'date'],
                'link' => ['Link halaman', 'url'],
            ]],
        ],
        'mutek' => [
            'blast' => ['label' => 'Jadwal & hasil WA blast', 'title' => 'Nama campaign', 'fields' => [
                'jenis' => ['Jenis', 'select', ['Program marketing', 'After sales · reminder', 'After sales · program', 'Admin']],
                'terkirim' => ['Terkirim', 'number'],
                'dibaca' => ['Dibaca', 'number'],
                'tertarik' => ['Tertarik / leads', 'number'],
                'booking' => ['Booking', 'number'],
            ]],
        ],
        'indah' => [
            'review' => ['label' => 'Google Review', 'title' => 'Ringkasan review', 'fields' => [
                'cabang' => ['Cabang', 'select', $cabangReview],
                'rating' => ['Rating', 'select', ['5', '4', '3', '2', '1']],
                'dibalas' => ['Tanggal dibalas', 'date'],
            ]],
            'gift' => ['label' => 'Gift ulang tahun Top 100', 'title' => 'Nama customer', 'fields' => [
                'hobi' => ['Hobi', 'text'],
                'gift' => ['Gift', 'text'],
                'diserahkan' => ['Tanggal diserahkan', 'date'],
            ]],
        ],
    ],
];
