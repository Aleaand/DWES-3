<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión</title>
    <link rel="stylesheet" href="{{ asset('css/index.css') }}">
</head>

<body>
    <main>
        <h1>Iniciar Sesión</h1>

        @if ($errors->any())
            <div id="msg_error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        
        <section>
            <h2>Ingresa tus credenciales</h2>
            
            <form action="{{ route('login') }}" method="POST">
                
                @csrf 

                <fieldset>
                    <label for="email">Correo:</label>
                    <input type="email" id="email" name="email" required autofocus value="{{ old('email') }}">
                    <br>

                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required>
                    <br>
                    
                    <label style="font-size: 0.8em;">
                        <input type="checkbox" name="remember"> Recordarme
                    </label>
                    <br><br>

                    <input type="submit" value="Iniciar Sesión">
                </fieldset>
            </form>
        </section>

        <nav>
            <a href="{{ route('register') }}">Registrarse</a>
        </nav>
        
        <p style="text-align: center; margin-top: 10px;">
            <a href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
        </p>

    </main>
</body>

</html>