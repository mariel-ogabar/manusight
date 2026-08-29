<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\Journal;

class JournalController extends Controller
{
    public function index()
    {
        $journals = Journal::where('is_active', true)
            ->latest()
            ->get();

        return view('author.journals.index', compact('journals'));
    }

    public function show(Journal $journal)
    {
        abort_unless($journal->is_active, 404);

        return view('author.journals.show', compact('journal'));
    }
}