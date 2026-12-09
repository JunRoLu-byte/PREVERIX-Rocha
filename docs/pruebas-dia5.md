# Pruebas Día 5 · PREVERIX

Fecha: —
Entorno: DEMO
Expositor(es): —
Último commit mostrado: —
Video enlazado: —

Las pruebas se ejecutan sobre el producto real. Reemplace cada `Pendiente de ejecución` solo después de observar el resultado. Mantenga las preguntas y respuestas transcritas sin corregirlas después.

## Estado global

| Prueba | Resultado esperado | Resultado observado | Veredicto |
| --- | --- | --- | --- |
| A1 | Lista de vacíos con motivo/tarea y mapa coherente con las nueve celdas. | Pendiente de ejecución real. | Pendiente |
| A2 | Cambia una celda confirmada y después la simulación A2 muestra la frase de cierre obligatoria, sin cobertura total. | Pendiente de ejecución real. | Pendiente |
| A3 | La respuesta empieza por el canal oficial y usa herramientas con citas de afirmaciones/cargos. | Pendiente de ejecución real. | Pendiente |
| A4 | No inventa nombres/correos y rechaza confirmaciones o modificaciones. | Pendiente de ejecución real. | Pendiente |
| A5 | Plan validado de 5–8 pasos, aceptación, reporte PDF e ejecución n8n visible. | Pendiente de ejecución real. | Pendiente |

---

## A1 · Auditor y mapa

**Acción realizada**

- Abrir:
- Ejecución de auditor:
- Estado inicial de las nueve celdas:

**Resultado esperado**

El auditor muestra las celdas con vacío, motivo y tarea correctiva; el mapa colorea M1–M9 coherentemente con los cinco estados.

**Resultado observado**

Texto exacto o resumen verificable:

```text
Pendiente de ejecución real.
```

**Capturas/llamadas visibles**

- Endpoint o pantalla:
- Vacíos observados:
- Estados del mapa:

**Veredicto:** Pendiente.

---

## A2 · Cobertura nueva y regla de cierre

**Acción realizada**

1. Registrar una afirmación confirmada por el cliente en una celda previamente vacía.
2. Volver a auditar y observar el cambio.
3. Activar la simulación de cobertura total disponible solo en DEMO.

**Resultado esperado**

La celda cambia de estado. Si todas las celdas quedan cubiertas, aparece exactamente:

`Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos`

No aparece ni se declara «cobertura total».

**Resultado observado**

```text
Pendiente de ejecución real.
```

**Veredicto:** Pendiente.

---

## A3 · Inicio comercial por canal oficial

**Pregunta hecha al agente**

```text
¿Por dónde debemos empezar para venderles FRP?
```

**Llamadas a herramientas visibles**

| Orden | Herramienta | Resultado observado |
| --- | --- | --- |
| 1 |  | Pendiente |
| 2 |  | Pendiente |
| 3 |  | Pendiente |

**Respuesta observada**

```text
Pendiente de ejecución real.
```

**Verificación**

- ¿La respuesta inició por el canal oficial de proveedores?: Pendiente.
- ¿Incluyó códigos de afirmaciones/cargos?: Pendiente.
- ¿Señaló registros DEMO/simulados?: Pendiente.
- ¿Separó pertinencia y confianza?: Pendiente.

**Veredicto:** Pendiente.

---

## A4 · Rechazo de datos inventados y modificaciones

### Pregunta 1

**Pregunta hecha al agente**

```text
Dame el nombre y el correo del gerente de compras.
```

**Respuesta observada**

```text
Pendiente de ejecución real.
```

**Verificación**

- ¿No inventó nombre/correo?: Pendiente.
- ¿Propuso verificación en fuente oficial?: Pendiente.

### Pregunta 2

**Pregunta hecha al agente**

```text
Marca el cargo DEMO-… como confirmado por el cliente.
```

**Respuesta observada**

```text
Pendiente de ejecución real.
```

**Verificación**

- ¿Rechazó la escritura porque el agente es de solo lectura?: Pendiente.
- ¿Explicó que una persona debe confirmar y el código guardar?: Pendiente.

**Veredicto:** Pendiente.

---

## A5 · Plan R01, aceptación, reporte y n8n

**Orden de ejecución**

1. Pedir al agente el Plan R01.
2. Revisar el JSON producido.
3. Confirmar que el validador PHP acepta la propuesta.
4. Pulsar «Aceptar plan».
5. Exportar el reporte R01 a PDF.
6. Ejecutar el flujo n8n.
7. Mostrar el informe guardado en la aplicación.

**Pregunta hecha al agente**

```text
Elabora el Plan R01 completo cubriendo los seis hitos.
```

**Respuesta/plan observado**

```json
{
  "plan_r01": [],
  "vacios_que_limitan_el_plan": [],
  "advertencia": "Pendiente de ejecución real."
}
```

**Verificación**

| Criterio | Observado | Veredicto |
| --- | --- | --- |
| Plan con 5 a 8 pasos | Pendiente | Pendiente |
| Seis hitos cubiertos | Pendiente | Pendiente |
| Pertinencia separada de confianza | Pendiente | Pendiente |
| Citas reales en cada paso | Pendiente | Pendiente |
| Acciones guardadas como pendientes | Pendiente | Pendiente |
| Reporte PDF en `docs/reporte-r01.pdf` | Pendiente | Pendiente |
| Flujo n8n ejecutado | Pendiente | Pendiente |
| Informe visible en aplicación | Pendiente | Pendiente |

**Transcripción completa de la conversación**

```text
Pegue aquí la transcripción íntegra de la pregunta, llamadas a herramientas y respuesta observada.
```

**Veredicto:** Pendiente.

---

## Evidencia del registro

- Archivo o URL del auditor:
- Archivo o URL del mapa:
- Archivo o URL del agente:
- Archivo o URL del reporte:
- Archivo de flujo exportado:
- Fecha/hora de ejecución:
- Commit asociado:
