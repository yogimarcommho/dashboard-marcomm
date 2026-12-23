<?php

namespace Tests\Feature;

use App\Models\Appraisal;
use App\Models\Report;
use App\Models\User;
use App\Services\AppraisalData;
use App\Services\ReportBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenilaianTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function u(string $slug): User { return User::where('email', "$slug@marcomm.local")->first(); }

    /** Isi laporan 12 bulan dengan faktor pencapaian tertentu. */
    private function fillYear(User $u, float $factor): void
    {
        foreach (range(1, 12) as $m) {
            $r = ReportBuilder::ensure($u, 2027, $m);
            foreach ($r->items as $i) {
                $i->actual = $i->part->direction === 'lower' ? $i->target / $factor : $i->target * $factor;
                $i->save();
            }
            ReportBuilder::recalc($r);
            $r->update(['status' => 'approved', 'submitted_at' => now()->setDate(2027, $m, 28)]);
        }
    }

    public function test_appraisal_flow_and_pdf(): void
    {
        $kelly = $this->u('kelly');
        $admin = $this->u('yogi');
        $this->fillYear($kelly, 1.05);

        $d = AppraisalData::build($kelly, 2027);
        $this->assertEqualsWithDelta(105, $d['periods']['year'], 0.01);
        $this->assertSame(12, $d['reportCount']);
        $this->assertNotEmpty($d['heat']);

        $this->actingAs($admin)->get('/admin/penilaian')->assertOk()->assertSee('Kelly');
        $this->get("/admin/penilaian/{$kelly->id}")->assertOk()->assertSee('Peta pencapaian KPI')->assertSee('Followers Instagram');

        $this->post("/admin/penilaian/{$kelly->id}", ['action' => 'final'])->assertSessionHas('error');
        $this->post("/admin/penilaian/{$kelly->id}", ['action' => 'save', 'strengths' => 'Konsisten', 'final_grade' => 'A+', 'notes' => 'Inisiatif tinggi'])->assertSessionHas('ok');
        $a = Appraisal::where('user_id', $kelly->id)->first();
        $this->assertSame('draft', $a->status);
        $this->assertSame('A', $a->system_grade);
        $this->assertSame('A+', $a->grade());

        $this->post("/admin/penilaian/{$kelly->id}", ['action' => 'save', 'final_grade' => 'Z'])->assertSessionHasErrors('final_grade');

        // staf belum bisa melihat sebelum final
        $this->actingAs($kelly)->get("/penilaian/{$kelly->id}/pdf")->assertForbidden();
        $this->get('/performa')->assertDontSee('Penilaian akhir 2027');

        $this->actingAs($admin)->post("/admin/penilaian/{$kelly->id}", ['action' => 'final', 'final_grade' => 'A+', 'recommendation' => 'Layak dipertimbangkan promosi / kenaikan', 'strengths' => 'Konsisten'])->assertSessionHas('ok');
        $this->assertTrue($a->fresh()->isFinal());
        $this->post("/admin/penilaian/{$kelly->id}", ['action' => 'save', 'notes' => 'ubah'])->assertSessionHas('error');

        $res = $this->get("/penilaian/{$kelly->id}/pdf");
        $res->assertOk();
        $this->assertStringContainsString('application/pdf', $res->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());

        $this->actingAs($kelly)->get('/performa')->assertSee('Penilaian akhir 2027: Nilai A+');
        $this->get("/penilaian/{$kelly->id}/pdf")->assertOk();
        $this->get('/admin/penilaian')->assertForbidden();
        $this->actingAs($this->u('kevin'))->get("/penilaian/{$kelly->id}/pdf")->assertForbidden();

        $this->actingAs($admin)->post("/admin/penilaian/{$kelly->id}", ['action' => 'reopen'])->assertSessionHas('ok');
        $this->assertSame('draft', $a->fresh()->status);
    }

    public function test_appraisal_pages_work_without_any_data(): void
    {
        $admin = $this->u('yogi');
        $this->actingAs($admin)->get('/admin/penilaian')->assertOk();
        foreach (['kevin', 'kelly', 'bowo', 'rafi', 'mutek', 'indah'] as $s) {
            $u = $this->u($s);
            $this->get("/admin/penilaian/{$u->id}")->assertOk();
            $this->get("/penilaian/{$u->id}/pdf")->assertOk();
        }
        $this->get("/admin/penilaian/{$admin->id}")->assertNotFound();
    }

    public function test_low_scores_give_improvement_suggestions(): void
    {
        $bowo = $this->u('bowo');
        $this->fillYear($bowo, 0.75);
        $d = AppraisalData::build($bowo, 2027);
        $this->assertSame('C', \App\Services\Scoring::grade($d['periods']['year']));
        $s = AppraisalData::suggestions($d);
        $this->assertStringContainsString('Masih di bawah target', $s['improvements']);
        $this->assertSame('', $s['strengths']);
    }
}
