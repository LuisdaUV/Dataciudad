
@extends('layouts.app')

@section('title', 'Informe | DataCiudad')

@section('content')

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px; margin-bottom:20px;">
        <div>
            <h1 style="margin:0;">Informe de solicitudes</h1>
            <p style="color:#64748b; margin-top:6px;">
                Resumen general de las solicitudes registradas en DataCiudad.
            </p>
        </div>

        <button onclick="window.print()"
                style="background:#176b87; color:white; border:0; padding:12px 20px; border-radius:8px; cursor:pointer;">
            Imprimir / Guardar PDF
        </button>
    </div>

    <div style="background:#eff6ff; padding:15px; border-radius:10px; margin-bottom:20px;">
        <strong>Total de solicitudes:</strong>
        {{ $solicitudes->count() }}
    </div>

    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:#eaf1f5; text-align:left;">
                    <th style="padding:12px;">N.º</th>
                    <th style="padding:12px;">Ciudadano</th>
                    <th style="padding:12px;">Celular</th>
                    <th style="padding:12px;">Barrio</th>
                    <th style="padding:12px;">Comuna / Corregimiento</th>
                    <th style="padding:12px;">Dirección</th>
                    <th style="padding:12px;">Fecha</th>
                </tr>
            </thead>

            <tbody>
                @forelse($solicitudes as $solicitud)
                    <tr style="border-bottom:1px solid #e2e8f0;">
                        <td style="padding:12px;">{{ $loop->iteration }}</td>

                        <td style="padding:12px;">
                            {{ $solicitud->nombres ?? '' }}
                            {{ $solicitud->apellidos ?? '' }}
                        </td>

                        <td style="padding:12px;">
                            {{ $solicitud->celular ?? 'No registrado' }}
                        </td>

                        <td style="padding:12px;">
                            {{ $solicitud->barrio ?? 'No registrado' }}
                        </td>

                        <td style="padding:12px;">
                            {{ $solicitud->comuna_corregimiento ?? 'No registrado' }}
                        </td>

                        <td style="padding:12px;">
                            {{ $solicitud->direccion ?? 'No registrada' }}
                        </td>

                        <td style="padding:12px;">
                            {{ $solicitud->created_at
                                ? $solicitud->created_at->format('d/m/Y')
                                : 'Sin fecha' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding:20px; text-align:center;">
                            No hay solicitudes registradas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<style>
    @media print {
        button {
            display: none !important;
        }

        body {
            background: white !important;
        }

        .card {
            box-shadow: none !important;
        }
    }
</style>

@endsection
