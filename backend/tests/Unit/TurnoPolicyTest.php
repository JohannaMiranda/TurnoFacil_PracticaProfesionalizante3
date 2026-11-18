<?php

namespace Tests\Unit;

use App\Models\Turno;
use App\Models\Usuario;
use App\Policies\TurnoPolicy;
use PHPUnit\Framework\TestCase;

class TurnoPolicyTest extends TestCase
{
    /**
     * RF-11, RF-12: la clienta dueña del turno puede gestionarlo.
     */
    public function test_la_duena_del_turno_puede_gestionarlo(): void
    {
        $clienta = new Usuario;
        $clienta->id = 7;
        $turno = new Turno;
        $turno->clienta_id = 7;

        $this->assertTrue((new TurnoPolicy)->gestionar($clienta, $turno));
    }

    /**
     * RF-11, RF-12: otra clienta no puede gestionar un turno ajeno.
     */
    public function test_otra_clienta_no_puede_gestionar_el_turno(): void
    {
        $otra = new Usuario;
        $otra->id = 8;
        $turno = new Turno;
        $turno->clienta_id = 7;

        $this->assertFalse((new TurnoPolicy)->gestionar($otra, $turno));
    }
}
