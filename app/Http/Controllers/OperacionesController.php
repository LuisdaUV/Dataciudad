<?php

namespace App\Http\Controllers;

use App\Models\HojaRuta;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OperacionesController extends Controller
{
    public function dashboard()
    {
        $total = Solicitud::count();
        $hoy = Solicitud::whereDate('created_at', today())->count();
        $pendientes = Solicitud::whereDoesntHave('hojasRuta')->count();
        $rutas = HojaRuta::count();
        $porSector = Solicitud::select('comuna_corregimiento', DB::raw('count(*) as total'))
            ->groupBy('comuna_corregimiento')
            ->orderBy('comuna_corregimiento')
            ->get();

        return view('dashboard', compact('total', 'hoy', 'pendientes', 'rutas', 'porSector'));
    }

    public function puntos(Request $request)
    {
        $puntos = config('territorio.puntos');
        $puntoSeleccionado = $request->query('punto');
        $consultarSolicitudes = $request->boolean('solicitudes');

        abort_if(
            $puntoSeleccionado !== null &&
            (!is_string($puntoSeleccionado) || !isset($puntos[$puntoSeleccionado])),
            422,
            'El punto de atención seleccionado no es válido.'
        );

        $solicitudesMapa = collect();

        if ($consultarSolicitudes) {
            $solicitudesMapa = Solicitud::query()
                ->when($puntoSeleccionado, fn ($consulta) => $consulta->where('punto_atencion', $puntoSeleccionado))
                ->whereBetween('latitud', [-90, 90])
                ->whereBetween('longitud', [-180, 180])
                ->get(['id', 'punto_atencion', 'comuna_corregimiento', 'latitud', 'longitud'])
                ->map(fn (Solicitud $solicitud) => [
                    'id' => $solicitud->id,
                    'punto' => $solicitud->punto_atencion,
                    'sector' => $solicitud->comuna_corregimiento,
                    'coordenadas' => [(float) $solicitud->latitud, (float) $solicitud->longitud],
                ]);
        }

        return view('operaciones.puntos', compact('puntos', 'puntoSeleccionado', 'consultarSolicitudes', 'solicitudesMapa'));
    }

    public function rutas(Request $request)
    {
        $rol = $request->user()->role;
        $rutas = HojaRuta::with(['encuestador', 'creador', 'responsableEntrega'])
            ->withCount('solicitudes')
            ->latest()
            ->get();
        $encuestadores = collect();
        $solicitudes = collect();

        if ($rol === 'enrutador') {
            $encuestadores = User::where('role', 'encuestador')->orderBy('name')->get();
            $solicitudes = Solicitud::whereDoesntHave('hojasRuta')->orderBy('created_at')->get();
        }

        return view('operaciones.rutas', compact('rol', 'rutas', 'encuestadores', 'solicitudes'));
    }

    public function misRutas(Request $request)
    {
        $rutas = HojaRuta::where('encuestador_id', $request->user()->id)
            ->with('responsableEntrega')
            ->withCount('solicitudes')
            ->latest()
            ->get();

        $rutas->where('estado', 'entregada')->load('solicitudes');

        return view('operaciones.mis-rutas', compact('rutas'));
    }

    public function crearRuta(Request $request)
    {
        $data = $request->validate([
            'encuestador_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'encuestador'),
            ],
            'solicitud_ids' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'solicitud_ids.*' => ['required', 'integer', 'distinct', 'exists:solicituds,id'],
            'fecha_programada' => ['required', 'date_format:Y-m-d'],
        ], [
            'encuestador_id.exists' => 'Selecciona un encuestador válido.',
            'solicitud_ids.max' => 'Selecciona máximo 20 solicitudes.',
            'solicitud_ids.*.distinct' => 'Cada solicitud solo puede aparecer una vez en la hoja.',
        ]);

        DB::transaction(function () use ($data, $request) {
            $ids = $data['solicitud_ids'];

            // Serializa la asignación cuando dos hojas incluyen la misma solicitud.
            $solicitudesBloqueadas = Solicitud::whereKey($ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id');

            $hayAsignadas = DB::table('hoja_ruta_solicitud')
                ->whereIn('solicitud_id', $ids)
                ->exists();

            if ($solicitudesBloqueadas->count() !== count($ids) || $hayAsignadas) {
                throw ValidationException::withMessages([
                    'solicitud_ids' => 'Una o más solicitudes ya no están disponibles. Revisa la selección e inténtalo de nuevo.',
                ]);
            }

            $ruta = HojaRuta::create([
                'encuestador_id' => $data['encuestador_id'],
                'creado_por' => $request->user()->id,
                'fecha_programada' => $data['fecha_programada'],
            ]);

            $visitas = [];
            foreach ($ids as $indice => $id) {
                $visitas[$id] = ['orden' => $indice + 1];
            }

            $ruta->solicitudes()->attach($visitas);
        }, 3);

        return back()->with('success', 'Hoja de ruta generada correctamente.');
    }

    public function entregar(Request $request, HojaRuta $ruta)
    {
        $entregada = HojaRuta::whereKey($ruta->id)
            ->where('estado', 'generada')
            ->update([
                'estado' => 'entregada',
                'entregada_en' => now(),
                'entregada_por' => $request->user()->id,
            ]);

        if (!$entregada) {
            return back()->withErrors(['entrega' => 'Esta hoja de ruta ya fue entregada.']);
        }

        return back()->with('success', 'Entrega registrada correctamente.');
    }

    public function informe()
    {
        $solicitudes = Solicitud::with('usuario')->latest()->get();

        return view('operaciones.informe', compact('solicitudes'));
    }
}
