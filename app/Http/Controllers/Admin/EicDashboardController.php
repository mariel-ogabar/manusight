<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Manuscript;
use Illuminate\Http\Request;

class EicDashboardController extends Controller
{
    public function index()
    {
        $manuscripts = Manuscript::with(['user', 'journal'])->latest()->get();

        return view('eic.dashboard', compact('manuscripts'));
    }
}