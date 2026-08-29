<?php

namespace App\Http\Controllers\PublicationDirector;

use App\Http\Controllers\Controller;
use App\Models\SubjectArea;
use Illuminate\Http\Request;

class SubjectAreaController extends Controller
{
    public function index()
    {
        $subjectAreas = SubjectArea::withCount('journals')->orderBy('id', 'desc')->get();
        return view('publication-director.subject-areas.index', compact('subjectAreas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:subject_areas,name',
        ]);

        SubjectArea::create([
            'name' => $request->name,
        ]);

        return back()->with('success', 'Subject area successfully created.');
    }

    public function update(Request $request, SubjectArea $subjectArea)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:subject_areas,name,' . $subjectArea->id,
        ]);

        $subjectArea->update([
            'name' => $request->name,
        ]);

        return back()->with('success', 'Subject area successfully updated.');
    }

    public function destroy(SubjectArea $subjectArea)
    {
        $subjectArea->delete();
        return back()->with('success', 'Subject area successfully deleted.');
    }
}