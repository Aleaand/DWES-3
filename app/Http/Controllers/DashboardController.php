<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $role = Auth::user()->role; // getrole

        if ($role === 'profesor') {
            //views/profesor/panel.blade.php
            return redirect()->route('profesor.panel');
        }

        if ($role === 'estudiante') {
            //views/estudiante/panel.blade.php
            return view('estudiante.panel');
        }

        // Si no tiene rol o es admin, mostramos una por defecto
        return view('dashboard');
    }
}

