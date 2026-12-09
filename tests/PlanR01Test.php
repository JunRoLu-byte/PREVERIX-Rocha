<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/app/estratega-data.php';

final class PlanR01Test extends TestCase
{
    private function offlineCatalog(): array
    {
        return [
            'claims_by_ref' => [
                'DEMO-AFI-001' => [
                    'afirmacion_id' => 1,
                    'afirmacion_version_id' => '00000000-0000-4000-8000-000000000001',
                    'estado_e' => 'E1',
                    'simulado' => true,
                    'cargo_id' => null,
                    'canal_id' => 10,
                ],
                'DEMO-AFI-006' => [
                    'afirmacion_id' => 6,
                    'afirmacion_version_id' => '00000000-0000-4000-8000-000000000006',
                    'estado_e' => 'E1',
                    'simulado' => true,
                    'cargo_id' => 103,
                    'canal_id' => null,
                ],
                'DEMO-AFI-005' => [
                    'afirmacion_id' => 5,
                    'afirmacion_version_id' => '00000000-0000-4000-8000-000000000005',
                    'estado_e' => 'E3',
                    'simulado' => true,
                    'cargo_id' => 102,
                    'canal_id' => null,
                ],
                'DEMO-AFI-016' => [
                    'afirmacion_id' => 16,
                    'afirmacion_version_id' => '00000000-0000-4000-8000-000000000016',
                    'estado_e' => 'E3',
                    'simulado' => true,
                    'cargo_id' => 108,
                    'canal_id' => null,
                ],
                'DEMO-AFI-012' => [
                    'afirmacion_id' => 12,
                    'afirmacion_version_id' => '00000000-0000-4000-8000-000000000012',
                    'estado_e' => 'E6',
                    'simulado' => true,
                    'cargo_id' => 109,
                    'canal_id' => null,
                ],
                'DEMO-AFI-017' => [
                    'afirmacion_id' => 17,
                    'afirmacion_version_id' => '00000000-0000-4000-8000-000000000017',
                    'estado_e' => 'E5',
                    'simulado' => true,
                    'cargo_id' => 110,
                    'canal_id' => null,
                ],
            ],
            'cargos_by_code' => [
                'DEMO-CAR-002' => ['id' => 102, 'simulado' => true, 'claims' => []],
                'DEMO-CAR-003' => ['id' => 103, 'simulado' => true, 'claims' => []],
                'DEMO-CAR-008' => ['id' => 108, 'simulado' => true, 'claims' => []],
                'DEMO-CAR-009' => ['id' => 109, 'simulado' => true, 'claims' => []],
                'DEMO-CAR-010' => ['id' => 110, 'simulado' => true, 'claims' => []],
            ],
            'canales_by_code' => [
                'DEMO-CAN-001' => ['id' => 10, 'simulado' => true],
            ],
        ];
    }

    private function validPlanData(): array
    {
        return [
            'plan_r01' => [
                [
                    'paso' => 1,
                    'accion' => 'Registro: iniciar inscripción en el portal de proveedores oficial registrado (dato simulado).',
                    'cargo_o_canal' => 'DEMO-CAN-001 portal de proveedores',
                    'pertinencia' => 'alta',
                    'confianza' => 'E1 - Confirmado por el cliente (V2)',
                    'afirmaciones_citadas' => ['DEMO-AFI-001'],
                    'es_verificacion' => false,
                    'simulado' => true,
                ],
                [
                    'paso' => 2,
                    'accion' => 'Categoría: validar clasificación de rejillas y tuberías FRP/PRFV con el comprador simulado.',
                    'cargo_o_canal' => 'DEMO-CAR-003',
                    'pertinencia' => 'alta',
                    'confianza' => 'E1 - Confirmado por el cliente (V1)',
                    'afirmaciones_citadas' => ['DEMO-AFI-006'],
                    'es_verificacion' => false,
                    'simulado' => true,
                ],
                [
                    'paso' => 3,
                    'accion' => 'Interlocutor: acudir por vía oficial a la jefatura de abastecimiento de bienes simulada.',
                    'cargo_o_canal' => 'DEMO-CAR-002',
                    'pertinencia' => 'alta',
                    'confianza' => 'E3 - Corroborado por fuentes independientes (V1)',
                    'afirmaciones_citadas' => ['DEMO-AFI-005'],
                    'es_verificacion' => false,
                    'simulado' => true,
                ],
                [
                    'paso' => 4,
                    'accion' => 'Presentación: remitir ficha técnica FRP/PRFV para revisión del usuario técnico simulado.',
                    'cargo_o_canal' => 'DEMO-CAR-008',
                    'pertinencia' => 'alta',
                    'confianza' => 'E3 - Corroborado por fuentes independientes (V1)',
                    'afirmaciones_citadas' => ['DEMO-AFI-016'],
                    'es_verificacion' => false,
                    'simulado' => true,
                ],
                [
                    'paso' => 5,
                    'accion' => 'Evaluación: verificar criterios técnicos y resolver conflicto sobre ingeniería de confiabilidad.',
                    'cargo_o_canal' => 'DEMO-CAR-009',
                    'pertinencia' => 'media',
                    'confianza' => 'E6 - Pendiente o en conflicto (V2)',
                    'afirmaciones_citadas' => ['DEMO-AFI-012'],
                    'es_verificacion' => true,
                    'simulado' => true,
                ],
                [
                    'paso' => 6,
                    'accion' => 'Solicitud de cotización: verificar hipótesis de interlocución antes de aguardar RFQ oficial.',
                    'cargo_o_canal' => 'DEMO-CAR-010',
                    'pertinencia' => 'alta',
                    'confianza' => 'E5 - Sugerido por PREVERIX (V2)',
                    'afirmaciones_citadas' => ['DEMO-AFI-017'],
                    'es_verificacion' => true,
                    'simulado' => true,
                ],
            ],
            'vacios_que_limitan_el_plan' => [
                'M1: Evidencia parcial (solo E4/V2 sin confirmación vigente E1/V1 del cliente).',
                'M9: Solo sugerida/en conflicto (DEMO-AFI-012 en E6/V2).',
            ],
            'advertencia' => PREVERIX_ESTRATEGA_ADVERTENCIA,
        ];
    }

    public function testPlanValidoDeCincoAOchoPasosEsAceptado(): void
    {
        $catalogo = $this->offlineCatalog();
        $plan6 = $this->validPlanData();

        $res6 = preverix_estratega_validar_plan_con_catalogo(
            'demo',
            json_encode($plan6, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $catalogo
        );
        $this->assertCount(6, $res6['plan_normalizado']['plan_r01']);
        $this->assertCount(6, $res6['pasos_resueltos']);
        $this->assertSame(PREVERIX_ESTRATEGA_ADVERTENCIA, $res6['plan_normalizado']['advertencia']);

        $plan5 = $plan6;
        $plan5['plan_r01'] = array_slice($plan5['plan_r01'], 0, 5);
        $res5 = preverix_estratega_validar_plan_con_catalogo(
            'demo',
            json_encode($plan5, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $catalogo
        );
        $this->assertCount(5, $res5['plan_normalizado']['plan_r01']);
    }

    public function testPlanConPasoSinCitaEnAfirmacionesCitadasEsRechazado(): void
    {
        $plan = $this->validPlanData();
        $plan['plan_r01'][0]['afirmaciones_citadas'] = [];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('SIN_CITA');

        preverix_estratega_validar_plan_con_catalogo(
            'demo',
            json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $this->offlineCatalog()
        );
    }

    public function testPlanQueMezclaPertinenciaYConfianzaEsRechazado(): void
    {
        $catalogo = $this->offlineCatalog();

        $planPertinenciaConE = $this->validPlanData();
        $planPertinenciaConE['plan_r01'][0]['pertinencia'] = 'alta E1';
        try {
            preverix_estratega_validar_plan_con_catalogo(
                'demo',
                json_encode($planPertinenciaConE, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                $catalogo
            );
            $this->fail('Debió rechazar pertinencia con estado de confianza incrustado.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('pertinencia', $e->getMessage());
        }

        $planConfianzaConPertinencia = $this->validPlanData();
        $planConfianzaConPertinencia['plan_r01'][0]['confianza'] = 'Alta - E1';
        $this->expectException(InvalidArgumentException::class);
        preverix_estratega_validar_plan_con_catalogo(
            'demo',
            json_encode($planConfianzaConPertinencia, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $catalogo
        );
    }

    public function testPlanConE5SinVerificacionODemoNoSimuladoEsRechazado(): void
    {
        $catalogo = $this->offlineCatalog();

        $planSinVerificacion = $this->validPlanData();
        $planSinVerificacion['plan_r01'][5]['es_verificacion'] = false;
        try {
            preverix_estratega_validar_plan_con_catalogo(
                'demo',
                json_encode($planSinVerificacion, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                $catalogo
            );
            $this->fail('Debió rechazar paso E5 sin es_verificacion=true.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('REGLA_VERIFICACION_E5_E6', $e->getMessage());
        }

        $planNoSimulado = $this->validPlanData();
        $planNoSimulado['plan_r01'][0]['simulado'] = false;
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('REGLA_SIMULADO');
        preverix_estratega_validar_plan_con_catalogo(
            'demo',
            json_encode($planNoSimulado, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $catalogo
        );
    }
}
