<?php

namespace Database\Seeders;

use App\Models\Holiday;
use App\Models\Kpi;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Aman dijalankan berulang: data yang sudah ada tidak ditimpa.
        foreach (Setting::DEFAULTS as $key => $value) {
            if (!Setting::where('key', $key)->exists()) {
                Setting::put($key, $value);
            }
        }

        $this->holidays();

        $password = 'marcomm2027';

        User::firstOrCreate(['email' => 'yogi@marcomm.local'], [
            'name' => 'Yogi', 'password' => $password, 'role' => 'admin',
            'position' => 'Head Marketing', 'color' => '#EB0A1E', 'sort' => 0,
        ]);

        $staff = [
            ['Kevin', 'kevin', 'Content Creator TikTok TAG & PAS', '#C8001A'],
            ['Kelly', 'kelly', 'Desain Digital · Instagram TAG', '#1F5FAE'],
            ['Bowo', 'bowo', 'Desain Hardcopy · Aset Cabang', '#D98A00'],
            ['Rafi', 'rafi', 'IT · Website · Souvenir', '#14857A'],
            ['Mutek', 'mutek', 'Database · WA Blast', '#6B4BC8'],
            ['Indah', 'indah', 'Concierge', '#2E8B4A'],
        ];
        foreach ($staff as $i => [$name, $slug, $position, $color]) {
            $user = User::firstOrCreate(['email' => "$slug@marcomm.local"], [
                'name' => $name, 'password' => $password, 'role' => 'staff',
                'position' => $position, 'color' => $color, 'sort' => $i + 1, 'workspace' => $slug,
            ]);
            if ($user->kpis()->count() === 0) {
                $this->kpis($user, KpiData::for($slug));
            }
        }

        User::firstOrCreate(['email' => 'muti@marcomm.local'], [
            'name' => 'Muti', 'password' => $password, 'role' => 'staff',
            'position' => 'Telemarketing (KPI belum disusun)', 'color' => '#9AA1AC', 'sort' => 7, 'is_active' => false,
        ]);
    }

    private function kpis(User $user, array $rows): void
    {
        foreach ($rows as $i => $row) {
            $kpi = Kpi::create([
                'user_id' => $user->id,
                'name' => $row['name'],
                'weight' => $row['weight'],
                'target_text' => $row['target'],
                'measure_text' => $row['measure'] ?? null,
                'months' => $row['months'] ?? '1,2,3,4,5,6,7,8,9,10,11,12',
                'sort' => $i + 1,
            ]);
            foreach ($row['parts'] as $j => $p) {
                $kpi->parts()->create([
                    'label' => $p[0],
                    'unit' => $p[1],
                    'target' => $p[2],
                    'direction' => $p[3] ?? 'higher',
                    'share' => $p[4] ?? 1,
                    'target_overrides' => $p[5] ?? null,
                    'sort' => $j + 1,
                    'auto_source' => KpiData::AUTO[$user->workspace][$p[0]] ?? null,
                ]);
            }
        }
    }

    private function holidays(): void
    {
        $list = [
            '2027-01-01' => 'Tahun Baru Masehi',
            '2027-01-05' => "Isra Mi'raj Nabi Muhammad SAW",
            '2027-02-06' => 'Tahun Baru Imlek',
            '2027-03-08' => 'Hari Suci Nyepi',
            '2027-03-09' => 'Cuti Bersama',
            '2027-03-10' => 'Hari Raya Idul Fitri',
            '2027-03-11' => 'Hari Raya Idul Fitri',
            '2027-03-26' => 'Wafatnya Isa Al Masih',
            '2027-03-28' => 'Kebangkitan Isa Al Masih (Paskah)',
            '2027-05-01' => 'Hari Buruh',
            '2027-05-06' => 'Kenaikan Isa Al Masih',
            '2027-05-17' => 'Hari Raya Idul Adha',
            '2027-05-20' => 'Hari Waisak',
            '2027-06-01' => 'Hari Lahir Pancasila',
            '2027-06-06' => 'Tahun Baru Islam',
            '2027-08-15' => 'Maulid Nabi Muhammad SAW',
            '2027-08-17' => 'Hari Kemerdekaan Indonesia',
            '2027-12-25' => 'Hari Natal',
            '2027-12-26' => "Isra Mi'raj Nabi Muhammad SAW",
        ];
        if (Holiday::count() > 0) {
            return;
        }
        foreach ($list as $date => $name) {
            Holiday::create(['date' => $date, 'name' => $name]);
        }
    }
}
