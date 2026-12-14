<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Prueba mínima para verificar que PHPUnit se ejecuta correctamente
 * y que el entorno PHP cumple los requisitos de la aplicación.
 */
final class TestFrameworkTest extends TestCase
{
    public function testPhpUnitEstaOperativo(): void
    {
        $this->assertTrue(true);
        $this->assertTrue(class_exists(TestCase::class));
    }

    public function testEntornoPhpCumpleLosRequisitosMinimos(): void
    {
        $this->assertGreaterThanOrEqual(8, PHP_MAJOR_VERSION, 'Se requiere PHP 8.0 o superior.');
        $this->assertTrue(extension_loaded('pdo_mysql'), 'La extensión pdo_mysql es obligatoria.');
        $this->assertTrue(extension_loaded('mbstring'), 'La extensión mbstring es obligatoria.');
    }
}
