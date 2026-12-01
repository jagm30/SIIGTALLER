<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\OrdenServicio;
use App\Models\User;
use App\Models\Vehiculo;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatosDePruebaSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_datos_de_prueba_no_crean_ordenes_de_servicio(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, OrdenServicio::withTrashed()->count());
        $this->assertSame(6, Vehiculo::count());
        $this->assertTrue(User::where('email', 'recepcion@taller.test')->exists());
    }

    public function test_volver_a_correr_los_seeders_no_duplica_clientes_ni_vehiculos(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Cliente::count());
        $this->assertSame(6, Vehiculo::count());
    }
}
