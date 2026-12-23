<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\Kpi;
use App\Models\Report;
use App\Models\User;
use App\Services\Scoring;
use App\Services\WorkingDays;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlurKpiTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function admin(): User { return User::where('email', 'yogi@marcomm.local')->first(); }
    private function staff(string $slug): User { return User::where('email', "$slug@marcomm.local")->first(); }

    public function test_login_page_and_login_flow(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Masuk');
        $this->post('/login', ['email' => 'yogi@marcomm.local', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'yogi@marcomm.local', 'password' => 'marcomm2027'])->assertRedirect('/');
        $this->get('/')->assertRedirect(route('workspace'));
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', ['email' => 'muti@marcomm.local', 'password' => 'marcomm2027'])->assertSessionHasErrors('email');
    }

    public function test_seed_weights_total_100(): void
    {
        foreach (['kevin', 'kelly', 'bowo', 'rafi', 'mutek', 'indah'] as $s) {
            $this->assertEqualsWithDelta(100, Kpi::where('user_id', $this->staff($s)->id)->sum('weight'), 0.01, $s);
        }
        $this->assertSame(19, Holiday::count());
    }

    public function test_every_page_renders_for_each_role(): void
    {
        $admin = $this->admin();
        $kelly = $this->staff('kelly');
        $this->actingAs($admin);
        foreach (['/admin/dashboard', '/admin/review', '/admin/review?status=semua', '/admin/rekap', '/admin/master', "/admin/master/kpi/{$kelly->id}", "/performa/{$kelly->id}", '/performa', '/kata-sandi'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/laporan')->assertForbidden();

        foreach (['kevin', 'kelly', 'bowo', 'rafi', 'mutek', 'indah'] as $s) {
            $u = $this->staff($s);
            $this->actingAs($u);
            $this->get('/')->assertRedirect(route('workspace'));
            $this->get('/performa')->assertOk()->assertSee('Performa Saya');
            $this->get('/laporan')->assertOk();
            foreach (range(1, 12) as $m) {
                $this->get("/laporan/$m")->assertOk();
            }
            $this->get('/admin/dashboard')->assertForbidden();
            $this->get("/performa/{$admin->id}")->assertForbidden();
        }
    }

    public function test_staff_fill_upload_submit_and_admin_review(): void
    {
        Storage::fake('local');
        $kelly = $this->staff('kelly');
        $this->actingAs($kelly)->get('/laporan/3')->assertOk()->assertSee('Followers Instagram')->assertDontSee('Centang biru: pengajuan');

        $report = Report::where(['user_id' => $kelly->id, 'month' => 3])->firstOrFail();
        $items = [];
        foreach ($report->items as $i) {
            $items[$i->id] = ['actual' => (string) $i->target, 'note' => 'ok'];
        }
        // contoh: skip rate 74 (lebih buruk dari maks 70), ER pakai koma
        $skip = $report->items->first(fn ($i) => $i->part->label === 'Skip rate');
        $er = $report->items->first(fn ($i) => $i->part->label === 'Engagement rate');
        $items[$skip->id]['actual'] = '74';
        $items[$er->id]['actual'] = '2,1';

        $this->post('/laporan/3', ['items' => $items, 'action' => 'save'])->assertRedirect()->assertSessionHas('ok');
        $this->assertEqualsWithDelta(2.1, $er->fresh()->actual, 0.001);

        $kpiId = $report->items->first()->kpi_id;
        $this->post("/laporan/{$report->id}/bukti/{$kpiId}", ['files' => [UploadedFile::fake()->image('insights.png')]])->assertSessionHas('ok');
        // unggah lewat form laporan sekaligus menyimpan angka
        $this->post('/laporan/3', ['items' => $items, 'action' => 'save', 'files' => [$kpiId => [UploadedFile::fake()->create('rekap.pdf', 50, 'application/pdf')]]])->assertSessionHas('ok');
        $this->assertSame(2, $report->evidences()->count());
        $this->post('/laporan/3', ['items' => $items, 'action' => 'save', 'files' => [$kpiId => [UploadedFile::fake()->create('virus.exe', 5)]]])->assertSessionHasErrors();
        $ev = $report->evidences()->first();
        $this->assertNotNull($ev);
        $this->get("/bukti/{$ev->id}")->assertOk();

        // submit dengan satu angka kosong ditolak
        $items2 = $items; $items2[$er->id]['actual'] = '';
        $this->post('/laporan/3', ['items' => $items2, 'action' => 'submit'])->assertSessionHas('error');
        $this->post('/laporan/3', ['items' => $items, 'action' => 'submit'])->assertSessionHas('ok');
        $report->refresh();
        $this->assertSame('submitted', $report->status);
        $this->assertGreaterThan(90, $report->score);
        $this->assertLessThanOrEqual(120, $report->score);

        // tidak bisa diubah setelah submit
        $this->post('/laporan/3', ['items' => $items, 'action' => 'save'])->assertForbidden();

        // staf lain tidak bisa lihat bukti
        $this->actingAs($this->staff('kevin'))->get("/bukti/{$ev->id}")->assertForbidden();

        // admin minta revisi untuk 1 KPI
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/dashboard?bulan=3')->assertOk()->assertSee('Kelly');
        $this->get("/admin/review/{$report->id}")->assertOk()->assertSee('insights.png');
        $decision = [];
        foreach ($report->items->unique('kpi_id') as $i) { $decision[$i->kpi_id] = 'approved'; }
        $decision[$skip->kpi_id] = 'revision';
        $this->post("/admin/review/{$report->id}", ['decision' => $decision, 'note' => [$skip->kpi_id => 'Cek ulang skip rate']])->assertRedirect(route('admin.review.index'));
        $this->assertSame('revision', $report->fresh()->status);

        // staf revisi lalu submit ulang
        $this->actingAs($kelly)->get('/laporan/3')->assertSee('Perlu revisi')->assertSee('Cek ulang skip rate');
        $items[$skip->id]['actual'] = '65';
        $this->post('/laporan/3', ['items' => $items, 'action' => 'submit'])->assertSessionHas('ok');
        $this->assertSame('submitted', $report->fresh()->status);

        // admin approve semua
        $this->actingAs($admin)->post("/admin/review/{$report->id}", ['approve_all' => 1])->assertRedirect();
        $this->assertSame('approved', $report->fresh()->status);
        $this->get('/admin/rekap')->assertOk();
        $this->get("/performa/{$kelly->id}?bulan=3")->assertOk()->assertSee('Rincian KPI Maret');
    }

    public function test_scoring_rules(): void
    {
        $this->assertSame(120.0, Scoring::partAchievement(200, 100, 'higher'));
        $this->assertSame(50.0, Scoring::partAchievement(50, 100, 'higher'));
        $this->assertEqualsWithDelta(94.59, Scoring::partAchievement(74, 70, 'lower'), 0.01);
        $this->assertSame(120.0, Scoring::partAchievement(0, 2, 'lower'));
        $this->assertSame(0.0, Scoring::partAchievement(null, 10, 'higher'));
        $this->assertSame('A+', Scoring::grade(110));
        $this->assertSame('A+', Scoring::grade(109.6));
        $this->assertSame('A', Scoring::grade(100));
        $this->assertSame('B', Scoring::grade(98));
        $this->assertSame('B-', Scoring::grade(88));
        $this->assertSame('C', Scoring::grade(75));
        $this->assertSame('D', Scoring::grade(65));
        $p = Scoring::periodScores([1 => 100, 2 => 90, 3 => null, 4 => 110] + array_fill(5, 8, null));
        $this->assertSame(95.0, $p['q'][1]);
        $this->assertSame(110.0, $p['q'][2]);
        $this->assertSame(102.5, $p['year']);
    }

    public function test_target_overrides_and_months(): void
    {
        $kelly = $this->staff('kelly');
        $ads = Kpi::where('user_id', $kelly->id)->where('name', 'Leads IG Ads')->first()->parts->first();
        $this->assertSame(6.0, $ads->targetFor(3));
        $this->assertSame(9.0, $ads->targetFor(4));
        $months9 = Scoring::assessedKpis($kelly, 9)->pluck('name');
        $this->assertTrue($months9->contains('Centang biru: liputan media'));
        $this->assertFalse(Scoring::assessedKpis($kelly, 8)->pluck('name')->contains('Centang biru: liputan media'));
    }

    public function test_working_days_skip_sunday_and_holidays(): void
    {
        // meeting 17 Mar 2027 + 7 hari kerja: 18,19,20,22,23,24,25 (26 libur) => 25 Mar
        $this->assertSame('2027-03-25', WorkingDays::addWorkingDays(Carbon::parse('2027-03-17'), 7)->toDateString());
        // 5 Mar + 3 hari kerja: 6 (Sab), 8-11 libur, 12 Jum, 13 Sab => 13 Mar
        $this->assertSame('2027-03-13', WorkingDays::addWorkingDays(Carbon::parse('2027-03-05'), 3)->toDateString());
        $this->assertSame(7, WorkingDays::between(Carbon::parse('2027-03-17'), Carbon::parse('2027-03-25')));
    }

    public function test_master_kpi_settings_holidays_users(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $kevin = $this->staff('kevin');
        $kpi = Kpi::with('parts')->where('user_id', $kevin->id)->first();
        $parts = [];
        foreach ($kpi->parts as $p) {
            $parts[$p->id] = ['label' => $p->label, 'unit' => $p->unit, 'target' => 14, 'direction' => 'higher', 'share' => $p->share, 'target_overrides' => '7-12:15'];
        }
        $this->put("/admin/master/kpi/item/{$kpi->id}", [
            'name' => 'Output video', 'weight' => 30, 'target_text' => 'x', 'months' => range(1, 12), 'is_active' => 1, 'parts' => $parts,
            'new_part' => ['label' => 'Video Reels', 'target' => 2, 'direction' => 'higher', 'share' => 0.1],
        ])->assertRedirect()->assertSessionHas('ok');
        $this->assertSame(3, $kpi->parts()->count());
        $this->assertSame(15.0, $kpi->parts()->first()->targetFor(8));

        $this->put("/admin/master/kpi/item/{$kpi->id}", [
            'name' => 'Output video', 'weight' => 30, 'months' => [1], 'parts' => [$kpi->parts()->first()->id => ['label' => 'a', 'target' => 1, 'direction' => 'higher', 'share' => 1, 'target_overrides' => 'salah']],
        ])->assertSessionHasErrors();

        $this->post("/admin/master/kpi/{$kevin->id}", ['name' => 'KPI uji', 'weight' => 0, 'part_label' => 'Uji', 'part_target' => 1, 'part_direction' => 'higher'])->assertSessionHas('ok');
        $new = Kpi::where('name', 'KPI uji')->first();
        $this->delete("/admin/master/kpi/item/{$new->id}")->assertRedirect();
        $this->assertNull(Kpi::find($new->id));

        $this->put('/admin/master/pengaturan', ['year' => 2027, 'submit_day' => 5, 'review_day' => 15, 'achievement_cap' => 120, 'grade_scale' => 'A+:110,A:100,B:90,B-:80,C:70,D:0'])->assertSessionHas('ok');
        $this->put('/admin/master/pengaturan', ['year' => 2027, 'submit_day' => 5, 'review_day' => 15, 'achievement_cap' => 120, 'grade_scale' => 'salah'])->assertSessionHasErrors('grade_scale');

        $this->post('/admin/master/libur', ['date' => '2027-04-10', 'name' => 'Cuti tambahan'])->assertSessionHas('ok');
        $this->post('/admin/master/libur', ['date' => '2027-04-10', 'name' => 'Dobel'])->assertSessionHasErrors('date');
        $h = Holiday::where('date', '2027-04-10')->first();
        $this->delete("/admin/master/libur/{$h->id}")->assertSessionHas('ok');

        $this->post('/admin/master/pengguna', ['name' => 'Budi', 'email' => 'budi@marcomm.local', 'role' => 'staff', 'password' => 'rahasia123'])->assertSessionHas('ok');
        $budi = User::where('email', 'budi@marcomm.local')->first();
        $this->put("/admin/master/pengguna/{$budi->id}", ['name' => 'Budi S', 'email' => 'budi@marcomm.local', 'role' => 'staff', 'is_active' => 1])->assertSessionHas('ok');
        $this->put("/admin/master/pengguna/{$admin->id}", ['name' => 'Yogi', 'email' => 'yogi@marcomm.local', 'role' => 'staff'])->assertSessionHas('error');
        $this->get('/admin/master')->assertOk()->assertSee('Budi S');
    }

    public function test_change_password(): void
    {
        $u = $this->staff('rafi');
        $this->actingAs($u)->put('/kata-sandi', ['current_password' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertSessionHasErrors('current_password');
        $this->put('/kata-sandi', ['current_password' => 'marcomm2027', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertSessionHas('ok');
        $this->post('/logout');
        $this->post('/login', ['email' => 'rafi@marcomm.local', 'password' => 'baru12345'])->assertRedirect('/');
    }
}
