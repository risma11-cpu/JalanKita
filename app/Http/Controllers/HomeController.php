<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        // Sengaja tidak mengirim data laporan maupun angka rekap ke pengunjung.
        return view('home');
    }

    public function dashboard(Request $request)
    {
        return redirect()->route($request->user()->isAdmin() ? 'admin.dashboard' : 'warga.dashboard');
    }
}