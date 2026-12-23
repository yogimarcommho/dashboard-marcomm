<?php

namespace Database\Seeders;

/**
 * KPI 2027 sesuai dokumen KPI Tim Marcomm (versi Word terakhir + keputusan rapat).
 * parts: [label, satuan, target per bulan, arah (higher|lower), porsi, target khusus per bulan]
 */
class KpiData
{
    private const TAG = 0.6667;
    private const PAS = 0.3333;
    private const Q = '3,6,9,12';

    /** Sub-target yang diisi otomatis dari Meja Kerja (staf tetap bisa mengubah angkanya). */
    public const AUTO = [
        'kevin' => ['Video TAG' => 'log:konten_tag', 'Video PAS' => 'log:konten_pas', 'Leads TAG' => 'log:lead_tag', 'Leads PAS' => 'log:lead_pas'],
        'kelly' => ['Leads organik' => 'log:lead', 'Iklan berjalan + laporan' => 'log:iklan'],
        'bowo' => ['Job tepat SLA' => 'sla_rutin', 'Aset berstatus Aman' => 'aset_aman'],
        'rafi' => ['Senin dicek' => 'stok_senin', 'Restock tepat waktu' => 'tugas:restock', 'Reorder tepat waktu' => 'tugas:reorder', 'Update tepat waktu' => 'website'],
        'indah' => ['MOM tepat waktu' => 'mom', 'Review Palembang' => 'review:Palembang', 'Review Prabumulih' => 'review:Prabumulih', 'Review Muara Enim' => 'review:Muara Enim', 'Review Lahat' => 'review:Lahat'],
    ];

    public static function for(string $slug): array
    {
        return match ($slug) {
            'kevin' => self::kevin(),
            'kelly' => self::kelly(),
            'bowo' => self::bowo(),
            'rafi' => self::rafi(),
            'mutek' => self::mutek(),
            'indah' => self::indah(),
            default => [],
        };
    }

    private static function kevin(): array
    {
        return [
            ['name' => 'Output video', 'weight' => 30, 'target' => '5 video/minggu (3 TAG + 2 PAS)', 'measure' => 'Kalender konten vs posting aktual',
                'parts' => [['Video TAG', 'video', 13, 'higher', self::TAG], ['Video PAS', 'video', 9, 'higher', self::PAS]]],
            ['name' => 'Followers TikTok', 'weight' => 20, 'target' => 'TAG ±53/bulan (total 1.000), PAS ±35/bulan (total 600)', 'measure' => 'TikTok Analytics akhir bulan',
                'parts' => [['Followers baru TAG', 'followers', 53, 'higher', self::TAG], ['Followers baru PAS', 'followers', 35, 'higher', self::PAS]]],
            ['name' => 'Video FYP', 'weight' => 10, 'target' => 'TAG ≥2 video tembus 5K (S1)/10K (S2); PAS ≥1 tembus 3K/5K', 'measure' => 'Daftar video + traffic source',
                'parts' => [['Video FYP TAG', 'video', 2, 'higher', self::TAG], ['Video FYP PAS', 'video', 1, 'higher', self::PAS]]],
            ['name' => 'Total views TikTok', 'weight' => 15, 'target' => 'TAG 40.000/bulan; PAS 25.000/bulan', 'measure' => 'TikTok Analytics (Overview)',
                'parts' => [['Views TAG', 'views', 40000, 'higher', self::TAG], ['Views PAS', 'views', 25000, 'higher', self::PAS]]],
            ['name' => 'Share + save per 1.000 views', 'weight' => 5, 'target' => '≥ 9', 'measure' => '(share + save) ÷ views × 1.000',
                'parts' => [['Share + save /1.000 views', 'rasio', 9]]],
            ['name' => 'Komentar', 'weight' => 5, 'target' => 'TAG ≥20/bulan; PAS ≥10/bulan', 'measure' => 'TikTok Analytics',
                'parts' => [['Komentar TAG', 'komentar', 20, 'higher', self::TAG], ['Komentar PAS', 'komentar', 10, 'higher', self::PAS]]],
            ['name' => 'Leads TikTok', 'weight' => 5, 'target' => 'TAG 3 + PAS 1 per bulan', 'measure' => 'Log leads Kevin, dicek acak',
                'parts' => [['Leads TAG', 'lead', 3, 'higher', self::TAG], ['Leads PAS', 'lead', 1, 'higher', self::PAS]]],
            ['name' => 'Project KOL (bersama Kelly)', 'weight' => 5, 'target' => '1 KOL/bulan, brief H-7, views ≥2× rata-rata', 'measure' => 'Daftar KOL, brief, Analytics',
                'parts' => [['KOL terlaksana sesuai brief', 'KOL', 1]]],
            ['name' => 'Project mini drama', 'weight' => 5, 'target' => '1 project di Ramadhan 2027', 'measure' => 'Jadwal tayang vs aktual', 'months' => '3',
                'parts' => [['Mini drama tayang sesuai jadwal', 'project', 1]]],
        ];
    }

    private static function kelly(): array
    {
        return [
            ['name' => 'Followers Instagram', 'weight' => 15, 'target' => '±80 followers baru/bulan; total 5.000 Des 2027', 'measure' => 'Instagram Insights',
                'parts' => [['Followers baru', 'followers', 80]]],
            ['name' => 'Engagement rate', 'weight' => 10, 'target' => '≥ 2% per bulan', 'measure' => '(like+komentar+share+save) ÷ reach',
                'parts' => [['Engagement rate', '%', 2]]],
            ['name' => 'Share + save per 1.000 views', 'weight' => 5, 'target' => '≥ 7 (S1), ≥ 10 (S2)', 'measure' => '(share+save) ÷ views × 1.000',
                'parts' => [['Share + save /1.000 views', 'rasio', 7, 'higher', 1, '7-12:10']]],
            ['name' => 'Jangkauan ke orang baru', 'weight' => 5, 'target' => '≥ 50% reach dari non-followers', 'measure' => 'Insights',
                'parts' => [['Reach non-followers', '%', 50]]],
            ['name' => 'Skip rate Reels', 'weight' => 5, 'target' => 'Maksimal 70%', 'measure' => 'Insights Reels',
                'parts' => [['Skip rate', '%', 70, 'lower']]],
            ['name' => 'Konsistensi & kepatuhan', 'weight' => 5, 'target' => '1 post/hari; 0 pelanggaran', 'measure' => 'Rekap konten + Account Status',
                'parts' => [['Hari ada posting', '% hari', 100]]],
            ['name' => 'Leads IG organik', 'weight' => 5, 'target' => '1 lead/bulan', 'measure' => 'Log leads Kelly',
                'parts' => [['Leads organik', 'lead', 1]]],
            ['name' => 'Leads IG Ads', 'weight' => 10, 'target' => 'Q1 ≥6/bulan; Q2–Q4 ≥9/bulan', 'measure' => 'Label IG-ADS di Qontak (rekap Mutek)',
                'parts' => [['Leads IG Ads', 'lead', 6, 'higher', 1, '4-12:9']]],
            ['name' => 'Rutinitas & laporan iklan', 'weight' => 5, 'target' => '≥3 iklan/bulan (Rp50rb × 7 hari); laporan ≤3 hari kerja', 'measure' => 'Meta Ads Manager',
                'parts' => [['Iklan berjalan + laporan', 'iklan', 3]]],
            ['name' => 'Project KOL (bersama Kevin)', 'weight' => 10, 'target' => '1 KOL/bulan, brief H-7, views ≥2× rata-rata', 'measure' => 'Daftar KOL, brief, Insights',
                'parts' => [['KOL terlaksana sesuai brief', 'KOL', 1]]],
            ['name' => 'Centang biru: kelengkapan akun & dokumen', 'weight' => 5, 'target' => 'Selesai Q3 2027', 'measure' => 'Checklist roadmap tahap 1', 'months' => '9',
                'parts' => [['Checklist kelengkapan', '%', 100]]],
            ['name' => 'Centang biru: liputan media', 'weight' => 10, 'target' => '≥ 8 artikel paling lambat Sep 2027', 'measure' => 'Daftar URL artikel', 'months' => '9',
                'parts' => [['Artikel media (kumulatif)', 'artikel', 8]]],
            ['name' => 'Centang biru: penilaian kesiapan', 'weight' => 5, 'target' => 'Sep 2027, skor ≥ 85%', 'measure' => 'Self-assessment', 'months' => '9',
                'parts' => [['Skor kesiapan', '%', 85]]],
            ['name' => 'Centang biru: pengajuan', 'weight' => 5, 'target' => 'Diajukan Q4 2027', 'measure' => 'Bukti pengajuan', 'months' => '12',
                'parts' => [['Pengajuan terkirim', 'pengajuan', 1]]],
        ];
    }

    private static function bowo(): array
    {
        return [
            ['name' => 'SLA pekerjaan rutin (24 hari kerja)', 'weight' => 30, 'target' => '≥ 80% job selesai dari brief sampai foto implementasi', 'measure' => 'Tanggal brief vs foto implementasi',
                'parts' => [['Job tepat SLA', '% job', 80]]],
            ['name' => 'SLA project menengah (H-2 bulan)', 'weight' => 20, 'target' => '≥ 90% milestone tepat waktu', 'measure' => 'Timeline kick-off vs realisasi', 'months' => self::Q,
                'parts' => [['Milestone tepat waktu', '%', 90]]],
            ['name' => 'SLA project besar (H-3 bulan)', 'weight' => 20, 'target' => '≥ 90% milestone tepat waktu', 'measure' => 'Timeline kick-off vs realisasi', 'months' => self::Q,
                'parts' => [['Milestone tepat waktu', '%', 90]]],
            ['name' => 'Kepatuhan aset cabang', 'weight' => 20, 'target' => '95% aset berstatus Aman', 'measure' => 'Monitoring aset',
                'parts' => [['Aset berstatus Aman', '%', 95]]],
            ['name' => 'Update E-Catalogue', 'weight' => 10, 'target' => '≤ 5 hari kerja setelah perubahan harga/program', 'measure' => 'Tanggal pricelist vs update',
                'parts' => [['Update tepat waktu', '%', 100]]],
        ];
    }

    private static function rafi(): array
    {
        return [
            ['name' => 'Pemantauan stok souvenir', 'weight' => 10, 'target' => 'Stok dicek setiap Senin', 'measure' => 'Rekap mingguan',
                'parts' => [['Senin dicek', '%', 100]]],
            ['name' => 'Restock cabang', 'weight' => 10, 'target' => 'Item rutin ≤30% dikirim ≤3 hari kerja', 'measure' => 'Rekap Senin vs surat jalan',
                'parts' => [['Restock tepat waktu', '%', 100]]],
            ['name' => 'Reorder vendor & 0 stok habis', 'weight' => 10, 'target' => 'Stok global ≤40% diajukan ≤3 hari kerja', 'measure' => 'Memo pengajuan',
                'parts' => [['Reorder tepat waktu', '%', 100]]],
            ['name' => 'Pelaksanaan stock opname', 'weight' => 10, 'target' => '100% lokasi per kuartal', 'measure' => 'Berita acara', 'months' => self::Q,
                'parts' => [['Lokasi diopname', '%', 100]]],
            ['name' => 'Akurasi stok', 'weight' => 15, 'target' => 'Selisih ≤ 2%', 'measure' => 'Berita acara + log koreksi', 'months' => self::Q,
                'parts' => [['Selisih stok', '%', 2, 'lower']]],
            ['name' => 'Update website', 'weight' => 15, 'target' => '100% perubahan tayang ≤ 1 minggu', 'measure' => 'Tanggal perubahan vs tayang',
                'parts' => [['Update tepat waktu', '%', 100]]],
            ['name' => 'Leads website', 'weight' => 5, 'target' => '1–2 leads/bulan', 'measure' => 'Google Analytics + log leads',
                'parts' => [['Leads website', 'lead', 1]]],
            ['name' => 'Google Business Profile', 'weight' => 10, 'target' => '4 cabang dicek tiap bulan; update ≤2 hari kerja', 'measure' => 'Checklist bulanan',
                'parts' => [['Profil sesuai', '%', 100]]],
            ['name' => 'Project: Google Analytics', 'weight' => 5, 'target' => 'Terpasang minggu ke-3 Januari 2027', 'measure' => 'Akses GA aktif', 'months' => '1',
                'parts' => [['GA terpasang tepat waktu', 'project', 1]]],
            ['name' => 'Project sistem: ketepatan waktu', 'weight' => 10, 'target' => '≥ 80% project sesuai timeline', 'measure' => 'Daftar request', 'months' => self::Q,
                'parts' => [['Project tepat waktu', '%', 80]]],
        ];
    }

    private static function mutek(): array
    {
        return [
            ['name' => 'Kualitas data Top 100', 'weight' => 25, 'target' => 'Kelengkapan ≥ 80% dan No. HP valid ≥ 80%', 'measure' => 'Cek kelengkapan + status terkirim',
                'parts' => [['Kelengkapan data', '%', 80, 'higher', 0.5], ['No. HP valid', '%', 80, 'higher', 0.5]]],
            ['name' => 'Pertumbuhan dashboard customer journey', 'weight' => 30, 'target' => '+500 customer/bulan (data dasar lengkap)', 'measure' => 'Jumlah customer di dashboard',
                'parts' => [['Customer baru', 'customer', 500]]],
            ['name' => 'Ketepatan update database', 'weight' => 10, 'target' => 'Selesai setiap tanggal 7', 'measure' => 'Tanggal kirim',
                'parts' => [['Update tepat tanggal 7', '%', 100]]],
            ['name' => 'Kinerja WA Blast', 'weight' => 30, 'target' => 'Leads ≥5% (program), booking ≥10% (reminder), 100% admin terkirim', 'measure' => 'Laporan blast + funnel',
                'parts' => [['Program marketing: leads dari database', '%', 5, 'higher', 0.3333], ['After sales: booking dari reminder', '%', 10, 'higher', 0.3333], ['Admin: data terkirim', '%', 100, 'higher', 0.3334]]],
            ['name' => 'Label lead IG Ads & rekap', 'weight' => 5, 'target' => '100% chat IG Ads diberi label IG-ADS', 'measure' => 'Label Qontak + rekap',
                'parts' => [['Chat dilabeli', '%', 100]]],
        ];
    }

    private static function indah(): array
    {
        return [
            ['name' => 'Google Review baru', 'weight' => 10, 'target' => '10 review/bulan di Palembang, Prabumulih, Muara Enim, Lahat', 'measure' => 'Google Business Profile',
                'parts' => [['Review Palembang', 'review', 10, 'higher', 0.25], ['Review Prabumulih', 'review', 10, 'higher', 0.25], ['Review Muara Enim', 'review', 10, 'higher', 0.25], ['Review Lahat', 'review', 10, 'higher', 0.25]]],
            ['name' => 'Rating Google', 'weight' => 5, 'target' => 'Minimal 4,5 di keempat cabang', 'measure' => 'Rating terendah akhir bulan',
                'parts' => [['Rating terendah', 'bintang', 4.5]]],
            ['name' => 'Respons review', 'weight' => 5, 'target' => '100% dibalas ≤ 2×24 jam; negatif ditutup ≤ 10 hari', 'measure' => 'Log review',
                'parts' => [['Review dibalas tepat waktu', '%', 100]]],
            ['name' => 'Rencana gift ulang tahun', 'weight' => 15, 'target' => 'Disetujui paling lambat H-1 bulan', 'measure' => 'Dokumen rencana bulanan',
                'parts' => [['Rencana tepat waktu', 'rencana', 1]]],
            ['name' => 'Gift ulang tahun Top 100', 'weight' => 15, 'target' => '100% diserahkan di hari H (H+1 jika libur)', 'measure' => 'Bukti serah terima',
                'parts' => [['Gift tepat hari H', '%', 100]]],
            ['name' => 'Hampers hari raya Top 100', 'weight' => 10, 'target' => '100% sampai ≤ H-5', 'measure' => 'Daftar penerima vs tanggal kirim', 'months' => '2,3,5,12',
                'parts' => [['Hampers tepat waktu', '%', 100]]],
            ['name' => 'Maintenance aset customer', 'weight' => 5, 'target' => 'Audit per kuartal ≥ 90% sesuai; temuan ≤ 14 hari', 'measure' => 'Checklist + foto', 'months' => self::Q,
                'parts' => [['Item sesuai standar', '%', 90]]],
            ['name' => 'MOM monthly meeting', 'weight' => 10, 'target' => '100% MOM dibagikan ≤ H+7 hari kerja', 'measure' => 'Tanggal meeting vs kirim',
                'parts' => [['MOM tepat waktu', '%', 100]]],
            ['name' => 'Voice Real Customer', 'weight' => 5, 'target' => 'Sales 70% dari DO; After Sales 70% dari UE', 'measure' => 'Survei / VOC TAG',
                'parts' => [['VRC Sales', '% DO', 70, 'higher', 0.5], ['VRC After Sales', '% UE', 70, 'higher', 0.5]]],
            ['name' => 'Project: kalender event 2027', 'weight' => 15, 'target' => '≥ 80% event terlaksana sesuai jadwal', 'measure' => 'Kalender vs realisasi',
                'parts' => [['Event sesuai jadwal', '%', 80]]],
            ['name' => 'Project: standar fasilitas customer', 'weight' => 5, 'target' => 'Checklist standar sebelum Q1', 'measure' => 'Dokumen standar', 'months' => '3',
                'parts' => [['Standar selesai', 'project', 1]]],
        ];
    }
}
