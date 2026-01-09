<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Asignacion;
use App\Models\Nota;
class ProfesorController extends Controller
{
    public function index(Request $request)
    {

        $profesorId = Auth::id();

        $query = Asignacion::where('profesor_id', $profesorId)
            ->with([
                'estudiante',
                'notas' => function ($q) {
                    $q->orderBy('evaluacion', 'asc');
                }
            ]);

        if ($request->has('busqueda') && $request->busqueda != '') {
            $busqueda = $request->busqueda;

            $query->whereHas('estudiante', function ($q) use ($busqueda) {
                $q->where('name', 'like', "%$busqueda%")
                    ->orWhere('email', 'like', "%$busqueda%");
            });
        }

        $asignaciones = $query->get();

        return view('profesor.panel', compact('asignaciones'));
    }

    public function storeNota(Request $request)
    {
        $request->validate([
            'id_asignacion' => 'required|exists:asignaciones,id',
            'evaluacion' => 'required|integer|min:1|max:10',
            'nota' => 'required|numeric|min:0|max:10',
        ]);

        Nota::create([
            'asignacion_id' => $request->id_asignacion,
            'evaluacion' => $request->evaluacion,
            'nota' => $request->nota,
        ]);

        return back()->with('success', 'Nota guardada correctamente');
    }

    public function destroyNota(Request $request)
    {
        $nota = Nota::where('asignacion_id', $request->id_asignacion)
            ->where('evaluacion', $request->evaluacion)
            ->first();

        if ($nota) {
            $nota->delete();
            return back()->with('success', 'Nota eliminada');
        }

        return back()->with('error', 'No se encontró la nota para eliminar');
    }
}