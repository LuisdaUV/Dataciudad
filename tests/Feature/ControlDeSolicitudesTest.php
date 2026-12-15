<?php

namespace Tests\Feature;

use App\Models\HojaRuta;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ControlDeSolicitudesTest extends TestCase
{
    use RefreshDatabase;

    public function test_ventanilla_solo_radica_con_un_sector_y_punto_validos(): void
    {
        $ventanilla = User::factory()->create(['role' => 'ventanilla']);
        $this->actingAs($ventanilla);

        $this->get(route('ventanilla.solicitudes.create'))
            ->assertOk()
            ->assertSee('Terrón Colorado');

        $datos = $this->datosSolicitud('Ciudadana de prueba');
        $this->post(route('ventanilla.solicitudes.store'), [
            ...$datos,
            'comuna_corregimiento' => 'Comuna 7',
        ])->assertSessionHasErrors('barrio');

        $this->post(route('ventanilla.solicitudes.store'), [
            ...$datos,
            'punto_atencion' => 'Punto inexistente',
        ])->assertSessionHasErrors('punto_atencion');

        $this->assertDatabaseCount('solicituds', 0);
        $this->post(route('ventanilla.solicitudes.store'), $datos)
            ->assertRedirect(route('ventanilla.solicitudes.create'));

        $this->assertDatabaseHas('solicituds', [
            'nombres' => $datos['nombres'],
            'comuna_corregimiento' => 'Comuna 1',
            'user_id' => $ventanilla->id,
        ]);
    }

    public function test_una_solicitud_asignada_no_se_puede_incluir_en_otra_hoja(): void
    {
        $enrutador = User::factory()->create(['role' => 'enrutador']);
        $encuestador = User::factory()->create(['role' => 'encuestador']);
        $solicitud = Solicitud::create($this->datosSolicitud('Ciudadana de prueba'));
        $datos = [
            'encuestador_id' => $encuestador->id,
            'fecha_programada' => today()->addDay()->toDateString(),
            'solicitud_ids' => [$solicitud->id],
        ];

        $this->actingAs($enrutador);
        $this->get(route('enrutador.rutas'))->assertOk()->assertSee('Generar hoja de ruta');
        $this->post(route('enrutador.rutas.store'), [
            ...$datos,
            'solicitud_ids' => [$solicitud->id, (string) $solicitud->id],
        ])->assertSessionHasErrors('solicitud_ids.1');

        $this->post(route('enrutador.rutas.store'), $datos)->assertSessionHas('success');
        $this->post(route('enrutador.rutas.store'), $datos)->assertSessionHasErrors('solicitud_ids');

        $this->assertDatabaseCount('hojas_ruta', 1);
        $this->assertDatabaseCount('hoja_ruta_solicitud', 1);
    }

    public function test_cada_encuestador_ve_sus_visitas_solo_despues_de_la_entrega(): void
    {
        $enrutador = User::factory()->create(['role' => 'enrutador']);
        $encuestador = User::factory()->create(['role' => 'encuestador']);
        $otroEncuestador = User::factory()->create(['role' => 'encuestador']);
        $ventanilla = User::factory()->create(['role' => 'ventanilla']);
        $otraVentanilla = User::factory()->create(['role' => 'ventanilla']);
        $primera = Solicitud::create($this->datosSolicitud('Visita primera'));
        $segunda = Solicitud::create($this->datosSolicitud('Visita segunda'));

        $this->actingAs($enrutador)->post(route('enrutador.rutas.store'), [
            'encuestador_id' => $encuestador->id,
            'fecha_programada' => today()->addDay()->toDateString(),
            'solicitud_ids' => [$primera->id, $segunda->id],
        ])->assertSessionHas('success');

        $ruta = HojaRuta::sole();
        $this->actingAs($encuestador)->get(route('encuestador.rutas'))
            ->assertOk()
            ->assertSee('Pendiente de entrega')
            ->assertDontSee('Visita primera');

        $this->actingAs($ventanilla)->get(route('ventanilla.rutas'))
            ->assertOk()
            ->assertSee('Registrar entrega');

        $this->post(route('ventanilla.rutas.entregar', $ruta))->assertSessionHas('success');

        $this->actingAs($otraVentanilla)->post(route('ventanilla.rutas.entregar', $ruta))
            ->assertSessionHasErrors('entrega');

        $this->assertEquals($ventanilla->id, $ruta->fresh()->entregada_por);
        $this->actingAs($encuestador)->get(route('encuestador.rutas'))
            ->assertOk()
            ->assertSee($ventanilla->name)
            ->assertSeeInOrder(['Visita primera', 'Visita segunda']);

        $this->actingAs($otroEncuestador)->get(route('encuestador.rutas'))
            ->assertOk()
            ->assertSee('Todavía no tienes hojas de ruta asignadas')
            ->assertDontSee('Visita primera');
    }

    public function test_mapa_filtra_por_radicacion_y_ubica_la_solicitud_en_su_domicilio(): void
    {
        $ventanilla = User::factory()->create(['role' => 'ventanilla']);
        $enrutador = User::factory()->create(['role' => 'enrutador']);
        $datos = [
            ...$this->datosSolicitud('Nombre reservado'),
            'punto_atencion' => 'Comuna 6',
            'latitud' => 3.4527,
            'longitud' => -76.561,
        ];

        $this->actingAs($ventanilla)
            ->post(route('ventanilla.solicitudes.store'), $datos)
            ->assertRedirect(route('ventanilla.solicitudes.create'));

        $radicada = Solicitud::sole();
        Solicitud::create($this->datosSolicitud('Otra solicitud'));

        $url = route('enrutador.puntos', ['solicitudes' => 1, 'punto' => 'Comuna 6']);
        $this->get($url)->assertForbidden();
        $this->actingAs($enrutador);

        $this->get(route('enrutador.puntos'))->assertOk()
            ->assertViewHas('solicitudesMapa', fn ($solicitudes) => $solicitudes->isEmpty());

        $this->get($url)->assertOk()->assertViewHas('solicitudesMapa', fn ($solicitudes) => $solicitudes->all() === [[
            'id' => $radicada->id,
            'punto' => 'Comuna 6',
            'sector' => 'Comuna 1',
            'coordenadas' => [3.4527, -76.561],
        ]])->assertDontSee('Nombre reservado');

        $this->get(route('enrutador.puntos', ['solicitudes' => 1]))->assertOk()
            ->assertViewHas('solicitudesMapa', fn ($solicitudes) => $solicitudes->count() === 2);
    }

    private function datosSolicitud(string $nombres): array
    {
        return [
            'nombres' => $nombres,
            'apellidos' => 'Ejemplo',
            'barrio' => 'Terrón Colorado',
            'comuna_corregimiento' => 'Comuna 1',
            'celular' => '3000000000',
            'direccion' => 'Calle de prueba 1',
            'punto_atencion' => 'Comuna 1',
            'latitud' => 3.48,
            'longitud' => -76.54,
        ];
    }
}
