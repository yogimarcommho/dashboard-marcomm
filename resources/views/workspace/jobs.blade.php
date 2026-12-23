@extends('layouts.app')
@section('title', 'Job Desain')
@section('content')
<div class="page-head"><div><h1>Job Desain & SLA</h1><p>Rutin 24 hari kerja · menengah H-2 bulan · besar H-3 bulan. Penyesuaian: +1 hari per revisi di atas 2, waktu tunggu approval lebih dari 2 hari kerja tidak dihitung, +2 hari untuk Lubuk Linggau/Muratara.</p></div></div>
<div class="card">@include('workspace._jobs', ['jobs' => $jobs, 'showAssignee' => auth()->user()->isAdmin()])</div>
@endsection
