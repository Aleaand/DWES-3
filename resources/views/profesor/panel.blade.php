<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Profesor</title>
    <link rel="stylesheet" href="{{ asset('css/panel_profesor.css') }}">
</head>

<body>
    <h1>Bienvenido profesor {{ Auth::user()->name }}</h1>

    <div class="mensajes">
        @if (session('success'))
            <p style="color: green;"><strong>{{ session('success') }}</strong></p>
        @endif
        @if ($errors->any())
            <div style="color: red;">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <form action="{{ route('profesor.panel') }}" method="GET">
        <label>Buscar alumno:</label>
        <input type="text" name="busqueda" value="{{ request('busqueda') }}" placeholder="Nombre...">
        <button type="submit">Buscar</button>
        <a href="{{ route('profesor.panel') }}"><button type="button">Limpiar</button></a>
    </form>

    <table>
        <thead>
            <tr>
                <th>Alumno</th>
                <th>Notas</th>
                <th>Agregar Nota</th>
                <th>Borrar Nota</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($asignaciones as $asignacion)
                <tr>
                    <td style="text-transform: uppercase;">
                        {{ $asignacion->estudiante->name }}
                    </td>
                    <td>
                        @if ($asignacion->notas->isNotEmpty())
                            @foreach ($asignacion->notas as $nota)
                                <span>Ev#{{ $nota->evaluacion }}: <strong>{{ $nota->nota }}</strong></span>
                            @endforeach
                            <br>
                            <strong>Promedio: {{ number_format($asignacion->notas->avg('nota'), 2) }}</strong>
                        @else
                            <em>Sin notas</em>
                        @endif
                    </td>
                    <td>
                        <form action="{{ route('notas.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="id_asignacion" value="{{ $asignacion->id }}">
                            <input type="number" name="evaluacion" placeholder="Ev#" min="1" max="10" required style="width:50px">
                            <input type="number" name="nota" placeholder="Nota" min="0" max="10" step="0.01" required style="width:60px">
                            <input type="submit" value="Guardar">
                        </form>
                    </td>
                    <td>
                        <form action="{{ route('notas.destroy') }}" method="POST" onsubmit="return confirm('¿Borrar?');">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="id_asignacion" value="{{ $asignacion->id }}">
                            <input type="number" name="evaluacion" placeholder="Ev#" min="1" max="10" required style="width:50px">
                            <input type="submit" value="Borrar">
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">No se encontraron alumnos.</td></tr>
            @endforelse
        </tbody>
    </table>
    
    <form method="POST" action="{{ route('logout') }}" style="margin-top: 20px;">
        @csrf
        <button type="submit">Cerrar Sesión</button>
    </form>
</body>
</html>