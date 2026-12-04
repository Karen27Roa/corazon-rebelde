<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Servicio;
use App\Models\Especialista;
use App\Models\Cita;
use App\Models\User;
use App\Models\Galeria;
use App\Models\ListaEspera;
use App\Services\MetricasService;
use App\Services\CitaNotificador;
use App\Services\GoogleCalendarService;

class AdminController extends Controller
{
    // ── Fotos ──
    // En producción (FOTOS_DISK=cloudinary) las fotos se suben a Cloudinary y se guarda
    // la dirección completa (https://...). En local se guardan como siempre en storage/app/public.

    private function guardarFoto($archivo, string $carpeta): string
    {
        if (config('filesystems.fotos') === 'cloudinary') {
            $cloudinary = new \Cloudinary\Cloudinary(config('filesystems.disks.cloudinary.url'));
            $resultado = $cloudinary->uploadApi()->upload($archivo->getRealPath(), [
                'folder' => 'corazon-rebelde/' . $carpeta,
            ]);

            return $resultado['secure_url'];
        }

        return $archivo->store($carpeta, 'public');
    }

    private function borrarFoto(?string $ruta): void
    {
        // Las fotos de Cloudinary (https://...) se dejan allá; solo se borran las locales
        if ($ruta && ! str_starts_with($ruta, 'http')) {
            \Storage::disk('public')->delete($ruta);
        }
    }

    public function dashboard(MetricasService $metricas)
    {
        $totalCitas = Cita::count();
        $totalClientes = User::where('role', 'cliente')->count();
        $totalEspecialistas = Especialista::count();
        $totalServicios = Servicio::count();
        $citasRecientes = Cita::with(['user', 'servicio', 'especialista.user'])
                              ->orderBy('created_at', 'desc')
                              ->take(5)->get();

        // 📊 Indicadores del negocio y datos de las gráficas
        $resumen = $metricas->resumen();

        // ⏳ Clientas que esperan un cupo
        $listaEspera = ListaEspera::activas()
            ->with(['user', 'servicio', 'especialista.user'])
            ->orderBy('fecha')
            ->orderBy('created_at')
            ->take(8)
            ->get();

        return view('admin.dashboard', compact(
            'totalCitas', 'totalClientes', 'totalEspecialistas',
            'totalServicios', 'citasRecientes', 'resumen', 'listaEspera'
        ));
    }

    // ── Clientes ──

    public function clientes()
    {
        $clientes = User::where('role', 'cliente')
                        ->orderBy('created_at', 'desc')
                        ->get();

        // Cantidad de citas por cliente (sin necesitar relación en el modelo User)
        $conteo = Cita::selectRaw('user_id, COUNT(*) as total')
                      ->groupBy('user_id')
                      ->pluck('total', 'user_id');

        $clientes->each(function ($cliente) use ($conteo) {
            $cliente->citas_count = $conteo[$cliente->id] ?? 0;
        });

        return view('admin.clientes', compact('clientes'));
    }

    public function servicios()
    {
        $servicios = Servicio::all();
        return view('admin.servicios', compact('servicios'));
    }

    public function storeServicio(Request $request)
    {
        $request->validate([
            'nombre'      => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'precio'      => 'required|numeric',
            'categoria'   => 'nullable|in:' . implode(',', array_keys(Servicio::CATEGORIAS)),
            'duracion'    => 'nullable|string|max:50',
        ]);

        Servicio::create([
            'nombre'      => $request->nombre,
            'descripcion' => $request->descripcion,
            'precio'      => $request->precio,
            'categoria'   => $request->categoria,
            'duracion'    => $request->duracion,
            'activo'      => true,
        ]);

        return redirect()->route('admin.servicios')->with('success', 'Servicio agregado con éxito 💜');
    }

    public function destroyServicio(Servicio $servicio)
    {
        $servicio->delete();
        return redirect()->route('admin.servicios')->with('success', 'Servicio eliminado 💜');
    }

    public function especialistas()
    {
        $especialistas = Especialista::with('user')->get();
        $usuarios = User::where('role', 'especialista')->get();
        return view('admin.especialistas', compact('especialistas', 'usuarios'));
    }

    public function storeEspecialista(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:8',
            'telefono' => 'nullable|string',
            'foto'     => 'nullable|image|max:2048',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => bcrypt($request->password),
            'role'     => 'especialista',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $this->guardarFoto($request->file('foto'), 'especialistas');
        }

        Especialista::create([
            'user_id'  => $user->id,
            'telefono' => $request->telefono,
            'foto'     => $fotoPath,
        ]);

        return redirect()->route('admin.especialistas')->with('success', 'Especialista agregada con éxito 💜');
    }

    public function galeria()
    {
        $imagenes = Galeria::with('servicio')->get();
        $servicios = Servicio::all();
        return view('admin.galeria', compact('imagenes', 'servicios'));
    }

    public function storeGaleria(Request $request)
    {
        $request->validate([
            'servicio_id' => 'required|exists:servicios,id',
            'imagen'      => 'required|image|max:2048',
            'descripcion' => 'nullable|string',
        ]);

        try {
            $path = $this->guardarFoto($request->file('imagen'), 'galeria');

            Galeria::create([
                'servicio_id' => $request->servicio_id,
                'imagen'      => $path,
                'descripcion' => $request->descripcion,
            ]);
        } catch (\Throwable $e) {
            // 🔎 Temporal: muestra el motivo exacto del error en pantalla
            return redirect()->route('admin.galeria')
                ->with('success', '⚠️ No se pudo subir la imagen. Detalle: ' . $e->getMessage())
                ->withErrors(['error' => 'No se pudo subir la imagen. Detalle: ' . $e->getMessage()]);
        }

        return redirect()->route('admin.galeria')->with('success', 'Imagen subida con éxito 💜');
    }

    public function destroyGaleria(Galeria $galeria)
    {
        $this->borrarFoto($galeria->imagen);
        $galeria->delete();
        return redirect()->route('admin.galeria')->with('success', 'Imagen eliminada con éxito 💜');
    }

    public function updateGaleria(Request $request, Galeria $galeria)
    {
        $request->validate([
            'descripcion' => 'nullable|string',
            'servicio_id' => 'required|exists:servicios,id',
        ]);

        $galeria->update([
            'descripcion' => $request->descripcion,
            'servicio_id' => $request->servicio_id,
        ]);

        return redirect()->route('admin.galeria')->with('success', 'Imagen actualizada con éxito 💜');
    }

    public function updateServicio(Request $request, Servicio $servicio)
    {
        $request->validate([
            'nombre'      => 'required|string|max:255',
            'precio'      => 'required|numeric',
            'descripcion' => 'nullable|string',
            'categoria'   => 'nullable|in:' . implode(',', array_keys(Servicio::CATEGORIAS)),
            'duracion'    => 'nullable|string|max:50',
        ]);

        $servicio->update([
            'nombre'      => $request->nombre,
            'precio'      => $request->precio,
            'descripcion' => $request->descripcion,
            'categoria'   => $request->categoria,
            'duracion'    => $request->duracion,
        ]);

        return redirect()->route('admin.servicios')->with('success', 'Servicio actualizado con éxito 💜');
    }

    public function updateEspecialista(Request $request, Especialista $especialista)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email,' . $especialista->user->id,
            'telefono' => 'nullable|string',
            'foto'     => 'nullable|image|max:2048',
        ]);

        $especialista->user->name  = $request->name;
        $especialista->user->email = $request->email;

        if ($request->password) {
            $especialista->user->password = bcrypt($request->password);
        }

        $especialista->user->save();

        $especialista->telefono = $request->telefono;

        if ($request->hasFile('foto')) {
            $this->borrarFoto($especialista->foto);
            $especialista->foto = $this->guardarFoto($request->file('foto'), 'especialistas');
        }

        $especialista->save();

        return redirect()->route('admin.especialistas')->with('success', 'Especialista actualizada con éxito 💜');
    }

    public function destroyEspecialista(Especialista $especialista)
    {
        $this->borrarFoto($especialista->foto);
        $especialista->user->delete();
        $especialista->delete();

        return redirect()->route('admin.especialistas')->with('success', 'Especialista eliminada 💜');
    }

    // ── Citas ──

    public function citas()
    {
        $query = Cita::with(['user', 'servicio', 'especialista.user'])
                     ->orderBy('fecha', 'desc')
                     ->orderBy('hora', 'desc');

        if (request('estado')) {
            $query->where('estado', request('estado'));
        }

        $citas = $query->get();

        return view('admin.citas', compact('citas'));
    }

    public function updateEstadoCita(
        Request $request,
        Cita $cita,
        CitaNotificador $notificador,
        GoogleCalendarService $calendar
    ) {
        $request->validate([
            'estado' => 'required|in:pendiente,completada,cancelada',
        ]);

        $estadoAnterior = $cita->estado;
        $estadoNuevo    = $request->estado;

        // Si reactiva una cita cancelada, verificar que la hora siga libre
        if ($estadoAnterior === 'cancelada' && $estadoNuevo !== 'cancelada') {
            $horaOcupada = Cita::where('especialista_id', $cita->especialista_id)
                ->whereDate('fecha', $cita->fecha)
                ->where('hora', $cita->hora)
                ->whereNotIn('estado', ['cancelada'])
                ->where('id', '!=', $cita->id)
                ->exists();

            if ($horaOcupada) {
                return redirect()->route('admin.citas')->withErrors([
                    'error' => 'No se puede reactivar: la especialista ya tiene otra cita en esa hora.',
                ]);
            }
        }

        $cita->update(['estado' => $estadoNuevo]);

        // Pasó a cancelada: borra el evento del calendario y avisa a la estilista
        if ($estadoNuevo === 'cancelada' && $estadoAnterior !== 'cancelada') {
            $notificador->citaCancelada($cita);
        }

        // Se reactivó una cita cancelada: vuelve a crear el evento en el calendario
        if ($estadoAnterior === 'cancelada' && $estadoNuevo !== 'cancelada') {
            $cita->update(['google_event_id' => null]);
            $calendar->crearEvento($cita->fresh(['user', 'servicio', 'especialista.user']));
        }

        return redirect()->route('admin.citas')->with('success', 'Estado de cita actualizado 💜');
    }

    public function destroyCita(Cita $cita, GoogleCalendarService $calendar)
    {
        // Borra el evento del calendario de la estilista antes de eliminar la cita
        if ($cita->estado !== 'cancelada') {
            $cita->loadMissing('especialista');
            $calendar->eliminarEvento($cita);
        }

        $cita->delete();

        return redirect()->route('admin.citas')->with('success', 'Cita eliminada 💜');
    }
}