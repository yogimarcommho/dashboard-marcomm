<?php

namespace Tests\Feature;

use App\Models\DesignJob;
use App\Models\Event;
use App\Models\LogEntry;
use App\Models\Meeting;
use App\Models\Report;
use App\Models\Souvenir;
use App\Models\SouvenirTypeChange;
use App\Models\StockUpload;
use App\Models\Task;
use App\Models\User;
use App\Services\AutoFill;
use App\Services\ReportBuilder;
use App\Services\WorkingDays;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MejaKerjaTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2027-03-15 09:00:00')); // Senin
        WorkingDays::flush();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function u(string $slug): User { return User::where('email', "$slug@marcomm.local")->first(); }

    private function xlsx(array $rows, string $name = 'stok.xlsx', bool $titleRow = true): UploadedFile
    {
        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $r = 1;
        if ($titleRow) {
            $sh->fromArray(['LAPORAN STOK SOUVENIR'], null, 'A1');
            $r = 2;
        }
        $sh->fromArray(['Cabang', 'Kode Items', 'Nama Items', 'Kategori', 'Stok Items'], null, 'A' . $r);
        $sh->fromArray($rows, null, 'A' . ($r + 1));
        $path = tempnam(sys_get_temp_dir(), 'stk') . '.xlsx';
        (new Xlsx($ss))->save($path);
        return new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_pages_render_for_all_roles(): void
    {
        $admin = $this->u('yogi');
        $this->actingAs($admin);
        foreach (['/meja-kerja', '/kalender', '/kalender?bulan=2027-04', '/kalender?orang=' . $this->u('kevin')->id, '/stok-souvenir', '/job-desain'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['kevin', 'kelly', 'bowo', 'rafi', 'mutek', 'indah'] as $s) {
            $this->get('/meja-kerja/' . $this->u($s)->id)->assertOk()->assertSee('lihat saja');
        }
        foreach (['kevin', 'kelly', 'bowo', 'rafi', 'mutek', 'indah'] as $s) {
            $u = $this->u($s);
            $this->actingAs($u);
            $this->get('/')->assertRedirect(route('workspace'));
            $this->get('/meja-kerja')->assertOk()->assertSee('Meja Kerja ' . $u->name);
            $this->get('/kalender')->assertOk();
            $this->get('/kalender?lihat=tim')->assertOk();
            $this->get('/meja-kerja/' . $admin->id)->assertForbidden();
            $this->get('/stok-souvenir')->assertStatus($s === 'rafi' ? 200 : 403);
        }
        $this->actingAs($this->u('bowo'))->get('/job-desain')->assertOk();
    }

    public function test_delegation_flow_with_update_and_extension(): void
    {
        $admin = $this->u('yogi');
        $kelly = $this->u('kelly');
        $this->actingAs($admin)->post('/tugas', ['title' => 'Konten ucapan Nyepi', 'assignee_id' => $kelly->id, 'due_date' => '2027-03-20', 'priority' => 'tinggi',
            'file' => UploadedFile::fake()->create('brief.pdf', 20, 'application/pdf')])->assertSessionHas('ok');
        $task = Task::where('title', 'Konten ucapan Nyepi')->firstOrFail();
        $this->assertSame('delegasi', $task->kind);
        $this->assertSame(1, $task->updates()->whereNotNull('path')->count());

        $this->actingAs($kelly)->get('/meja-kerja')->assertSee('Konten ucapan Nyepi')->assertSee('Dari Yogi');
        $this->get("/tugas/{$task->id}")->assertOk()->assertSee('brief.pdf');
        $this->post("/tugas/{$task->id}", ['status' => 'dikerjakan', 'body' => 'Sedang desain'])->assertSessionHas('ok');
        $this->post("/tugas/{$task->id}/mundur", ['ext_date' => '2027-03-24', 'ext_reason' => 'Tunggu foto'])->assertSessionHas('ok');
        $this->assertSame('menunggu', $task->fresh()->ext_status);

        $this->actingAs($this->u('kevin'))->get("/tugas/{$task->id}")->assertForbidden();
        $this->post("/tugas/{$task->id}/centang")->assertForbidden();

        $this->actingAs($admin)->get('/meja-kerja')->assertSee('Tunggu foto')->assertSee('Minta tenggat mundur');
        $this->get("/tugas/{$task->id}")->assertSee('Sedang desain');
        $this->post("/admin/tugas/{$task->id}/mundur", ['decision' => 'setuju'])->assertSessionHas('ok');
        $this->assertSame('2027-03-24', $task->fresh()->due_date->toDateString());

        $this->actingAs($kelly)->post("/tugas/{$task->id}/centang")->assertSessionHas('ok');
        $this->assertTrue($task->fresh()->isDone());
        $this->assertTrue($task->fresh()->onTime());
    }

    public function test_staff_personal_tasks(): void
    {
        $kevin = $this->u('kevin');
        $kelly = $this->u('kelly');
        $this->actingAs($kevin)->post('/tugas', ['title' => 'Ambil footage gathering', 'due_date' => '2027-03-17', 'assignee_id' => $kelly->id])->assertSessionHas('ok');
        $t = Task::where('title', 'Ambil footage gathering')->first();
        $this->assertSame($kevin->id, $t->assignee_id, 'staf tidak bisa memberi tugas ke orang lain');
        $this->assertSame('pribadi', $t->kind);
        $this->get('/meja-kerja')->assertSee('Di luar KPI');
        $this->actingAs($this->u('yogi'))->get('/meja-kerja')->assertOk();
        $this->actingAs($kevin)->delete("/tugas/{$t->id}")->assertRedirect(route('workspace'));
        $this->assertNull(Task::find($t->id));
    }

    public function test_bowo_brief_sla_flow(): void
    {
        $admin = $this->u('yogi');
        $bowo = $this->u('bowo');
        $this->actingAs($admin)->post('/tugas', ['title' => 'Backdrop pameran', 'assignee_id' => $bowo->id, 'sla_class' => 'rutin', 'branch' => 'Lubuk Linggau'])->assertSessionHas('ok');
        $job = DesignJob::firstOrFail();
        // 15 Mar + 24 hari kerja (Senin–Sabtu, 26 Mar libur) = 13 Apr
        $this->assertSame(WorkingDays::addWorkingDays(Carbon::parse('2027-03-15'), 24)->toDateString(), $job->deadline->toDateString());
        $this->assertSame(0, Task::count(), 'brief SLA menjadi job, bukan tugas biasa');
        $this->assertSame(2, $job->allowanceDays(), 'Lubuk Linggau +2 hari');

        $this->actingAs($bowo)->get('/meja-kerja')->assertSee('Backdrop pameran');
        foreach ([1, 2, 3] as $i) {
            $this->post("/job-desain/{$job->id}/tahap", ['stage' => 'approval'])->assertSessionHas('ok');
            $this->actingAs($admin)->post("/admin/job-desain/{$job->id}/review", ['decision' => 'revisi'])->assertSessionHas('ok');
            $this->actingAs($bowo);
        }
        $this->assertSame(3, $job->fresh()->revisions);
        $this->assertSame(3, $job->fresh()->allowanceDays());
        $this->post("/job-desain/{$job->id}/tahap", ['stage' => 'approval']);
        Carbon::setTestNow(Carbon::parse('2027-03-20 10:00')); // tunggu approval 5 hari kerja
        $this->actingAs($admin)->post("/admin/job-desain/{$job->id}/review", ['decision' => 'setuju']);
        $this->assertSame(3, $job->fresh()->approval_wait_days, '5 hari kerja tunggu - 2 = 3 tidak dihitung');

        $this->actingAs($this->u('kevin'))->post("/job-desain/{$job->id}/selesai", ['photo' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
        Carbon::setTestNow(Carbon::parse('2027-04-02 15:00'));
        $this->actingAs($bowo)->post("/job-desain/{$job->id}/selesai", ['photo' => UploadedFile::fake()->image('pasang.jpg')])->assertSessionHas('ok');
        $job->refresh();
        $this->assertSame('selesai', $job->stage);
        $this->assertTrue($job->onTime());
        $this->get("/job-desain/{$job->id}/file/foto")->assertOk();
        $this->assertSame(100.0, AutoFill::value('sla_rutin', $bowo, 2027, 4));
        $this->assertNull(AutoFill::value('sla_rutin', $bowo, 2027, 3));
    }

    public function test_meeting_creates_mom_task_with_deadline(): void
    {
        $admin = $this->u('yogi');
        $indah = $this->u('indah');
        $this->actingAs($admin)->post('/admin/meeting', ['title' => 'Monthly meeting', 'date' => '2027-03-17', 'pic_id' => $indah->id])->assertSessionHas('ok');
        $task = Task::whereNotNull('meeting_id')->firstOrFail();
        $this->assertSame('2027-03-25', $task->due_date->toDateString());
        $this->assertSame($indah->id, $task->assignee_id);

        $m = Meeting::first();
        $this->put("/admin/meeting/{$m->id}", ['date' => '2027-03-18'])->assertSessionHas('ok');
        $this->assertSame('2027-03-27', $task->fresh()->due_date->toDateString(), '18 Mar + 7 hari kerja (26 libur) = 27 Mar');

        $this->actingAs($indah)->post("/tugas/{$task->id}/centang")->assertRedirect(route('tasks.show', $task));
        $this->assertFalse($task->fresh()->isDone());
        $this->post("/tugas/{$task->id}", ['status' => 'selesai'])->assertSessionHas('error');
        Carbon::setTestNow(Carbon::parse('2027-03-24 10:00'));
        $this->post("/tugas/{$task->id}", ['status' => 'selesai', 'file' => UploadedFile::fake()->create('MOM.docx', 30)])->assertSessionHas('ok');
        $this->assertTrue($task->fresh()->isDone());
        $this->assertSame(100.0, AutoFill::value('mom', $indah, 2027, 3));
        $this->delete("/tugas/{$task->id}")->assertForbidden();
    }

    public function test_stock_upload_preview_confirm_tasks_and_type_change(): void
    {
        $rafi = $this->u('rafi');
        $admin = $this->u('yogi');
        $rows = [
            ['Lubuk Linggau', 'SV-PYG', 'Payung GR', 'Payung', 11],
            ['Betung', 'SV-PYG', 'Payung GR', 'Payung', 30],
            ['gudang ho', 'SV-KSG', 'Kaos GR', 'Apparel', 109],
            ['Prabumulih', 'SV-MAG', 'Mug Agya lama', 'Drinkware', 6],
        ];
        $this->actingAs($rafi)->post('/stok-souvenir/upload', ['file' => $this->xlsx($rows)])->assertRedirect(route('stock.index'));
        $up = StockUpload::firstOrFail();
        $this->assertSame('preview', $up->status);
        $this->assertSame('Gudang HO', $up->rows()->where('code', 'SV-KSG')->value('branch'));
        $this->get('/stok-souvenir')->assertOk()->assertSee('3 item baru');
        $this->post("/stok-souvenir/{$up->id}/simpan", ['types' => ['SV-PYG' => 'rutin', 'SV-KSG' => 'rutin', 'SV-MAG' => 'seasonal']])->assertSessionHas('ok');
        $this->assertSame(3, Souvenir::count());
        $this->assertSame(0, Task::count(), 'belum ada stok standar, belum ada tugas');

        $pyg = Souvenir::where('code', 'SV-PYG')->first();
        $ksg = Souvenir::where('code', 'SV-KSG')->first();
        $this->actingAs($admin)->get('/meja-kerja')->assertSee('belum punya stok standar');
        $this->put("/admin/souvenir/{$pyg->id}", ['name' => 'Payung GR', 'type' => 'rutin', 'branch_standard' => 40])->assertSessionHas('ok');
        $this->put("/admin/souvenir/{$ksg->id}", ['name' => 'Kaos GR', 'type' => 'rutin', 'branch_standard' => 50, 'global_standard' => 300, 'overrides' => ['Muratara' => 20]])->assertSessionHas('ok');
        $this->assertSame(20, $ksg->fresh()->standardFor('Muratara'));
        $this->put("/admin/souvenir/{$pyg->id}", ['name' => 'Payung GR', 'type' => 'rutin'])->assertSessionHas('error');

        // upload kedua → restock Linggau (11/40 = 27,5%) & reorder Kaos (109/300 = 36,3%)
        $this->actingAs($rafi)->post('/stok-souvenir/upload', ['file' => $this->xlsx($rows, 'stok2.xlsx', false)]);
        $up2 = StockUpload::where('status', 'preview')->firstOrFail();
        $this->post("/stok-souvenir/{$up2->id}/simpan")->assertSessionHas('ok');
        $this->assertSame(1, Task::where('system_key', 'like', 'restock:%')->count());
        $this->assertSame(1, Task::where('system_key', 'like', 'reorder:%')->count());
        $restock = Task::where('system_key', 'like', 'restock:%')->first();
        $this->assertSame('2027-03-18', $restock->due_date->toDateString());
        $this->get('/meja-kerja')->assertSee('Kirim restock Payung GR ke Lubuk Linggau');

        // upload ketiga: tidak dobel, item seasonal hilang → arsip
        $this->post('/stok-souvenir/upload', ['file' => $this->xlsx(array_slice($rows, 0, 3), 'stok3.xlsx')]);
        $this->get('/stok-souvenir')->assertSee('akan diarsipkan');
        $up3 = StockUpload::where('status', 'preview')->firstOrFail();
        $this->post("/stok-souvenir/{$up3->id}/simpan")->assertSessionHas('ok');
        $this->assertSame(2, Task::where('kind', 'sistem')->count());
        $this->assertSame('arsip', Souvenir::where('code', 'SV-MAG')->value('type'));

        $this->post("/tugas/{$restock->id}/centang");
        $this->assertSame(100.0, AutoFill::value('stok_senin', $rafi, 2027, 3) > 0 ? 100.0 : 0.0);

        // Rafi ajukan Kaos jadi seasonal → admin setujui → tugas reorder ditutup (tidak dihitung gagal)
        $this->post("/souvenir/{$ksg->id}/ajukan-jenis", ['to_type' => 'seasonal', 'reason' => 'Stok dihabiskan'])->assertSessionHas('ok');
        $change = SouvenirTypeChange::where('status', 'menunggu')->firstOrFail();
        $this->actingAs($admin)->post("/admin/souvenir-jenis/{$change->id}", ['decision' => 'setuju'])->assertSessionHas('ok');
        $this->assertSame('seasonal', $ksg->fresh()->type);
        $this->assertSame('batal', Task::where('system_key', 'like', 'reorder:%')->value('status'));
        Carbon::setTestNow(Carbon::parse('2027-03-31 10:00'));
        $this->assertSame(100.0, AutoFill::value('tugas:restock', $rafi, 2027, 3));
        $this->assertNull(AutoFill::value('tugas:reorder', $rafi, 2027, 3), 'reorder yang dibatalkan tidak dihitung');
    }

    public function test_stock_upload_rejects_bad_files_and_accepts_csv(): void
    {
        $rafi = $this->u('rafi');
        $this->actingAs($rafi)->post('/stok-souvenir/upload', ['file' => UploadedFile::fake()->create('foto.png', 10, 'image/png')])->assertSessionHasErrors('file');
        $csv = "Cabang,Kode Items,Nama Items,Kategori,Stok Items\nPalembang,SV-TMB,Tumbler GR,Drinkware,23\n";
        $path = tempnam(sys_get_temp_dir(), 'csv') . '.csv';
        file_put_contents($path, $csv);
        $this->post('/stok-souvenir/upload', ['file' => new UploadedFile($path, 'stok.csv', 'text/csv', null, true)])->assertSessionHas('ok');
        $bad = tempnam(sys_get_temp_dir(), 'csv') . '.csv';
        file_put_contents($bad, "a,b,c\n1,2,3\n");
        $this->post('/stok-souvenir/upload', ['file' => new UploadedFile($bad, 'salah.csv', 'text/csv', null, true)])->assertSessionHas('error');
        $up = StockUpload::where('status', 'preview')->first();
        $this->delete("/stok-souvenir/{$up->id}")->assertSessionHas('ok');
    }

    public function test_logs_feed_autofill_into_report(): void
    {
        $kevin = $this->u('kevin');
        $this->actingAs($kevin);
        $this->post('/catatan/konten', ['date' => '2027-03-10', 'title' => 'Tips mudik', 'data' => ['akun' => 'TAG', 'tahap' => 'Tayang']])->assertSessionHas('ok');
        $this->post('/catatan/konten', ['date' => '2027-03-11', 'title' => 'Draft', 'data' => ['akun' => 'TAG', 'tahap' => 'Edit']]);
        $this->post('/catatan/lead', ['date' => '2027-03-12', 'title' => 'Bpk. S', 'data' => ['akun' => 'PAS', 'no_hp' => '0812']]);
        $this->post('/catatan/konten', ['date' => '2027-03-10', 'title' => 'x', 'data' => ['akun' => 'XYZ']])->assertSessionHasErrors();
        $this->post('/catatan/iklan', ['date' => '2027-03-10', 'title' => 'x'])->assertNotFound();
        $this->assertSame(1.0, AutoFill::value('log:konten_tag', $kevin, 2027, 3));
        $this->assertSame(1.0, AutoFill::value('log:lead_pas', $kevin, 2027, 3));

        $draft = LogEntry::where('title', 'Draft')->first();
        $this->put("/catatan/item/{$draft->id}", ['field' => 'tahap', 'value' => 'Tayang'])->assertSessionHas('ok');
        $this->assertSame(2.0, AutoFill::value('log:konten_tag', $kevin, 2027, 3));

        $this->get('/laporan/3')->assertOk()->assertSee('otomatis dari Meja Kerja');
        $report = Report::where(['user_id' => $kevin->id, 'month' => 3])->first();
        $video = $report->items->first(fn ($i) => $i->part->label === 'Video TAG');
        $this->assertSame(2.0, $video->actual);

        $this->post('/catatan/konten', ['date' => '2027-03-13', 'title' => 'Baru', 'data' => ['akun' => 'TAG', 'tahap' => 'Tayang']]);
        $this->post('/laporan/3', ['items' => [], 'action' => 'autofill'])->assertSessionHas('ok');
        $this->assertSame(3.0, $video->fresh()->actual);

        $this->actingAs($this->u('kelly'))->delete("/catatan/item/{$draft->id}")->assertForbidden();
        $this->actingAs($kevin)->delete("/catatan/item/{$draft->id}")->assertSessionHas('ok');
    }

    public function test_calendar_scope_and_events(): void
    {
        $admin = $this->u('yogi');
        $kevin = $this->u('kevin');
        $kelly = $this->u('kelly');
        $this->actingAs($admin)->post('/tugas', ['title' => 'Tugas rahasia Kelly', 'assignee_id' => $kelly->id, 'due_date' => '2027-03-19']);
        $this->post('/kalender', ['title' => 'Pameran PTC', 'date' => '2027-03-20'])->assertSessionHas('ok');
        $this->get('/kalender?bulan=2027-03')->assertSee('Hari Suci Nyepi')->assertSee('Kelly: Tugas rahasia Kelly')->assertSee('Pameran PTC');

        $this->actingAs($kevin)->get('/kalender?bulan=2027-03&lihat=saya')->assertDontSee('Tugas rahasia Kelly')->assertSee('Pameran PTC');
        $this->get('/kalender?bulan=2027-03&lihat=tim')->assertSee('Tugas rahasia Kelly');
        $this->post('/kalender', ['title' => 'Syuting', 'date' => '2027-03-22', 'user_id' => $kelly->id]);
        $ev = Event::where('title', 'Syuting')->first();
        $this->assertSame($kevin->id, $ev->user_id, 'staf hanya menambah kegiatan untuk dirinya');
        $team = Event::where('title', 'Pameran PTC')->first();
        $this->delete("/kalender/{$team->id}")->assertForbidden();
        $this->delete("/kalender/{$ev->id}")->assertSessionHas('ok');
    }

    public function test_upgrade_migration_sets_workspace_and_auto_source(): void
    {
        $this->assertSame('rafi', $this->u('rafi')->workspace);
        $this->assertDatabaseHas('kpi_parts', ['label' => 'MOM tepat waktu', 'auto_source' => 'mom']);
        $this->assertDatabaseHas('kpi_parts', ['label' => 'Job tepat SLA', 'auto_source' => 'sla_rutin']);
    }
}
