<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Scoring;

class RecapController extends Controller
{
    public function index()
    {
        $year = Scoring::year();
        $rows = [];
        foreach (User::staff()->get() as $u) {
            $monthly = Scoring::monthlyScores($u, $year);
            $rows[] = ['user' => $u, 'monthly' => $monthly] + Scoring::periodScores($monthly);
        }
        return view('admin.recap', ['year' => $year, 'rows' => $rows]);
    }
}
