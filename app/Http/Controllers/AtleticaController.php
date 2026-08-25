<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AtleticaController extends Controller
{
    public function index(Request $request): View
    {
        $members = User::whereHas('roles', function ($query) {
            $query->where('name', 'Atletica');
        })->paginate(9);

        return view('atletica', compact('members'));
    }
}
