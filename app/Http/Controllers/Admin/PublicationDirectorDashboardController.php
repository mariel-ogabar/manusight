<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class PublicationDirectorDashboardController extends Controller
{
    public function index()
    {
        return view('publication-director.dashboard');
    }
}