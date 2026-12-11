# Indicadores de Gestión — SIGTUR-IMATUR

**Última actualización:** 2026-12-09 (correcciones de la pre-defensa: CMI aparte, rangos visibles, recomendaciones, migración 099)
**Fuentes de verdad en código:**
- `app/controllers/reportes/ReportesIndicadoresTrait.php::indicadores()` — página *Indicadores de Gestión* (RF30)
- `app/controllers/DashboardController.php::index()` — Panel Principal (role-aware)
- `app/controllers/reportes/Reportes*Trait.php::stats*()` — KPIs de cabecera de cada reporte

> ⚠️ **`ReportesController` se repartió en 8 traits el 2026-08-28** (`app/controllers/reportes/`).
> Los métodos y sus firmas no cambiaron; sí la ruta del archivo. Si un método no aparece donde dice
> este documento, buscarlo en el trait de su área.

> Todos los indicadores se calculan **en vivo** sobre la base de datos en cada carga (no hay tablas de agregación ni caché). Todas las consultas filtran `is_active = TRUE` salvo las que miden bajas/eliminaciones. El "año actual" se obtiene de `date('Y')` del servidor.

---

> **Visibilidad por rol (2026-10-06).** La página de Indicadores muestra a cada rol solo las áreas cuyos
> módulos tiene asignados en *Roles y Permisos*: Personal (Empleados), Recepción (Visitantes), Formación
> (Talleres), Turismo (Rutas), Pasantes e Inventario. Los datos de las áreas ajenas no se calculan para la
> vista: `ReportesIndicadoresTrait::filtrarIndicadoresPorRol()` los vacía antes de entregarla, así no viajan
> al navegador. El Administrador ve todo. Para entrar basta tener uno de esos módulos y Reportes.

> **Correcciones de la pre-defensa (2026-12-09, migración 099).**
> - **Cuadro de Mando Integral aparte.** La página de Indicadores abre (para el Administrador) en la pestaña
>   *Cuadro de Mando Integral*: los 8 indicadores del Mapa Estratégico del tomo, 2 por perspectiva (Impacto
>   Social, Cliente, Procesos Internos, Aprendizaje y Crecimiento), con su fórmula, meta, frecuencia, barra de
>   rangos y un plan de acción sugerido. El resto quedó en la pestaña *Análisis detallado por área*.
>   Cálculo: `app/models/Cmi.php::calcular()`; vista: `app/views/reportes/_cmi.php`.
> - **Rangos editables.** Los límites deseable/peligro de cada indicador del CMI son parámetros
>   (`cmi_<código>_deseable` / `cmi_<código>_peligro`, sección *Cuadro de Mando Integral* de `/config#cmi`).
>   Valores del tomo: finalización ≥ 90 / < 70; instituciones ≥ 95 / < 85; inclusiva ≥ 80 / < 70;
>   cancelación < 10 / > 25; deterioro < 15 / > 25; ocupación ≥ 80 / < 65; adopción ≥ 90 / < 75. *Visitas
>   atendidas* es informativo (el tomo no le fija rangos). Si se guardan límites cruzados, el sistema usa los del tomo.
> - **Mismos rangos en el Panel.** Las tarjetas de ocupación y deterioro de bienes del Panel Principal y de la
>   pestaña de análisis usan `Cmi::evaluar()`, así que el color coincide con el CMI.
> - **Cada tarjeta muestra sus rangos** (Crítico · Atención · Óptimo, resaltado el vigente) y, cuando cabe, el
>   porcentaje junto a la cifra (p. ej. «1 · 3,6 % del personal»). Helpers: `app/views/inc/indicadores_helpers.php`.
> - **Recomendaciones.** En Atención/Crítico la tarjeta ofrece «Qué hacer» con acciones concretas
>   (`Indicador::recomendaciones($clave)`; las del CMI parten de la acción de mejora del tomo).
> - **Gráficas.** Cada gráfica tiene «Datos» (la tabla que la alimenta, con % del total) y «Descargar»
>   (PDF con la gráfica y su tabla, Excel o PNG): `public/assets/js/sigtur-graficas.js`. Las barras
>   horizontales crecen según la cantidad de categorías (antes las etiquetas de *Empleados por departamento* se encimaban).

## Índice

1. [Parámetros configurables (metas y umbrales)](#1-parámetros-configurables)
2. [Indicadores del Panel Principal (Dashboard)](#2-indicadores-del-panel-principal-dashboard)
3. [Indicadores de Gestión (página RF30)](#3-página-de-indicadores-de-gestión-rf30)
4. [KPIs de cabecera por reporte](#4-kpis-de-cabecera-por-reporte)
5. [Glosario de fuentes de datos](#5-glosario-de-fuentes-de-datos)

---

## 1. Parámetros configurables

Almacenados en `configuracion_sistema (clave, valor)` — editables desde **Sistema → Configuración** (migración 014). Alimentan metas y alertas.

| Clave | Valor por defecto | Para qué sirve |
|-------|-------------------|----------------|
| `meta_talleres_anio` | `0` | Meta anual de actividades formativas a ejecutar (finalizar). Denominador de la barra de progreso de Formación. |
| `meta_rutas_anio` | `0` | Meta anual de rutas turísticas a ejecutar (finalizar). Denominador de la barra de progreso de Turismo. |
| `dias_preaviso_contrato` | `30` | Ventana (días) para alertar sobre contratos próximos a vencer en el dashboard. |
| `dias_preaviso_pasante` | `15` | Ventana (días) para alertar sobre pasantes próximos a culminar en el dashboard. |

> Con meta = `0` la barra de progreso no se evalúa (evita división por cero); se muestra solo el conteo ejecutado.

---

## 2. Indicadores del Panel Principal (Dashboard)

El dashboard es **role-aware**: cada bloque solo se calcula y muestra según el rol de la sesión. Origen: `DashboardController::index()`.

**Escala de estados (2026-12-07).** Verde: **Óptimo** (ningún fallo, o la meta superada) y **Aceptable** (dentro del margen). Ámbar: **Atención** o **Regular**. Rojo: **Crítico**, **Urgente** o **Bajo**, según lo que diga mejor el indicador. Criterios del bloque Personal:

| Tarjeta | Óptimo | Aceptable | Ámbar | Rojo |
|---|---|---|---|---|
| Asistencias (cobertura de lo esperado en días hábiles cerrados) | ≥ 95 % | ≥ 85 % | Atención ≥ 70 % | Bajo |
| Contratos por vencer | 0 | 1–3 | Regular 4+ | Urgente si alguno **ya venció** con el empleado activo |
| Permisos/Reposos (se evalúan los pendientes) | 0 | 1–2 | Atención 3+, o uno pendiente con la fecha ya cumplida | — |
| Amonestaciones (en causa de despido) | 0 | — | Atención 1 | Urgente 2+ |
| Impuntualidad | 0 % | < 10 % | Regular < 25 % | Crítico |
| Ausencias (día-persona sin marcar ni justificar; excluye rotación A/B) | 0 | ≤ 3 % de lo esperado | Atención ≤ 10 % | Crítico |

Las **faltas** solo existen si alguien las registra a mano; por eso «Ausencias» cuenta los días sin marcaje (sin permiso, reposo ni vacaciones) y muestra las faltas registradas en el subtexto.

### 2.1 Bloque PERSONAL — roles 1 (Admin), 2 (RRHH)

| Indicador | Para qué sirve | Fórmula / Cómo se calcula | Fuente |
|-----------|----------------|----------------------------|--------|
| **Empleados activos** | Tamaño actual de la plantilla. | `COUNT(*)` de empleados activos. | `empleados` |
| **Asistencias del mes** | Volumen de marcajes del mes en curso. | `COUNT(*)` de asistencias donde `date_trunc('month', fecha) = mes actual`. | `asistencias` |
| **Δ Asistencias vs mes anterior** | Tendencia del cumplimiento de marcaje. | `((mes_actual − mes_anterior) / mes_anterior) × 100`. Se oculta si el mes anterior es 0 o la variación es < 0.5 %. Flecha ↑ verde / ↓ roja. | `asistencias` |
| **Contratos por vencer** | Anticipar renovaciones/egresos de personal contratado. | `COUNT(*)` de empleados `tipo_contrato='Contratado'` sin egreso con `fecha_vencimiento_contrato BETWEEN hoy AND hoy + dias_preaviso_contrato` (mig. 041). Aparte, los que **ya vencieron** con el empleado activo (alerta roja). | `empleados` + `configuracion_sistema` |
| **Asistencia por mes (4 meses)** | Mini-tendencia de marcaje. | `COUNT(*)` agrupado por `YYYY-MM`, últimos 4 meses (meses sin datos se rellenan con 0). | `asistencias` |
| **Empleados por departamento (top 8)** | Distribución de la plantilla. | `COUNT(empleados)` por departamento, orden descendente, límite 8. | `departamentos` ⟕ `empleados` |
| **Permisos/Reposos hoy** | Personal ausente justificado hoy + pendientes de aprobar. | `COUNT(*)` aprobados con `CURRENT_DATE BETWEEN fecha_inicio AND fecha_fin`; subtexto = `COUNT(estado='Pendiente')`. | `permisos_laborales` |
| **Amonestaciones (causa de despido)** | Empleados con 3+ amonestaciones activas. | Subconteo `HAVING COUNT(*) >= 3` por empleado. | `amonestaciones` |
| **Impuntualidad del mes** | % de marcajes impuntuales del mes. | `impuntuales (minutos_tarde > tolerancia) / marcajes con horario`. Color verde/ámbar/rojo (10/25 %). | `asistencias` + config `minutos_tolerancia_puntualidad` |

### 2.2 Bloque VISITAS — roles 1, 2, 5 (Recepción)

| Indicador | Para qué sirve | Fórmula / Cómo se calcula | Fuente |
|-----------|----------------|----------------------------|--------|
| **Visitas hoy** | Carga de recepción del día. | `COUNT(*)` de visitas con `DATE(hora_entrada) = hoy`. | `visitas` |
| **Δ Visitas hoy vs ayer** | Variación diaria de afluencia. | `((hoy − ayer) / ayer) × 100`, mismas reglas de ocultamiento que los demás deltas. | `visitas` |
| **Visitantes únicos (semana)** | Personas distintas atendidas en la semana en curso. | `COUNT(DISTINCT id_visitante)` desde el inicio de la semana. | `visitas` |
| **Δ Visitantes semana vs semana anterior** | Tendencia semanal de afluencia. | Delta % entre la semana actual y la previa (ventana de 7 días). | `visitas` |
| **Visitantes únicos (mes)** | Alcance mensual de recepción. | `COUNT(DISTINCT id_visitante)` del mes en curso. | `visitas` |
| **Visitas por día (14 días)** | Mini-tendencia de afluencia. | `COUNT(*)` por día, últimos 14 días (días vacíos rellenados con 0). | `visitas` |

### 2.3 Bloque FORMACIÓN Y TURISMO — roles 1, 3 (Turismo)

| Indicador | Para qué sirve | Fórmula / Cómo se calcula | Fuente |
|-----------|----------------|----------------------------|--------|
| **Actividades activas** | Carga formativa vigente. | `COUNT(*)` de talleres en estado `En Curso` o `Programado`. | `talleres` |
| **Personas formadas (año)** | Alcance formativo acumulado del año. | `COUNT(*)` de inscripciones en talleres cuyo `fecha_inicio` cae en el año actual. | `participantes_taller` ⋈ `talleres` |
| **Δ Formados vs año anterior** | Crecimiento interanual del alcance formativo. | Delta % de formados del año actual contra el año previo. | `participantes_taller` ⋈ `talleres` |
| **Rutas activas** | Oferta turística disponible. | `COUNT(*)` de rutas en estado `Activa`. | `rutas` |
| **Pasantes en curso** | Pasantías vigentes. | `COUNT(*)` de pasantes en estado `En Curso`. | `pasantes` |
| **Tasa de ocupación de actividades** | Qué tan llenas están las actividades respecto al cupo. | `SUM(inscritos) / SUM(cupo_maximo) × 100` sobre talleres del año, no cancelados y con `cupo_maximo > 0`. | `talleres` ⟕ `participantes_taller` |
| **Tasa de finalización** | Eficacia de ejecución formativa. | `finalizadas / actividades que ya debían terminar × 100` (finalizadas, canceladas, programadas con inicio pasado o en curso con cierre pasado; las futuras no cuentan como incumplidas). Verde ≥80%, ámbar ≥45%. | `talleres` |
| **Tasa de cancelación** | Pérdida/deserción de actividades. | `cancelados / total_actividades_año × 100`. | `talleres` |
| **Actividades por mes (6 meses)** | Mini-tendencia de programación. | `COUNT(*)` por `YYYY-MM`, últimos 6 meses (rellenados con 0). | `talleres` |

### 2.4 Bloque INVENTARIO — roles 1, 4 (Inventario)

| Indicador | Para qué sirve | Fórmula / Cómo se calcula | Fuente |
|-----------|----------------|----------------------------|--------|
| **Bienes activos** | Patrimonio operativo total. | `COUNT(*)` de bienes activos. | `inventario` |
| **Bienes en alerta** | Patrimonio que requiere atención. | `COUNT(*)` con `condicion IN ('Dañado','En Reparación')`. | `inventario` |
| **Bajas del año** | Desincorporaciones del año. | `COUNT(*)` de bienes con `is_active = FALSE`, `deleted_at` en el año actual. 🔴 **Mide la papelera, no las bajas** — ver H-16 en §4.7. | `inventario` |
| **Tasa de deterioro** | % del patrimonio en mal estado. | `bienes_en_alerta / total_bienes × 100`. | `inventario` |
| **Bienes por condición** | Distribución del estado del patrimonio. | `COUNT(*)` agrupado por `condicion`. | `inventario` |

### 2.5 Feed de actividad reciente — solo Admin (rol 1)

| Indicador | Para qué sirve | Fórmula / Cómo se calcula | Fuente |
|-----------|----------------|----------------------------|--------|
| **Últimas 15 operaciones** | Trazabilidad rápida de cambios en el sistema. | Últimos 15 registros del log de auditoría (tabla afectada, operación, usuario, fecha). | `audit_logs` ⟕ `usuarios` |

### 2.6 Alertas del dashboard — según rol

| Alerta | Condición que la dispara | Roles |
|--------|--------------------------|-------|
| Contratos por vencer | `kpiContratosVencen > 0` (ver 2.1) | 1, 2 |
| Amonestaciones (causa de despido) | `kpiAmonDespido > 0` (empleados con 3+ amonestaciones) | 1, 2 |
| Permisos/reposos pendientes | `kpiPermisosPendientes > 0` | 1, 2 |
| Pasantes próximos a culminar | Pasantes `En Curso` con `fecha_fin` dentro de `dias_preaviso_pasante` | 1, 3 |
| Actividades de formación vigentes | `actividades_activas > 0` | 1, 3 |
| Bienes en estado de alerta | `bienes_alerta > 0` | 1, 4 |

---

## 3. Página de Indicadores de Gestión (RF30)

Ruta: `reportes/indicadores`. Acceso: todos los roles. Origen: `ReportesController::indicadores()`. Esta vista es **transversal** (no filtra por rol — muestra todos los bloques).

> **Bloque CMI (2026-06-25):** los indicadores con prefijo **`CMI-*`** se agregaron para alinear el panel con el *Cuadro de Mando Integral* descrito en el documento del proyecto (precisión de registro, cumplimiento de jornada, documentación del personal, cobertura por parroquia, frecuencia de rutas, movimientos y asignación de inventario). Pendientes del documento que **aún no son indicadores** (requieren decisión/desarrollo): **stock mínimo de papelería** e **instituciones participantes en rutas** (ver `BACKLOG.md`); el "tiempo de generación de reportes" es una métrica operativa externa, no un indicador del sistema.

### 3.1 KPIs de resumen (tarjetas superiores)

| KPI | Para qué sirve | Fórmula | Fuente |
|-----|----------------|---------|--------|
| **Empleados** | Plantilla activa total. | `COUNT(*)` empleados activos. | `empleados` |
| **Visitas hoy** | Afluencia del día. | `COUNT(*)` visitas con `DATE(hora_entrada)=hoy`. | `visitas` |
| **Actividades activas** | Formación en curso/programada. | `COUNT(*)` talleres `En Curso`+`Programado`. | `talleres` |
| **Formados (año)** | Alcance formativo del año. | `COUNT(*)` inscripciones en talleres del año. | `participantes_taller` ⋈ `talleres` |
| **Rutas activas** | Oferta turística disponible. | `COUNT(*)` rutas `Activa`. | `rutas` |
| **Pasantes en curso** | Pasantías vigentes. | `COUNT(*)` pasantes `En Curso`. | `pasantes` |
| **Bienes activos** | Patrimonio operativo. | `COUNT(*)` inventario activo. | `inventario` |
| **Bienes en alerta** | Patrimonio en `Dañado`/`En Reparación`. | `COUNT(*)` con esas condiciones. | `inventario` |

### 3.2 Sección Personal

| Indicador | Para qué sirve | Fórmula | Fuente |
|-----------|----------------|---------|--------|
| **Empleados por departamento** | Distribución organizativa de la plantilla. | `COUNT(empleados)` por departamento (incluye departamentos con 0). | `departamentos` ⟕ `empleados` |
| **Asistencias por mes (4 meses)** | Tendencia de marcaje. | `COUNT(*)` agrupado por `YYYY-MM`, últimos 4 meses. | `asistencias` |
| **PROP-P01 — Distribución por tipo de contrato** | Composición contractual de la plantilla (estabilidad laboral). | `COUNT(*)` empleados agrupado por `tipo_contrato` (NULL/'' → "Sin especificar"). | `empleados` |
| **Clasificación (Empleado/Obrero)** | Composición por clasificación laboral. | `COUNT(*)` empleados por `clasificacion`. | `empleados` |
| **Nivel académico del personal** | Seguimiento de la formación de la plantilla, para orientar planes de estudio. | Plantilla activa (sin egresados) por `nivel_academico` y por tramo (`Empleado::TRAMOS_ACADEMICOS`: Básica, Media, Universitaria, Posgrado; valores libres → Otro; vacío → Sin registrar). Tarjetas: % universitaria (TSU en adelante), con posgrado, sin bachillerato, sin registrar; tabla por departamento. | `empleados` + `personas` |
| **Permisos/reposos vigentes hoy** | Personal ausente justificado hoy + pendientes de aprobar. | Aprobados con `CURRENT_DATE BETWEEN fecha_inicio AND fecha_fin` (por categoría) + conteo de `estado='Pendiente'`. | `permisos_laborales` |
| **Amonestaciones** | Empleados con amonestaciones activas y en causa de despido (≥3). | `COUNT(DISTINCT id_empleado)` activos + subconteo con `HAVING COUNT(*) >= 3`. | `amonestaciones` |
| **Impuntualidad del mes** | % de marcajes impuntuales en el mes actual. | `impuntuales (minutos_tarde > tolerancia) / marcajes con horario`, mes en curso. | `asistencias` + config `minutos_tolerancia_puntualidad` |
| **CMI-RH01 — Cumplimiento de jornada** | Qué proporción de las horas programadas se cumplió efectivamente. | `horas_reales / horas_programadas × 100`, mes en curso. Solo días con **marcaje completo (entrada+salida) y horario asignado**, para que un check-out faltante no distorsione el resultado. Umbral verde ≥90%, ámbar ≥75%. | `asistencias` ⋈ `empleados` ⟕ `horarios` |
| **CMI-RH02 — Precisión del registro de asistencia** | Calidad del marcaje (sin registros colgados). | `registros con hora_salida / total de registros × 100`, mes en curso. Umbral verde ≥95%, ámbar ≥85%. | `asistencias` |
| **CMI-RH03 — Documentación completa del personal** | % de expedientes con todos los recaudos obligatorios. | `empleados con faltan_obligatorios = 0 / total de empleados × 100`, vía `ExpedienteDocumento::faltantesObligatorios()` (una consulta agregada, sin N+1). Umbral verde ≥90%, ámbar ≥70%. | `empleados` + `expediente_documentos` (catálogo `RECAUDOS`) |

### 3.3 Sección Formación

| ID | Indicador | Para qué sirve | Fórmula | Fuente |
|----|-----------|----------------|---------|--------|
| — | **Talleres por mes (6 meses)** | Ritmo de programación formativa. | `COUNT(*)` por `YYYY-MM`, últimos 6 meses. | `talleres` |
| — | **Talleres por tipo** | Mezcla de Taller/Charla/Inducción. | `COUNT(*)` agrupado por `tipo_actividad`. | `talleres` |
| — | **Participantes internos vs externos** | Cuánta formación es para personal IMATUR vs comunidad. | `SUM` condicional sobre `talleres.es_interna` de las inscripciones. | `participantes_taller` ⋈ `talleres` |
| **F-3** | **Demografía de formación (año)** | Desagregación por género/edad de las personas atendidas (reporte de género). | `SUM` de `mujeres`, `hombres`, `ninas`, `ninos`, `total_atendidas` de los informes de talleres del año. | `taller_informes` ⋈ `talleres` |
| **F-4** | **Cobertura territorial** | En cuántos municipios se ejecuta formación (alcance geográfico). | `COUNT(DISTINCT municipio)` de las sedes de talleres del año, sobre el total de municipios. Incluye lista de municipios cubiertos. | `talleres` ⋈ `ubicaciones_formacion` ⋈ `parroquia` ⋈ `municipio` |
| **CMI-F01** | **Cobertura territorial por parroquia** | Alcance geográfico más fino que el municipal. | `COUNT(DISTINCT parroquia de la sede) / total de parroquias × 100`, talleres del año. Se muestra dentro de la tarjeta de Cobertura Municipal. | `talleres` ⋈ `ubicaciones_formacion` (+ `parroquia`) |
| **F-2** | **Tipo de entidad atendida** | Qué clase de público se forma (Personal IMATUR / tipo de ente externo). | Talleres y participantes agrupados por `CASE`: interna → "Personal IMATUR"; si no, `tipo_ente`; si vacío → "Sin especificar". | `talleres` ⟕ `participantes_taller` |
| **F-5** | **Capacitadores activos (top 10)** | Productividad de facilitadores (actividades y personas formadas). | Por facilitador: `COUNT(talleres)` y `SUM(inscritos)` del año, orden desc, límite 10. | `talleres` ⋈ `empleados` ⋈ `personas` ⟕ `participantes_taller` |
| **F-META** | **Meta anual de formación** | Avance contra la meta institucional de actividades ejecutadas. | `talleres_finalizados_año / meta_talleres_anio`. Numerador = `COUNT(*)` talleres `Finalizado` del año. Puede pasar de 100% (la barra se llena). Verde ≥90%, ámbar ≥45%. | `talleres` + `configuracion_sistema` |
| **PROP-F01** | **Tasa de ocupación de actividades (año)** | Eficiencia en el uso del cupo ofertado. | `SUM(inscritos) / SUM(cupo_maximo) × 100` sobre talleres del año, no cancelados, con `cupo_maximo > 0`. | `talleres` ⟕ `participantes_taller` |
| **PROP-F02** | **Tasa de finalización (año)** | Eficacia de ejecución. | `finalizadas / actividades que ya debían terminar × 100` (finalizadas, canceladas, programadas con inicio pasado o en curso con cierre pasado; las futuras no cuentan como incumplidas). Verde ≥80%, ámbar ≥45%. | `talleres` |
| **PROP-F05** | **Tasa de cancelación (año)** | Indicador de deserción/pérdida de actividades. | `cancelados / total_actividades_año × 100`. | `talleres` |

### 3.4 Sección Turismo

| ID | Indicador | Para qué sirve | Fórmula | Fuente |
|----|-----------|----------------|---------|--------|
| **T-2** | **Participantes por tipo de ruta** | Demanda relativa de cada tipo de ruta. | Por `tipo_ruta` (NULL → "General"): `COUNT(DISTINCT rutas)` y `COUNT(participantes)`. | `rutas` ⟕ `participantes_ruta` |
| **T-1** | **Meta anual de rutas** | Avance contra la meta de rutas ejecutadas. | `salidas_ejecutadas_año / meta_rutas_anio`. Numerador = `COUNT(*)` de `ruta_ejecuciones` en estado `Ejecutado` del año (mig. 078). Puede pasar de 100% (la barra se llena). Verde ≥90%, ámbar ≥45%. | `rutas` + `configuracion_sistema` |
| **T-DEMO** | **Demografía de participantes en rutas (año)** | Desagregación por género/edad de quienes recorren rutas ejecutadas en el año. | Conteos condicionales: con cédula → `personas.genero` (M/F); libres (niños/as) → `genero_libre`. Solo rutas con `COALESCE(fecha_visita, created_at)` del año. | `participantes_ruta` ⟕ `personas` (+ `EXISTS rutas`) |
| **CMI-T01** | **Frecuencia de rutas por período** | Ritmo de ejecución de rutas a lo largo del tiempo. | `COUNT(*)` de rutas `Finalizada` agrupadas por mes (`YYYY-MM` de `COALESCE(fecha_visita, created_at)`), últimos 6 meses. Gráfica de barras. | `rutas` |

> **T-3 (Instituciones participantes en rutas) — RETIRADO.** El campo `id_institucion` se eliminó del flujo de inscripción de rutas; el indicador quedó sin fuente de datos y se removió del controlador y de la vista (2026-05-31).
> **Nivel de dificultad — ELIMINADO** (migración 021). IMATUR no usa esa distinción; ya no aparece en ningún indicador, filtro ni reporte de rutas.

### 3.5 Sección Recepción (Visitas)

| Indicador | Para qué sirve | Fórmula | Fuente |
|-----------|----------------|---------|--------|
| **Visitas por día (14 días)** | Tendencia de afluencia reciente. | `COUNT(*)` por día, últimos 14 días. | `visitas` |
| **Visitas por motivo (top 6)** | Razones principales de visita. | `COUNT(*)` agrupado por `motivo` (NULL/'' → "Sin especificar"), top 6. | `visitas` |

### 3.6 Sección Inventario

| ID | Indicador | Para qué sirve | Fórmula | Fuente |
|----|-----------|----------------|---------|--------|
| — | **Inventario por categoría** | Composición del patrimonio por tipo de bien. | `COUNT(bienes)` por categoría (incluye categorías con 0). | `categorias` ⟕ `inventario` |
| — | **Inventario por condición** | Estado general del patrimonio. | `COUNT(*)` agrupado por `condicion`. | `inventario` |
| **PROP-I01** | **Tasa de depreciación operativa** | % del patrimonio deteriorado (necesidad de mantenimiento/reposición). | `deteriorados / total × 100`, donde deteriorados = `Dañado` + `En Reparación`. (En el panel se muestra como **Salud del Patrimonio** = `100 − depreciación`). | `inventario` |
| **CMI-I01** | **Precisión del registro** | Calidad de los datos del inventario. | `bienes codificados / bienes activos × 100`, donde codificado = `codigo_bn` no vacío; se excluyen los desincorporados. Desde la mig. 067 no existe la distinción Durable/Fungible: todo bien inventariado debe tener su código (la categoría y la ubicación son FK obligatorias). Umbral verde ≥95%, ámbar ≥85%. | `inventario` |
| **CMI-I02** | **Movimientos de bienes (año)** | Volumen y tipo de movimientos de patrimonio. | `COUNT(*)` por `tipo_movimiento` (Asignación/Devolución/Traslado/Baja/Mantenimiento), año actual. Donut + tabla. | `actividad_inventario` |
| **CMI-I03** | **Asignación de responsables** | % de bienes durables bajo custodia activa. | `durables cuyo ÚLTIMO movimiento = 'Asignacion' / total de durables × 100` (`DISTINCT ON (id_inventario)` ordenado por fecha desc). Informativo (sin veredicto: no todo durable requiere custodia). | `actividad_inventario` ⋈ `inventario` |

---

## 4. KPIs de cabecera por reporte

Cada reporte muestra tarjetas-resumen calculadas por su función `stats*()`. Respetan los **mismos filtros** activos del reporte (fechas, estado, etc.), salvo donde se indique.

### 4.1 Reporte de Asistencia — `statsAsistencia()` · roles 1, 2

| KPI | Fórmula | Fuente |
|-----|---------|--------|
| Total registros | `COUNT(*)` de asistencias en el rango y filtros. | `asistencias` ⋈ `empleados` ⋈ `personas` |
| Empleados con registro | `COUNT(DISTINCT id_empleado)`. | idem |
| Impuntuales | `COUNT(minutos_tarde > tolerancia)`. | idem + config `minutos_tolerancia_puntualidad` |
| Horas totales | `SUM(hora_salida - hora_entrada)` en horas (solo reporte, no nómina). | idem |

La tabla incluye columnas **Horas** y **Puntualidad** (Puntual / Impuntual +min / sin horario).

### 4.1b Reporte de Permisos y Reposos — `queryPermisos()` · roles 1, 2

Lista permisos/reposos que **se solapan** con el período (`fecha_inicio ≤ hasta AND fecha_fin ≥ desde`), filtrable por categoría/estado. KPIs: total, aprobados, en curso hoy, reposos. Columnas: empleado, categoría, tipo, desde/hasta, duración, período (En curso/Concluido), estado. Export CSV.

### 4.2 Reporte de Talleres — `statsTalleres()` · roles 1, 3

| KPI | Fórmula | Fuente |
|-----|---------|--------|
| Total actividades | `COUNT(*)` de talleres (con filtros). | `talleres` |
| Finalizados | `COUNT(estado='Finalizado')`. | `talleres` |
| En curso | `COUNT(estado='En Curso')`. | `talleres` |
| Programados | `COUNT(estado='Programado')`. | `talleres` |
| Cancelados | `COUNT(estado='Cancelado')`. | `talleres` |
| Total inscritos | `SUM` de participantes activos por taller. | `participantes_taller` |

### 4.3 Reporte de Rutas — `statsRutas()` + `statsRutasPorTipo()` · roles 1, 3

| KPI | Fórmula | Fuente |
|-----|---------|--------|
| Total rutas | `COUNT(*)` rutas activas. | `rutas` |
| Activas | `COUNT(estado='Activa')`. | `rutas` |
| Inactivas | `COUNT(estado='Inactiva')`. | `rutas` |
| En mantenimiento | `COUNT(estado='En Mantenimiento')`. | `rutas` |
| Finalizadas | `COUNT(estado='Finalizada')`. | `rutas` |
| **Demografía consolidada por tipo de ruta** | Por `tipo_ruta`: rutas, finalizadas, y `SUM` de mujeres/hombres/niñas/niños/total atendidos de los informes. | `rutas` ⟕ `ruta_informes` |

### 4.4 Reporte de Pasantes · roles 1, 3

| KPI | Fórmula | Fuente |
|-----|---------|--------|
| Total | `COUNT(*)` pasantes (con filtros). | `pasantes` |
| En curso / Culminados / Postulados / Aceptados / Rechazados | `COUNT(estado=…)` por cada estado. | `pasantes` |

### 4.5 Reporte de Visitantes — `statsVisitantes()` · roles 1, 2

| KPI | Fórmula | Fuente |
|-----|---------|--------|
| Total visitas | `COUNT(*)` en el rango de fechas. | `visitas` |
| Visitantes únicos | `COUNT(DISTINCT id_visitante)`. | `visitas` |

### 4.6 Reporte de Inventario — `statsInventario()` · roles 1, 4

| KPI | Fórmula | Fuente |
|-----|---------|--------|
| Total bienes | `COUNT(*)` inventario activo. | `inventario` |
| Nuevos / Buenos / Regulares / Dañados / En Reparación | `COUNT(condicion=…)` por cada condición. | `inventario` |

### 4.7 Reporte de Bienes Dados de Baja · roles 1, 4

> ### 🔴 H-16 — este reporte mide la **papelera**, no las desincorporaciones (detectado 2026-09-03)
>
> Desde la mig. 062 una baja es `estatus = 'Dado de baja'` **conservando `is_active = TRUE`** (el bien
> sale del inventario activo pero su registro se preserva, B-38), mientras `is_active = FALSE` es la
> **papelera** de registros creados por error. Las tres consultas de este reporte filtran por
> `is_active = FALSE AND deleted_at IS NOT NULL`, así que:
>
> - una **desincorporación real nunca aparece** aquí;
> - un registro **borrado por equivocación sí** aparece, contado como baja.
>
> El dato correcto ya existe en el modelo: `Inventario::desincorporados()` (filtra por `EST_BAJA`), que
> es lo que usa la pestaña *Desincorporados* del listado. Pendiente de corregir en
> `ReportesInventarioTrait::bajasInventario()` y sus dos exportaciones — ver `BACKLOG.md` §4.

| KPI | Fórmula **hoy en el código** (defectuosa) | Fuente |
|-----|---------|--------|
| Total histórico de bajas | `COUNT(*)` con `is_active=FALSE AND deleted_at IS NOT NULL`. **Debería ser** `estatus = 'Dado de baja'`. | `inventario` |
| Bajas del año | Igual, con `EXTRACT(YEAR FROM deleted_at) = año actual`. **Debería** fecharse por el movimiento de baja. | `inventario` |

---

## 5. Glosario de fuentes de datos

| Tabla | Rol en los indicadores |
|-------|------------------------|
| `empleados` | Plantilla, contratos, deltas de personal. |
| `asistencias` | Marcaje diario; tendencias mensuales. |
| `departamentos` | Agrupación organizativa. |
| `visitas` / `visitantes` | Afluencia, recepción, visitantes únicos. |
| `talleres` | Actividades formativas; estados, tipos, cupos, metas. |
| `participantes_taller` | Inscripciones (formados); internos/externos; ocupación. |
| `taller_informes` | Demografía consolidada de formación (género/edad). |
| `ubicaciones_formacion` / `parroquia` / `municipio` | Cobertura territorial de formación. |
| `rutas` | Oferta turística; estados; metas; tipos de ruta. |
| `participantes_ruta` | Inscripciones a rutas; demografía (con cédula y libre). |
| `ruta_informes` | Demografía consolidada de rutas ejecutadas. |
| `pasantes` | Pasantías por estado. |
| `inventario` | Patrimonio; condición; deterioro; bajas. |
| `categorias` | Composición del patrimonio. |
| `audit_logs` | Feed de actividad reciente. |
| `configuracion_sistema` | Metas anuales y umbrales de alerta. |

---

## Notas de cálculo (importantes para interpretar los números)

1. **"Año actual" = año del servidor** (`date('Y')`). No es año fiscal ni móvil.
2. **Deltas del dashboard** se ocultan cuando el período base es 0 (no hay con qué comparar) o la variación absoluta es < 0.5 % (ruido).
3. **Rutas "ejecutadas"** = estado `Finalizada`, contadas por `fecha_visita` (o `created_at` si no hay fecha de visita). Cada ejecución es un evento único: dos recorridos del mismo lugar en fechas distintas cuentan como dos rutas finalizadas.
4. **Talleres "ejecutados"** = estado `Finalizado`, contados por `fecha_inicio`.
5. **Ocupación** ignora actividades sin cupo definido (`cupo_maximo > 0`) y las canceladas, para no distorsionar el porcentaje. El cupo es **estimación no bloqueante** (se puede exceder al inscribir; solo advierte).
6. **Demografía de formación** proviene del **informe** del taller (`taller_informes`), que es un dato consolidado capturado manualmente — no se deriva de la lista de inscritos.
7. **Demografía de rutas** sí se deriva de los participantes: género de `personas` para inscritos con cédula y `genero_libre` para niños/as sin cédula.
8. Todos los conteos de personas/actividades excluyen registros con soft-delete (`is_active = FALSE`), excepto los indicadores de bajas de inventario, que precisamente miden lo eliminado.
