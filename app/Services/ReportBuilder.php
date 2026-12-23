<?php

namespace App\Services;

use App\Models\Report;
use App\Models\ReportItem;
use App\Models\User;

class ReportBuilder
{
    /** Ambil laporan bulan itu; buat atau sinkronkan baris KPI jika masih bisa diedit. */
    public static function ensure(User $user, int $year, int $month): Report
    {
        $report = Report::firstOrCreate(
            ['user_id' => $user->id, 'year' => $year, 'month' => $month],
            ['status' => 'draft']
        );

        if ($report->isEditable()) {
            self::sync($report, $user, $month);
        }

        return $report->fresh(['items.kpi', 'items.part', 'evidences']);
    }

    private static function sync(Report $report, User $user, int $month): void
    {
        $kpis = Scoring::assessedKpis($user, $month);
        $partIds = [];
        foreach ($kpis as $kpi) {
            foreach ($kpi->parts as $part) {
                $partIds[] = $part->id;
                $item = ReportItem::firstOrNew(['report_id' => $report->id, 'kpi_part_id' => $part->id]);
                $item->kpi_id = $kpi->id;
                $item->target = $part->targetFor($month);
                if (!$item->exists) {
                    $item->status = 'pending';
                }
                if ($item->actual === null && $part->auto_source) {
                    $item->actual = AutoFill::value($part->auto_source, $user, $report->year, $month);
                }
                $item->save();
            }
        }
        ReportItem::where('report_id', $report->id)->whereNotIn('kpi_part_id', $partIds ?: [0])->delete();
    }

    /** Timpa angka sub-target otomatis dengan hitungan terbaru dari Meja Kerja. */
    public static function refreshAuto(Report $report): int
    {
        $report->load('items.part', 'user');
        $n = 0;
        foreach ($report->items as $item) {
            if (!$item->part->auto_source || $item->status === 'approved') {
                continue;
            }
            $v = AutoFill::value($item->part->auto_source, $report->user, $report->year, $report->month);
            if ($v !== null) {
                $item->actual = $v;
                $item->save();
                $n++;
            }
        }
        self::recalc($report);
        return $n;
    }

    public static function recalc(Report $report): void
    {
        $report->load('items.kpi', 'items.part');
        $report->score = Scoring::reportScore($report)['score'];
        $report->save();
    }
}
