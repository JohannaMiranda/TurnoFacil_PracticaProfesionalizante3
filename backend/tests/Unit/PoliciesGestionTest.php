<?php

namespace Tests\Unit;

use App\Enums\Rol;
use App\Models\Combo;
use App\Models\Servicio;
use App\Models\Usuario;
use App\Policies\ComboPolicy;
use App\Policies\ProfesionalPolicy;
use App\Policies\ServicioPolicy;
use PHPUnit\Framework\TestCase;

class PoliciesGestionTest extends TestCase
{
    private function usuarioConRol(Rol $rol): Usuario
    {
        $usuario = new Usuario;
        $usuario->rol = $rol;

        return $usuario;
    }

    /**
     * RF-04 a RF-06: solo la administradora gestiona el catálogo de servicios.
     */
    public function test_solo_la_administradora_gestiona_servicios(): void
    {
        $policy = new ServicioPolicy;

        $this->assertTrue($policy->gestionar($this->usuarioConRol(Rol::Administradora)));
        $this->assertTrue($policy->gestionar($this->usuarioConRol(Rol::Administradora), new Servicio));
        $this->assertFalse($policy->gestionar($this->usuarioConRol(Rol::Profesional)));
        $this->assertFalse($policy->gestionar($this->usuarioConRol(Rol::Clienta), new Servicio));
    }

    /**
     * RF-C01: la administradora y las profesionales gestionan combos; la clienta no.
     */
    public function test_la_administradora_y_las_profesionales_gestionan_combos(): void
    {
        $policy = new ComboPolicy;

        $this->assertTrue($policy->gestionar($this->usuarioConRol(Rol::Administradora)));
        $this->assertTrue($policy->gestionar($this->usuarioConRol(Rol::Profesional), new Combo));
        $this->assertFalse($policy->gestionar($this->usuarioConRol(Rol::Clienta)));
    }

    /**
     * RF-M01 a RF-M04: solo la administradora gestiona a las profesionales.
     */
    public function test_solo_la_administradora_gestiona_profesionales(): void
    {
        $policy = new ProfesionalPolicy;
        $profesional = $this->usuarioConRol(Rol::Profesional);

        $this->assertTrue($policy->gestionar($this->usuarioConRol(Rol::Administradora), $profesional));
        $this->assertFalse($policy->gestionar($this->usuarioConRol(Rol::Profesional), $profesional));
        $this->assertFalse($policy->gestionar($this->usuarioConRol(Rol::Clienta)));
    }
}
