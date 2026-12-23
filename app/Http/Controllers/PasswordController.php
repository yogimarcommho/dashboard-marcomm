<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('password');
    }

    public function update(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'Kata sandi lama tidak cocok.',
        ], ['password' => 'kata sandi baru', 'current_password' => 'kata sandi lama']);

        $request->user()->update(['password' => $request->input('password')]);

        return back()->with('ok', 'Kata sandi berhasil diganti.');
    }
}
