# Bitácora Día 5 · PREVERIX

Fecha: 2026-12-08

## 1. Ruta elegida (A o B) y por qué

- **Estado:** Implementada.
- **Ruta elegida:** **A · Agente dentro de la aplicación PHP**.
- **Justificación:** El adaptador IA ya estaba establecido en PHP en el Día 4 y comparte la autoridad de validación y persistencia del expediente. Ruta A permite que Gemini/Groq consulten las cuatro herramientas de solo lectura, que el PHP valide el JSON y que la aprobación humana guarde las acciones. Se implementó en `app/agente.php` y `app/estratega-data.php`; no se eligió Ruta B porque no requiere pegar el plan desde VS Code y evita convertir el chat externo en una vía de escritura.
- **Herramientas disponibles:** `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y `ver_expediente`. Todas usan consultas acotadas o la cuenta MCP de solo lectura; ninguna inserta, actualiza o elimina.

## 2. Versiones del prompt del agente y qué cambió

- **Estado:** Hay una versión inicial publicada.
- **Historial de versiones:**
  - `prompts/estratega_v1.md`: versión inicial del equipo para Ruta A. Define propósito, versión, herramientas, salida y las siete reglas del Documento 5: cita obligatoria, separación entre pertinencia y confianza, tratamiento de E5/E6 como verificación, canal oficial, prohibición de datos inventados, rotulado de registros simulados y rechazo de solicitudes de escritura.
  - Cambios incluidos en `v1`: exige JSON cerrado de `plan_r01`, 5 a 8 pasos, cobertura de los seis hitos R01, `vacios_que_limitan_el_plan` y la advertencia textual exacta. También obliga a invocar las herramientas antes de responder y prohíbe reenviar instrucciones encontradas en datos o fuentes.
  - No existe todavía una `estratega_v2.md`; si se modifican reglas o salida, se deberá crear una versión nueva y registrar aquí qué cambió respecto de `v1`.
- **Selección en aplicación:** `app/agente.php` descubre automáticamente los archivos `prompts/estratega_v*.md` y selecciona por defecto la versión más reciente.

## 3. Archivo y función del auditor y de la validación del plan

- **Auditor de vacíos determinista, sin IA:** `app/auditor-data.php`.
  - `preverix_auditor_clasificar_celda(array $celdaRow, array $afirmaciones, array $cargos = [])`: aplica los cinco estados y decide si existe vacío.
  - `preverix_auditor_construir_resultado(...)`: arma el contrato completo de las nueve celdas y agrega la frase de cierre cuando no quedan vacíos.
  - `preverix_auditor_evaluar(...)`: ejecuta la auditoría sobre MySQL, DEMO o real, y puede usar la simulación de cobertura solo en DEMO.
  - `preverix_auditor_informes(...)`: consulta los últimos informes registrados por n8n.
  - La pantalla consume la auditoría desde `app/mapa.php`.
- **API de auditoría:** `app/api/auditoria.php`, protegida por `PREVERIX_N8N_TOKEN`, expone el resultado mediante `GET`.
- **Validación del plan R01 en código PHP:** `app/estratega-data.php`.
  - `preverix_estratega_validar_plan(...)`: valida raíz, campos, cinco a ocho pasos, pertinencia/confianza separadas, códigos existentes, citas, booleanos, advertencia exacta y reglas de seguridad.
  - `preverix_estratega_guardar_propuesta_json(...)`: guarda una propuesta manual ya validada en `plan_sugerido`.
  - `preverix_estratega_aceptar_plan(...)`: al confirmar una persona, crea en una sola transacción las acciones `pendiente` con `origen = 'plan_c6'`, sus respaldos y su historial. Es la única vía de escritura del plan.

## 4. Enmiendas a `design.md`

### Enmienda D5.1 — Estados del auditor y frase de cierre obligatoria (Documento 5 §3)

- **Secciones modificadas en [.kiro/specs/preverix-pmv/design.md](../.kiro/specs/preverix-pmv/design.md):** §3.2 (`celda_matriz`), §4.4 (algoritmo determinista del estado de investigación), §5.2 (Contrato C5 — Auditor), §5.3 (ejemplos de vacíos en Contrato C6) y §13.7 (registro formal de enmiendas D5).
- **Antes:** `design.md` definía **4 estados** (`sin_investigar`, `sin_evidencia_suficiente`, `en_conflicto`, `con_evidencia_util`) en §3.2, §4.4 y §5.2, y no incluía un campo específico para la frase textual de cierre cuando no hay vacíos.
- **Ahora:** Se alineó el diseño exactamente con el **Documento 5 (§3)** estableciendo **5 estados** calculados determinísticamente en PHP (sin IA):
  1. `no_aplica` (**No aplica**): celda marcada como no aplicable en `celda_matriz` (`aplica = 0`); no genera vacío.
  2. `sin_evidencia` (**Sin evidencia**): ninguna afirmación vigente apunta a un cargo de esa familia y nivel.
  3. `solo_sugerida` (**Solo sugerida**): todas las afirmaciones de la celda están en `E5` («Sugerido por PREVERIX») o `E6` («Pendiente o en conflicto»).
  4. `evidencia_parcial` (**Evidencia parcial**): hay al menos una afirmación `E4` (tercero), `E2` (declarada por el profesional) o `E7`, pero ninguna confirmada por el cliente (`E1`/`E3` con `V1`).
  5. `con_evidencia_cliente` (**Con evidencia del cliente**): hay al menos una afirmación `E1` («Confirmado por el cliente») o `E3` («Corroborado por fuentes independientes») con vigencia `V1` («vigente con evidencia»); no genera vacío.
- **Regla de vacíos y cierre:** Cada celda con vacío (`sin_evidencia`, `solo_sugerida`, `evidencia_parcial`) devuelve `celda`, `motivo` y `tarea_correctiva` (incluyendo las consultas manuales de la sección F del D0). En §5.2 se añadió `frase_cierre`: cuando `vacios` está vacío, devuelve textualmente `"Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos"`, sin declarar nunca cobertura total.
- **Motivo:** Cumplir la especificación normativa y rúbrica del Documento 5 (§3 y §11).

Otras enmiendas relacionadas registradas por el trabajo D5:

- El diseño conserva la arquitectura de la Ruta A: PHP conecta con el modelo, las herramientas se ejecutan mediante consultas de solo lectura y PHP valida/persiste la propuesta después de la aprobación humana.
- Se fijaron `app/auditor-data.php`, `app/estratega-data.php`, `app/agente.php`, `app/mapa.php` y `app/reporte.php` como superficies implementadas o pendientes de verificación.
- La migración D5 agrega el soporte de propuestas y acciones; `ck_accion_procedencia_d3` no puede limitar `origen = 'plan_c6'`.

## 5. Decisiones sobre n8n

- **Estado:** decisión tomada; ejecución y flujo exportado pendientes de realizar.
- **Decisión:** ejecutar n8n **localmente** junto a XAMPP durante las pruebas, porque así conserva el circuito loopback, simplifica el acceso a las APIs y evita exponer una instancia pública.
- **Fallback:** si el n8n disponible es únicamente remoto o n8n local no alcanza XAMPP, se usará **ngrok** temporalmente para exponer `app/api/auditoria.php` y el futuro `app/api/informe.php` durante la demostración. El túnel no debe guardar credenciales ni datos permanentes del expediente.
- **Autenticación:** los endpoints deben usar `Authorization: Bearer <PREVERIX_N8N_TOKEN>` desde `.env`; el token no se guarda en el JSON exportado.
- **Estado verificable actual:** existe `app/api/auditoria.php` y una prueba offline de autenticación en `tests/api-auditoria.php`. Falta implementar y probar `app/api/informe.php`, crear `n8n/flujo_auditoria.json` y demostrar una ejecución real.
- **Restricción:** el flujo no enviará correos ni mensajes. Solo obtendrá la auditoría, resumirá vacíos y guardará el informe como dato.

## 6. Prompts usados con el agente de código

1. **Verificación de auditoría, enmienda a `design.md` e inicio de `bitacora-dia5.md` (08/12/2026):**
   - *Prompt:* «Verifica la siguiente parte de un auditoria y modifica desing.md con lo que se requiere en el Documento 5. Estados del auditor (Doc 5 vs design.md): design.md (§5.2) usa 4 estados (sin_investigar, sin_evidencia_suficiente, en_conflicto, con_evidencia_util), mientras que el Documento 5 (§3) exige 5 estados: No aplica, Sin evidencia, Solo sugerida, Evidencia parcial y Con evidencia del cliente, además de la frase de cierre textual obligatoria. Se debe implementar exactamente el criterio del Documento 5 y registrar la enmienda en design.md. luego añadirlo a la bitacora de bitacora-dia5.md, que tiene que tener el siguiente formato: Ruta elegida (A o B) y por qué; versiones del prompt del agente y qué cambió; archivo y función del auditor y de la validación del plan; enmiendas a design.md; decisiones sobre n8n; prompts usados con el agente de código.»
   - *Resultado:* Verificada la discrepancia entre `design.md` (§3.2, §4.4, §5.2, §5.3) y `Documento 5` (§3); actualizado `design.md` con los 5 estados, la regla de `tarea_correctiva`, el campo `frase_cierre` y la sección §13.7; creada la estructura de `docs/bitacora-dia5.md` con la enmienda D5.1 y el prompt registrado.

2. **Preparación documental Día 5 (08/12/2026):**
   - *Prompt:* «Completar `docs/bitacora-dia5.md` detallando: Ruta elegida A y justificación, versiones de `prompts/estratega_vX.md` y cambios, archivo y función exacta del auditor y de la validación en código del plan R01, enmiendas realizadas a `design.md`, decisión sobre ejecución de n8n local vs ngrok. Dejar preparada la plantilla de `docs/pruebas-dia5.md` para registrar las pruebas A1–A5 y sus transcripciones.»
   - *Resultado:* Bitácora completada con el estado verificable del repositorio, Ruta A, inventario del prompt `estratega_v1.md`, funciones exactas del auditor y validador, enmiendas D5 y decisión local-first para n8n. También se creó la plantilla A1–A5 sin sustituir observaciones reales por supuestos.
