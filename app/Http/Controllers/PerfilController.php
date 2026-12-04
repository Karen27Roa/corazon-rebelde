<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PerfilController extends Controller
{
    // Muestra el formulario "Mis datos"
    public function edit(Request $request)
    {
        return view('perfil.edit', ['user' => $request->user()]);
    }

    // Guarda los cambios
    public function update(Request $request)
    {
        $user = $request->user();

        $datos = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'telefono' => ['nullable', 'string', 'max:20'],
            // Para cambiar la contraseña debe escribir la actual
            'password_actual' => ['nullable', 'required_with:password', 'current_password'],
            'password'        => ['nullable', 'confirmed', Password::min(8)],
        ], [
            'email.unique'                  => 'Ese correo ya está registrado por otra persona.',
            'password_actual.required_with' => 'Escribe tu contraseña actual para poder cambiarla.',
            'password_actual.current_password' => 'La contraseña actual no es correcta.',
            'password.confirmed'            => 'Las contraseñas nuevas no coinciden.',
        ]);

        $user->name     = $datos['name'];
        $user->email    = $datos['email'];
        $user->telefono = $datos['telefono'] ?? null;

        if (! empty($datos['password'])) {
            $user->password = Hash::make($datos['password']);
        }

        $user->save();

        return redirect()->route('perfil.edit')->with('success', 'Tus datos se actualizaron con éxito 💜');
    }
}