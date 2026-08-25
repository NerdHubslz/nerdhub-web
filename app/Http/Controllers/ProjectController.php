<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $query = Project::with('users');

        if ($request->filled('status') && $request->query('status') !== 'all') {
            $status = $request->query('status');

            if ($status === 'in-progress' || $status === 'Em andamento') {
                $query->where('status', 'Em andamento');
            } elseif ($status === 'completed' || $status === 'Concluído') {
                $query->where('status', 'Concluído');
            } else {
                $query->where('status', $status);
            }
        }

        $projects = $query->latest()->get();

        return view('ltd.index', compact('projects'));
    }

    public function show(Project $project): View
    {
        $project->load('users');

        return view('ltd.show', compact('project'));
    }
}