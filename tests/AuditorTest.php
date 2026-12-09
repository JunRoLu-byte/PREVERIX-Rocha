<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/app/auditor-data.php';

final class AuditorTest extends TestCase
{
    private function makeCell(
        string $familia,
        string $nivel,
        bool $aplica = true,
        string $prioridad = 'media',
        ?string $motivo = null
    ): array {
        return [
            'id' => 1,
            'expediente_id' => 1,
            'familia' => $familia,
            'nivel' => $nivel,
            'aplica' => $aplica ? 1 : 0,
            'motivo_no_aplica' => $motivo,
            'prioridad' => $prioridad,
            'codigo_demo' => 'DEMO-TEST',
        ];
    }

    private function makeClaim(int $id, string $estadoE, string $vigenciaV): array
    {
        return [
            'afirmacion_id' => $id,
            'afirmacion_codigo_demo' => "DEMO-AFI-{$id}",
            'afirmacion_version_id' => sprintf('00000000-0000-4000-8000-%012d', $id),
            'estado_e' => $estadoE,
            'vigencia_v' => $vigenciaV,
        ];
    }

    public function testCeldaSinEvidenciaSinAfirmacionesVigentesOSoloV3(): void
    {
        $sinAfirmaciones = preverix_auditor_clasificar_celda(
            $this->makeCell('compras_bienes', 'profesional', true, 'alta_critica'),
            []
        );
        $this->assertSame('sin_evidencia', $sinAfirmaciones['estado_investigacion']);
        $this->assertSame('Sin evidencia', $sinAfirmaciones['estado_etiqueta']);
        $this->assertTrue($sinAfirmaciones['tiene_vacio']);
        $this->assertNotNull($sinAfirmaciones['tarea_correctiva']);
        $this->assertStringContainsString(
            'Las Bambas comprador abastecimiento registro proveedores',
            $sinAfirmaciones['tarea_correctiva']['descripcion']
        );

        $soloV3 = preverix_auditor_clasificar_celda(
            $this->makeCell('usuario_tecnico', 'profesional', true, 'media'),
            [$this->makeClaim(15, 'E4', 'V3'), $this->makeClaim(16, 'E1', 'V3')]
        );
        $this->assertSame('sin_evidencia', $soloV3['estado_investigacion']);
        $this->assertSame(2, $soloV3['afirmaciones_historicas_v3']);
        $this->assertTrue($soloV3['tiene_vacio']);
        $this->assertNotNull($soloV3['tarea_correctiva']);
    }

    public function testCeldaSoloSugeridaCuandoTodasLasVigentesSonE5OE6(): void
    {
        $resultado = preverix_auditor_clasificar_celda(
            $this->makeCell('compras_bienes', 'jefatura', true, 'alta_critica'),
            [
                $this->makeClaim(14, 'E5', 'V2'),
                $this->makeClaim(12, 'E6', 'V2'),
                $this->makeClaim(15, 'E4', 'V3'),
            ]
        );

        $this->assertSame('solo_sugerida', $resultado['estado_investigacion']);
        $this->assertSame('Solo sugerida', $resultado['estado_etiqueta']);
        $this->assertTrue($resultado['tiene_vacio']);
        $this->assertNotNull($resultado['tarea_correctiva']);
        $this->assertStringContainsString(
            'Las Bambas abastecimiento proyectos jefe compras',
            $resultado['tarea_correctiva']['descripcion']
        );
    }

    public function testCeldaConEvidenciaClienteParaE1OE3ConV1SinVacio(): void
    {
        $conE1 = preverix_auditor_clasificar_celda(
            $this->makeCell('compras_bienes', 'profesional', true, 'alta_critica'),
            [$this->makeClaim(6, 'E1', 'V1'), $this->makeClaim(14, 'E5', 'V2')]
        );
        $this->assertSame('con_evidencia_cliente', $conE1['estado_investigacion']);
        $this->assertSame('Con evidencia del cliente', $conE1['estado_etiqueta']);
        $this->assertFalse($conE1['tiene_vacio']);
        $this->assertNull($conE1['tarea_correctiva']);

        $conE3 = preverix_auditor_clasificar_celda(
            $this->makeCell('compras_bienes', 'jefatura', true, 'alta_critica'),
            [$this->makeClaim(5, 'E3', 'V1')]
        );
        $this->assertSame('con_evidencia_cliente', $conE3['estado_investigacion']);
        $this->assertFalse($conE3['tiene_vacio']);
        $this->assertNull($conE3['tarea_correctiva']);
    }

    public function testTodasLasNueveCeldasM1AM9CubiertasEnResultadoConFraseCierreYSinCoberturaTotal(): void
    {
        $celdasCubiertas = [];
        foreach (PREVERIX_AUDITOR_MATRIZ_D0 as $codigo => $meta) {
            $esNoAplica = $codigo === 'M4';
            $celdasCubiertas[] = preverix_auditor_clasificar_celda(
                $this->makeCell(
                    $meta['familia'],
                    $meta['nivel'],
                    !$esNoAplica,
                    $meta['prioridad_d0'],
                    $esNoAplica ? 'No aplica en ensayo' : null
                ),
                $esNoAplica ? [] : [$this->makeClaim($meta['orden'], 'E1', 'V1')]
            );
        }

        $resultado = preverix_auditor_construir_resultado(
            'demo',
            ['id' => 1, 'cliente' => 'Minera Las Bambas', 'codigo_demo' => 'DEMO-EXP-001'],
            $celdasCubiertas
        );

        $codigos = array_column($resultado['celdas'], 'celda');
        $this->assertCount(9, $resultado['celdas']);
        $this->assertSame(['M1', 'M2', 'M3', 'M4', 'M5', 'M6', 'M7', 'M8', 'M9'], $codigos);
        $this->assertSame([], $resultado['vacios']);
        $this->assertSame(PREVERIX_AUDITOR_FRASE_CIERRE, $resultado['frase_cierre']);

        $json = json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $this->assertStringContainsString(PREVERIX_AUDITOR_FRASE_CIERRE, $json);
        $this->assertStringNotContainsStringIgnoringCase('cobertura total', $json);
    }
}
