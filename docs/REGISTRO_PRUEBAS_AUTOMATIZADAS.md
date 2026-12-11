# Registro de pruebas automatizadas — SIGTUR-IMATUR

Generado por `php tests/run.php --registro=...` el 11/12/2026 a las 13:32 (PHP 8.1.10).

Las pruebas verifican la lógica de cálculo y las reglas de negocio sin tocar la base de datos (runner propio, sin dependencias). **Resultado: 261 casos ejecutados, 261 aprobados, 0 fallidos.**

## Resumen por módulo

| Módulo / función probada | Casos |
|---|---:|
| Usuario::passwordPolicyError | 4 |
| Vacacion::diasPorAnios (15 + años, tope 30) | 4 |
| Vacacion::aniosServicio / derechoAcumulado | 3 |
| Util::duracionMin / minutosEnTexto | 7 |
| Util::edad | 4 |
| Empleado::tiempoServicio | 3 |
| Nomina::calcular — asignaciones | 10 |
| Nomina::calcular — deducciones y aportes | 8 |
| Nomina::calcular — alícuotas y divisas | 6 |
| Nomina::calcular — comisión de servicio | 3 |
| Nomina::codigoGrado (mapeo de nivel académico) | 12 |
| Nomina::tipoPersonal (5 tipos = 5 hojas del formato) | 7 |
| Nomina::cobraResponsabilidad (solo alto nivel, 2026-10-11) | 6 |
| BonoVacacional::condicion (N-1: los días van por fijo/contratado, mig. 085) | 5 |
| Nomina::calcular — días del bono en la alícuota (base de la condición + años) | 2 |
| Nomina::aniosAdministracion | 3 |
| Feriado::pascua (algoritmo Gregoriano anónimo) | 7 |
| Feriado::movibles | 6 |
| Feriado::movibles — cada día cae en su día de semana | 1 |
| Liquidacion::calcularMes — fila 17 de INTERESES | 8 |
| Liquidacion::calcularMeses — encadenado filas 15-18 | 7 |
| Liquidacion::calcularMes — cambios de días de la plantilla | 4 |
| Liquidacion::diasDeposito (art. 142 a/b) | 12 |
| Liquidacion::diasRetroactivo (art. 142 c) | 4 |
| Liquidacion::calcularResumen (hoja FORMATO, art. 142 d) | 8 |
| Liquidacion::calcularMora (hoja INTERES DE MORA) | 4 |
| Liquidacion::mesesCompletos / tiempoServicio | 3 |
| CodificacionBienes::calcularSiguiente | 10 |
| Util::numeroALetras / montoALetras / fechaEnLetras | 12 |
| Util::dispositivo (bitácora de accesos, mig. 089) | 7 |
| Controller::emailValido / telefonoValido / rifValido / normalizarRif | 12 |
| Inventario::componerCodigo / descripcionOficial | 3 |
| Empleado::elegibleParaFijo | 5 |
| Taller::actualizarPersona — lista blanca de columnas | 3 |
| Taller::cuerpoOficioPropuesto (oficio de formación, D-NEW01) | 5 |
| Nomina::diasAguinaldoEn (días del aguinaldo por año, mig. 092) | 7 |
| Indicador::estado (semáforo de los indicadores, pre-defensa 2026-12-09) | 10 |
| Indicador::pct / num / franjas | 9 |
| Cmi (Cuadro de Mando Integral, mig. 099) | 8 |
| Amonestacion: fundamento legal (art. 79 LOTTT, mig. 099) | 6 |
| Documento: piezas comunes de los documentos imprimibles (2026-12-11) | 11 |
| sigtur_uid (ids únicos para label[for] en bucles) | 2 |

## Detalle de casos

| ID | Módulo / función | Caso de prueba | Esperado | Obtenido | Resultado |
|---|---|---|---|---|---|
| PA-001 | Usuario::passwordPolicyError | rechaza contraseña corta | Se cumple | Se cumple | Aprobada |
| PA-002 | Usuario::passwordPolicyError | rechaza sin número | Se cumple | Se cumple | Aprobada |
| PA-003 | Usuario::passwordPolicyError | rechaza sin letra | Se cumple | Se cumple | Aprobada |
| PA-004 | Usuario::passwordPolicyError | acepta válida (letra+número, >=8) | Se cumple | Se cumple | Aprobada |
| PA-005 | Vacacion::diasPorAnios (15 + años, tope 30) | 0 años → 15 | 15 | 15 | Aprobada |
| PA-006 | Vacacion::diasPorAnios (15 + años, tope 30) | 5 años → 20 | 20 | 20 | Aprobada |
| PA-007 | Vacacion::diasPorAnios (15 + años, tope 30) | 20 años → 30 (tope) | 30 | 30 | Aprobada |
| PA-008 | Vacacion::diasPorAnios (15 + años, tope 30) | 100 años → 30 (tope) | 30 | 30 | Aprobada |
| PA-009 | Vacacion::aniosServicio / derechoAcumulado | 3 años cumplidos de servicio | 3 | 3 | Aprobada |
| PA-010 | Vacacion::aniosServicio / derechoAcumulado | acumulado 2 años = 15 + 16 | 31 | 31 | Aprobada |
| PA-011 | Vacacion::aniosServicio / derechoAcumulado | usa fecha_ingreso_administracion (comisión) si existe | 5 | 5 | Aprobada |
| PA-012 | Util::duracionMin / minutosEnTexto | 0 → 0 min | '0 min' | '0 min' | Aprobada |
| PA-013 | Util::duracionMin / minutosEnTexto | 59 sigue en minutos | '59 min' | '59 min' | Aprobada |
| PA-014 | Util::duracionMin / minutosEnTexto | 60 → 1 h | '1 h' | '1 h' | Aprobada |
| PA-015 | Util::duracionMin / minutosEnTexto | 226 → 3 h 46 min | '3 h 46 min' | '3 h 46 min' | Aprobada |
| PA-016 | Util::duracionMin / minutosEnTexto | reescribe observación vieja | 'Marcaje de entrada automático — Impuntual (3 h 46 min)' | 'Marcaje de entrada automático — Impuntual (3 h 46 min)' | Aprobada |
| PA-017 | Util::duracionMin / minutosEnTexto | menos de 60 no cambia | 'Impuntual (20 min)' | 'Impuntual (20 min)' | Aprobada |
| PA-018 | Util::duracionMin / minutosEnTexto | null → vacío | '' | '' | Aprobada |
| PA-019 | Util::edad | 20 años cumplidos | 20 | 20 | Aprobada |
| PA-020 | Util::edad | fecha futura → null | Se cumple | Se cumple | Aprobada |
| PA-021 | Util::edad | fecha vacía → null | Se cumple | Se cumple | Aprobada |
| PA-022 | Util::edad | fecha inválida → null | Se cumple | Se cumple | Aprobada |
| PA-023 | Empleado::tiempoServicio | incluye "1 año" | Se cumple | Se cumple | Aprobada |
| PA-024 | Empleado::tiempoServicio | sin fecha → — | '—' | '—' | Aprobada |
| PA-025 | Empleado::tiempoServicio | ingreso futuro → — | '—' | '—' | Aprobada |
| PA-026 | Nomina::calcular — asignaciones | base quincenal = mensual / 2 | 188.0 | 188.0 | Aprobada |
| PA-027 | Nomina::calcular — asignaciones | prima antigüedad tope 30% sobre el QUINCENAL (la plantilla paga 112,80) | 56.4 | 56.4 | Aprobada |
| PA-028 | Nomina::calcular — asignaciones | bono transporte = mensual 12,50 / 2, igual para todos | 6.25 | 6.25 | Aprobada |
| PA-029 | Nomina::calcular — asignaciones | asignaciones = profesionalización + antigüedad + transporte + hijos | 62.65 | 62.65 | Aprobada |
| PA-030 | Nomina::calcular — asignaciones | total sueldo normal = base + asignaciones | 250.65 | 250.65 | Aprobada |
| PA-031 | Nomina::calcular — asignaciones | bono 50% = base quincenal / 2 | 94.0 | 94.0 | Aprobada |
| PA-032 | Nomina::calcular — asignaciones | días hábiles = 75 base + 23 años de administración | 98 | 98 | Aprobada |
| PA-033 | Nomina::calcular — asignaciones | prima profesionalización TSU 20% sobre el quincenal | 37.6 | 37.6 | Aprobada |
| PA-034 | Nomina::calcular — asignaciones | prima por hijos = 3 x 6,50 | 19.5 | 19.5 | Aprobada |
| PA-035 | Nomina::calcular — asignaciones | becas = 3 x 12,50 | 37.5 | 37.5 | Aprobada |
| PA-036 | Nomina::calcular — deducciones y aportes | FAOV trabajador = 1% del total quincenal (250,65) | 2.51 | 2.51 | Aprobada |
| PA-037 | Nomina::calcular — deducciones y aportes | total deducciones = SSO + FAOV + LRPPF | Se cumple | Se cumple | Aprobada |
| PA-038 | Nomina::calcular — deducciones y aportes | neto a cobrar = total - deducciones | Se cumple | Se cumple | Aprobada |
| PA-039 | Nomina::calcular — deducciones y aportes | total aportes patronales = SSO + FAOV + RPE | Se cumple | Se cumple | Aprobada |
| PA-040 | Nomina::calcular — deducciones y aportes | SSO patronal 4% = doble del 2% del trabajador | Se cumple | Se cumple | Aprobada |
| PA-041 | Nomina::calcular — deducciones y aportes | SSO escala con las semanas (x5 / x4) | Se cumple | Se cumple | Aprobada |
| PA-042 | Nomina::calcular — deducciones y aportes | FAOV NO depende de las semanas (va sobre el total quincenal) | 2.51 | 2.51 | Aprobada |
| PA-043 | Nomina::calcular — deducciones y aportes | las semanas no alteran el sueldo normal | 250.65 | 250.65 | Aprobada |
| PA-044 | Nomina::calcular — alícuotas y divisas | sueldo normal diario = ((quincenal x 2) + cesta) / 30 | 26.71 | 26.71 | Aprobada |
| PA-045 | Nomina::calcular — alícuotas y divisas | días hábiles = 75 + 5 años | 80 | 80 | Aprobada |
| PA-046 | Nomina::calcular — alícuotas y divisas | sueldo integral diario = diario + alícuota vacacional + alícuota fin de año | Se cumple | Se cumple | Aprobada |
| PA-047 | Nomina::calcular — alícuotas y divisas | con 5 años, la alícuota de fin de año (150/360) supera la vacacional (80/360) | Se cumple | Se cumple | Aprobada |
| PA-048 | Nomina::calcular — alícuotas y divisas | bono responsabilidad = (100 divisas x 36,58) / 2 | 1829.0 | 1829.0 | Aprobada |
| PA-049 | Nomina::calcular — alícuotas y divisas | sin divisas registradas no hay bono de responsabilidad | 0.0 | 0.0 | Aprobada |
| PA-050 | Nomina::calcular — comisión de servicio | comisión paga la diferencia: 250,65 - 100 de la dependencia de origen | 150.65 | 150.65 | Aprobada |
| PA-051 | Nomina::calcular — comisión de servicio | los demás tipos no llevan diferencia de comisión | 0.0 | 0.0 | Aprobada |
| PA-052 | Nomina::calcular — comisión de servicio | si la dependencia paga más, la diferencia no se vuelve negativa | 0.0 | 0.0 | Aprobada |
| PA-053 | Nomina::codigoGrado (mapeo de nivel académico) | TSU → TSU | 'TSU' | 'TSU' | Aprobada |
| PA-054 | Nomina::codigoGrado (mapeo de nivel académico) | Ingeniero → PROF (profesional) | 'PROF' | 'PROF' | Aprobada |
| PA-055 | Nomina::codigoGrado (mapeo de nivel académico) | Licenciado → PROF | 'PROF' | 'PROF' | Aprobada |
| PA-056 | Nomina::codigoGrado (mapeo de nivel académico) | Magíster → MAEST | 'MAEST' | 'MAEST' | Aprobada |
| PA-057 | Nomina::codigoGrado (mapeo de nivel académico) | Doctorado → DR | 'DR' | 'DR' | Aprobada |
| PA-058 | Nomina::codigoGrado (mapeo de nivel académico) | Bachiller → BACH (0%) | 'BACH' | 'BACH' | Aprobada |
| PA-059 | Nomina::codigoGrado (mapeo de nivel académico) | Técnico Medio → BACH, no TSU | 'BACH' | 'BACH' | Aprobada |
| PA-060 | Nomina::codigoGrado (mapeo de nivel académico) | tolera espacios y minúsculas | 'TSU' | 'TSU' | Aprobada |
| PA-061 | Nomina::codigoGrado (mapeo de nivel académico) | valor ambiguo ("Universitario") → null para que se reporte | Se cumple | Se cumple | Aprobada |
| PA-062 | Nomina::codigoGrado (mapeo de nivel académico) | sin nivel académico → null | Se cumple | Se cumple | Aprobada |
| PA-063 | Nomina::codigoGrado (mapeo de nivel académico) | nivel académico vacío → null | Se cumple | Se cumple | Aprobada |
| PA-064 | Nomina::codigoGrado (mapeo de nivel académico) | la corrección manual de la ficha manda sobre el mapeo | 'PROF' | 'PROF' | Aprobada |
| PA-065 | Nomina::tipoPersonal (5 tipos = 5 hojas del formato) | Presidencia → Alto Nivel | 'Alto Nivel' | 'Alto Nivel' | Aprobada |
| PA-066 | Nomina::tipoPersonal (5 tipos = 5 hojas del formato) | Dirección → Alto Nivel | 'Alto Nivel' | 'Alto Nivel' | Aprobada |
| PA-067 | Nomina::tipoPersonal (5 tipos = 5 hojas del formato) | Contratado → Contratados | 'Contratados' | 'Contratados' | Aprobada |
| PA-068 | Nomina::tipoPersonal (5 tipos = 5 hojas del formato) | Obrero fijo → Obreros Fijos | 'Obreros Fijos' | 'Obreros Fijos' | Aprobada |
| PA-069 | Nomina::tipoPersonal (5 tipos = 5 hojas del formato) | fijo administrativo → Empleados Fijos | 'Empleados Fijos' | 'Empleados Fijos' | Aprobada |
| PA-070 | Nomina::tipoPersonal (5 tipos = 5 hojas del formato) | origen ≠ IMATUR → Comisión de Servicio | 'Comisión de Servicio' | 'Comisión de Servicio' | Aprobada |
| PA-071 | Nomina::tipoPersonal (5 tipos = 5 hojas del formato) | un director en comisión va a la hoja de Comisión, no a Alto Nivel | 'Comisión de Servicio' | 'Comisión de Servicio' | Aprobada |
| PA-072 | Nomina::cobraResponsabilidad (solo alto nivel, 2026-10-11) | director fijo → cobra | Se cumple | Se cumple | Aprobada |
| PA-073 | Nomina::cobraResponsabilidad (solo alto nivel, 2026-10-11) | alto nivel contratado → cobra | Se cumple | Se cumple | Aprobada |
| PA-074 | Nomina::cobraResponsabilidad (solo alto nivel, 2026-10-11) | director EN COMISIÓN → cobra (va en la hoja de Comisión, pero es alto nivel) | Se cumple | Se cumple | Aprobada |
| PA-075 | Nomina::cobraResponsabilidad (solo alto nivel, 2026-10-11) | comisión de servicio que no es alto nivel → NO cobra (antes sí) | Se cumple | Se cumple | Aprobada |
| PA-076 | Nomina::cobraResponsabilidad (solo alto nivel, 2026-10-11) | coordinador de IMATUR → no cobra | Se cumple | Se cumple | Aprobada |
| PA-077 | Nomina::cobraResponsabilidad (solo alto nivel, 2026-10-11) | acepta el alias nivel_cargo de Empleado::find() | Se cumple | Se cumple | Aprobada |
| PA-078 | BonoVacacional::condicion (N-1: los días van por fijo/contratado, mig. 085) | empleado fijo → Fijo (85) | 'Fijo' | 'Fijo' | Aprobada |
| PA-079 | BonoVacacional::condicion (N-1: los días van por fijo/contratado, mig. 085) | obrero fijo → Fijo (85) | 'Fijo' | 'Fijo' | Aprobada |
| PA-080 | BonoVacacional::condicion (N-1: los días van por fijo/contratado, mig. 085) | alto nivel fijo → Fijo (85) | 'Fijo' | 'Fijo' | Aprobada |
| PA-081 | BonoVacacional::condicion (N-1: los días van por fijo/contratado, mig. 085) | alto nivel contratado → Contratado (45) | 'Contratado' | 'Contratado' | Aprobada |
| PA-082 | BonoVacacional::condicion (N-1: los días van por fijo/contratado, mig. 085) | contratado → Contratado (45) | 'Contratado' | 'Contratado' | Aprobada |
| PA-083 | Nomina::calcular — días del bono en la alícuota (base de la condición + años) | fijo con 4 años → 85 + 4 = 89 días | 89 | 89 | Aprobada |
| PA-084 | Nomina::calcular — días del bono en la alícuota (base de la condición + años) | contratado con 2 años → 45 + 2 = 47 días | 47 | 47 | Aprobada |
| PA-085 | Nomina::aniosAdministracion | usa la fecha de administración pública, no la de IMATUR | 16 | 16 | Aprobada |
| PA-086 | Nomina::aniosAdministracion | sin fecha de administración cae a la de ingreso | 16 | 16 | Aprobada |
| PA-087 | Nomina::aniosAdministracion | ingreso futuro → 0 años | 0 | 0 | Aprobada |
| PA-088 | Feriado::pascua (algoritmo Gregoriano anónimo) | Pascua 2026 | '2026-04-05' | '2026-04-05' | Aprobada |
| PA-089 | Feriado::pascua (algoritmo Gregoriano anónimo) | Pascua 2027 | '2027-03-28' | '2027-03-28' | Aprobada |
| PA-090 | Feriado::pascua (algoritmo Gregoriano anónimo) | Pascua 2028 | '2028-04-16' | '2028-04-16' | Aprobada |
| PA-091 | Feriado::pascua (algoritmo Gregoriano anónimo) | Pascua 2029 (el primer año sin cargar) | '2029-04-01' | '2029-04-01' | Aprobada |
| PA-092 | Feriado::pascua (algoritmo Gregoriano anónimo) | Pascua más tardía posible (25 de abril) | '2038-04-25' | '2038-04-25' | Aprobada |
| PA-093 | Feriado::pascua (algoritmo Gregoriano anónimo) | Pascua más temprana posible (22 de marzo) | '2285-03-22' | '2285-03-22' | Aprobada |
| PA-094 | Feriado::pascua (algoritmo Gregoriano anónimo) | coincide con easter_date() de PHP en todo su rango (2026-2037) | Se cumple | Se cumple | Aprobada |
| PA-095 | Feriado::movibles | 4 feriados movibles por año | 4 | 4 | Aprobada |
| PA-096 | Feriado::movibles | 2026 reproduce las fechas de la mig. 071 | ["2026-02-16","2026-02-17","2026-04-02","2026-04-03"] | ["2026-02-16","2026-02-17","2026-04-02","2026-04-03"] | Aprobada |
| PA-097 | Feriado::movibles | nombra el Lunes de Carnaval | 'Lunes de Carnaval' | 'Lunes de Carnaval' | Aprobada |
| PA-098 | Feriado::movibles | nombra el Viernes Santo | 'Viernes Santo' | 'Viernes Santo' | Aprobada |
| PA-099 | Feriado::movibles | 2027 reproduce las fechas de la mig. 071 | ["2027-02-08","2027-02-09","2027-03-25","2027-03-26"] | ["2027-02-08","2027-02-09","2027-03-25","2027-03-26"] | Aprobada |
| PA-100 | Feriado::movibles | 2028 reproduce las fechas de la mig. 071 (año bisiesto) | ["2028-02-28","2028-02-29","2028-04-13","2028-04-14"] | ["2028-02-28","2028-02-29","2028-04-13","2028-04-14"] | Aprobada |
| PA-101 | Feriado::movibles — cada día cae en su día de semana | en 2026-2060 cada feriado cae en su día de semana | Se cumple | Se cumple | Aprobada |
| PA-102 | Liquidacion::calcularMes — fila 17 de INTERESES | H17 salario diario = G/30 | Se cumple | Se cumple | Aprobada |
| PA-103 | Liquidacion::calcularMes — fila 17 de INTERESES | I17 alícuota bono vacacional = H×79/360 | Se cumple | Se cumple | Aprobada |
| PA-104 | Liquidacion::calcularMes — fila 17 de INTERESES | J17 alícuota fin de año = H×120/360 | Se cumple | Se cumple | Aprobada |
| PA-105 | Liquidacion::calcularMes — fila 17 de INTERESES | K17 salario integral = H+I+J | Se cumple | Se cumple | Aprobada |
| PA-106 | Liquidacion::calcularMes — fila 17 de INTERESES | M17 depósito = K×15 días | Se cumple | Se cumple | Aprobada |
| PA-107 | Liquidacion::calcularMes — fila 17 de INTERESES | N17 = saldo anterior + M − anticipo | Se cumple | Se cumple | Aprobada |
| PA-108 | Liquidacion::calcularMes — fila 17 de INTERESES | P17 interés = N × tasa BCV mensual % | Se cumple | Se cumple | Aprobada |
| PA-109 | Liquidacion::calcularMes — fila 17 de INTERESES | Q17 saldo = N + P | Se cumple | Se cumple | Aprobada |
| PA-110 | Liquidacion::calcularMeses — encadenado filas 15-18 | Q18 sale igual que en Excel (saldo encadenado sin redondear) | Se cumple | Se cumple | Aprobada |
| PA-111 | Liquidacion::calcularMeses — encadenado filas 15-18 | total de anticipos = 91 | Se cumple | Se cumple | Aprobada |
| PA-112 | Liquidacion::calcularMeses — encadenado filas 15-18 | sin meses faltos de tasa | Se cumple | Se cumple | Aprobada |
| PA-113 | Liquidacion::calcularMeses — encadenado filas 15-18 | lo calculado reemplaza a lo leído de la BD (no quedan los 0 viejos) | Se cumple | Se cumple | Aprobada |
| PA-114 | Liquidacion::calcularMeses — encadenado filas 15-18 | la tasa del mes se toma de la tabla, no del valor viejo del renglón | Se cumple | Se cumple | Aprobada |
| PA-115 | Liquidacion::calcularMeses — encadenado filas 15-18 | conserva el id del renglón para poder guardarlo | Se cumple | Se cumple | Aprobada |
| PA-116 | Liquidacion::calcularMeses — encadenado filas 15-18 | un mes con saldo y sin tasa se reporta (no se inventa la tasa) | ["2022-04"] | ["2022-04"] | Aprobada |
| PA-117 | Liquidacion::calcularMes — cambios de días de la plantilla | K24 con 80 días de bono vacacional | Se cumple | Se cumple | Aprobada |
| PA-118 | Liquidacion::calcularMes — cambios de días de la plantilla | M24 = K × 6 días adicionales | Se cumple | Se cumple | Aprobada |
| PA-119 | Liquidacion::calcularMes — cambios de días de la plantilla | sin tasa → interés 0 (lo reporta calcularMeses) | Se cumple | Se cumple | Aprobada |
| PA-120 | Liquidacion::calcularMes — cambios de días de la plantilla | J27 con 150 días de aguinaldo | Se cumple | Se cumple | Aprobada |
| PA-121 | Liquidacion::diasDeposito (art. 142 a/b) | enero (no cierra trimestre) → 0 | 0.0 | 0.0 | Aprobada |
| PA-122 | Liquidacion::diasDeposito (art. 142 a/b) | marzo cierra trimestre → 15 | 15.0 | 15.0 | Aprobada |
| PA-123 | Liquidacion::diasDeposito (art. 142 a/b) | trimestre incompleto → 5 por mes trabajado | 10.0 | 10.0 | Aprobada |
| PA-124 | Liquidacion::diasDeposito (art. 142 a/b) | primer aniversario → sin días adicionales | 0.0 | 0.0 | Aprobada |
| PA-125 | Liquidacion::diasDeposito (art. 142 a/b) | segundo aniversario → 2 días adicionales | 2.0 | 2.0 | Aprobada |
| PA-126 | Liquidacion::diasDeposito (art. 142 a/b) | tercer aniversario → 4 | 4.0 | 4.0 | Aprobada |
| PA-127 | Liquidacion::diasDeposito (art. 142 a/b) | año 20 → tope de 30 | 30.0 | 30.0 | Aprobada |
| PA-128 | Liquidacion::diasDeposito (art. 142 a/b) | mes del egreso → lo que falta del trimestre | 10.0 | 10.0 | Aprobada |
| PA-129 | Liquidacion::diasDeposito (art. 142 a/b) | después del egreso → 0 | 0.0 | 0.0 | Aprobada |
| PA-130 | Liquidacion::diasDeposito (art. 142 a/b) | modo «ingreso»: el 3.er mes desde el ingreso → 15 | 15.0 | 15.0 | Aprobada |
| PA-131 | Liquidacion::diasDeposito (art. 142 a/b) | configurable: 3 días adicionales por año si cambia la regla | 3.0 | 3.0 | Aprobada |
| PA-132 | Liquidacion::diasDeposito (art. 142 a/b) | configurable: 30 días por trimestre si cambia la regla | 30.0 | 30.0 | Aprobada |
| PA-133 | Liquidacion::diasRetroactivo (art. 142 c) | 3 años y 6 meses justos → 90 (la fracción no supera 6 meses) | 90.0 | 90.0 | Aprobada |
| PA-134 | Liquidacion::diasRetroactivo (art. 142 c) | 3 años, 6 meses y 1 día → 120 | 120.0 | 120.0 | Aprobada |
| PA-135 | Liquidacion::diasRetroactivo (art. 142 c) | 3 años y 7 meses → 120 | 120.0 | 120.0 | Aprobada |
| PA-136 | Liquidacion::diasRetroactivo (art. 142 c) | configurable: umbral de la fracción | 120.0 | 120.0 | Aprobada |
| PA-137 | Liquidacion::calcularResumen (hoja FORMATO, art. 142 d) | H11 salario normal diario = mensual / 30 | 10.0 | 10.0 | Aprobada |
| PA-138 | Liquidacion::calcularResumen (hoja FORMATO, art. 142 d) | H14 = TRUNC(10 + 2,3611 + 4,1666; 2) = 16,52 | 16.52 | 16.52 | Aprobada |
| PA-139 | Liquidacion::calcularResumen (hoja FORMATO, art. 142 d) | 3 años y 7 meses → 120 días de retroactivo | 120.0 | 120.0 | Aprobada |
| PA-140 | Liquidacion::calcularResumen (hoja FORMATO, art. 142 d) | retroactivo = 120 × 16,52 | 1982.4 | 1982.4 | Aprobada |
| PA-141 | Liquidacion::calcularResumen (hoja FORMATO, art. 142 d) | la garantía (2.000) supera al retroactivo → se paga la garantía | 'garantia' | 'garantia' | Aprobada |
| PA-142 | Liquidacion::calcularResumen (hoja FORMATO, art. 142 d) | antigüedad = la mayor de las dos | 2000.0 | 2000.0 | Aprobada |
| PA-143 | Liquidacion::calcularResumen (hoja FORMATO, art. 142 d) | subtotal = antigüedad + fracciones + intereses − anticipos | 2850.0 | 2850.0 | Aprobada |
| PA-144 | Liquidacion::calcularResumen (hoja FORMATO, art. 142 d) | si el retroactivo es mayor, se paga el retroactivo | 'retroactivo' | 'retroactivo' | Aprobada |
| PA-145 | Liquidacion::calcularMora (hoja INTERES DE MORA) | agosto 4,86 % (truncado) + septiembre 5,00 % sobre 1.000 | 98.6 | 98.6 | Aprobada |
| PA-146 | Liquidacion::calcularMora (hoja INTERES DE MORA) | cuenta desde el mes siguiente al egreso hasta el del pago | 2 | 2 | Aprobada |
| PA-147 | Liquidacion::calcularMora (hoja INTERES DE MORA) | sin fecha de pago no hay mora | 0.0 | 0.0 | Aprobada |
| PA-148 | Liquidacion::calcularMora (hoja INTERES DE MORA) | mes sin tasa → se reporta | ["2026-08"] | ["2026-08"] | Aprobada |
| PA-149 | Liquidacion::mesesCompletos / tiempoServicio | enero a fin de junio = 6 meses completos | 6 | 6 | Aprobada |
| PA-150 | Liquidacion::mesesCompletos / tiempoServicio | un día antes de cerrar junio = 5 | 5 | 5 | Aprobada |
| PA-151 | Liquidacion::mesesCompletos / tiempoServicio | tiempo laboral: años, meses y días | {"anios":3,"meses":7,"dias":15} | {"anios":3,"meses":7,"dias":15} | Aprobada |
| PA-152 | CodificacionBienes::calcularSiguiente | sin bienes: el punto de partida + 1 | '172' | '172' | Aprobada |
| PA-153 | CodificacionBienes::calcularSiguiente | el mayor registrado manda si supera al punto de partida | '172' | '172' | Aprobada |
| PA-154 | CodificacionBienes::calcularSiguiente | el punto de partida manda si supera a lo registrado | '172' | '172' | Aprobada |
| PA-155 | CodificacionBienes::calcularSiguiente | compara como entero, no por el orden de la lista (B-72) | '142' | '142' | Aprobada |
| PA-156 | CodificacionBienes::calcularSiguiente | rellena con ceros a 3 dígitos | '008' | '008' | Aprobada |
| PA-157 | CodificacionBienes::calcularSiguiente | ignora lo no numérico («S/C») y los espacios | '091' | '091' | Aprobada |
| PA-158 | CodificacionBienes::calcularSiguiente | al pasar de 999 escribe el número completo | '1000' | '1000' | Aprobada |
| PA-159 | CodificacionBienes::calcularSiguiente | con 4 dígitos configurados | '1000' | '1000' | Aprobada |
| PA-160 | CodificacionBienes::calcularSiguiente | los dígitos son configurables (B-74) | '0006' | '0006' | Aprobada |
| PA-161 | CodificacionBienes::calcularSiguiente | formatear 84 → 084 | '084' | '084' | Aprobada |
| PA-162 | Util::numeroALetras / montoALetras / fechaEnLetras | 0 → cero | 'cero' | 'cero' | Aprobada |
| PA-163 | Util::numeroALetras / montoALetras / fechaEnLetras | 16 → dieciséis (con tilde) | 'dieciséis' | 'dieciséis' | Aprobada |
| PA-164 | Util::numeroALetras / montoALetras / fechaEnLetras | 100 → cien (no «ciento») | 'cien' | 'cien' | Aprobada |
| PA-165 | Util::numeroALetras / montoALetras / fechaEnLetras | 101 → ciento uno | 'ciento uno' | 'ciento uno' | Aprobada |
| PA-166 | Util::numeroALetras / montoALetras / fechaEnLetras | 1000 → mil (no «un mil») | 'mil' | 'mil' | Aprobada |
| PA-167 | Util::numeroALetras / montoALetras / fechaEnLetras | 21000 → veintiún mil (con tilde; antes «veintiun») | 'veintiún mil' | 'veintiún mil' | Aprobada |
| PA-168 | Util::numeroALetras / montoALetras / fechaEnLetras | 31000 → treinta y un mil | 'treinta y un mil' | 'treinta y un mil' | Aprobada |
| PA-169 | Util::numeroALetras / montoALetras / fechaEnLetras | 1.000.000 → un millón | 'un millón' | 'un millón' | Aprobada |
| PA-170 | Util::numeroALetras / montoALetras / fechaEnLetras | 21.000.000 → veintiún millones | 'veintiún millones' | 'veintiún millones' | Aprobada |
| PA-171 | Util::numeroALetras / montoALetras / fechaEnLetras | monto del documento de donación, igual al papel | 'DIECINUEVE MIL VEINTICINCO BOLÍVARES CON VEINTIOCHO CÉNTIMOS' | 'DIECINUEVE MIL VEINTICINCO BOLÍVARES CON VEINTIOCHO CÉNTIMOS' | Aprobada |
| PA-172 | Util::numeroALetras / montoALetras / fechaEnLetras | sin céntimos, los omite | 'MIL BOLÍVARES' | 'MIL BOLÍVARES' | Aprobada |
| PA-173 | Util::numeroALetras / montoALetras / fechaEnLetras | fecha del documento de donación | 'a los Dieciocho (18) días del mes de Febrero de Dos Mil Veintiséis (2026)' | 'a los Dieciocho (18) días del mes de Febrero de Dos Mil Veintiséis (2026)' | Aprobada |
| PA-174 | Util::dispositivo (bitácora de accesos, mig. 089) | teléfono Android con Chrome | 'Teléfono · Android · Chrome' | 'Teléfono · Android · Chrome' | Aprobada |
| PA-175 | Util::dispositivo (bitácora de accesos, mig. 089) | Edge dice también «Chrome»: debe ganar Edge | 'Computadora · Windows · Edge' | 'Computadora · Windows · Edge' | Aprobada |
| PA-176 | Util::dispositivo (bitácora de accesos, mig. 089) | iPhone no se confunde con macOS | 'Teléfono · iPhone · Safari' | 'Teléfono · iPhone · Safari' | Aprobada |
| PA-177 | Util::dispositivo (bitácora de accesos, mig. 089) | Android sin «Mobile» = tableta | 'Tableta · Android · Samsung Internet' | 'Tableta · Android · Samsung Internet' | Aprobada |
| PA-178 | Util::dispositivo (bitácora de accesos, mig. 089) | Firefox en Windows | 'Computadora · Windows · Firefox' | 'Computadora · Windows · Firefox' | Aprobada |
| PA-179 | Util::dispositivo (bitácora de accesos, mig. 089) | sin User-Agent (registros anteriores a la mig. 089) | '—' | '—' | Aprobada |
| PA-180 | Util::dispositivo (bitácora de accesos, mig. 089) | vacío con marcador propio (export) | '' | '' | Aprobada |
| PA-181 | Controller::emailValido / telefonoValido / rifValido / normalizarRif | correo válido | Se cumple | Se cumple | Aprobada |
| PA-182 | Controller::emailValido / telefonoValido / rifValido / normalizarRif | correo con espacio → inválido | Se cumple | Se cumple | Aprobada |
| PA-183 | Controller::emailValido / telefonoValido / rifValido / normalizarRif | correo con símbolos especiales → inválido | Se cumple | Se cumple | Aprobada |
| PA-184 | Controller::emailValido / telefonoValido / rifValido / normalizarRif | correo vacío → inválido | Se cumple | Se cumple | Aprobada |
| PA-185 | Controller::emailValido / telefonoValido / rifValido / normalizarRif | teléfono VE con guion → válido | Se cumple | Se cumple | Aprobada |
| PA-186 | Controller::emailValido / telefonoValido / rifValido / normalizarRif | teléfono corto → inválido | Se cumple | Se cumple | Aprobada |
| PA-187 | Controller::emailValido / telefonoValido / rifValido / normalizarRif | relleno de datos de arranque (todo ceros) → inválido | Se cumple | Se cumple | Aprobada |
| PA-188 | Controller::emailValido / telefonoValido / rifValido / normalizarRif | teléfono fijo (02xx) → válido | Se cumple | Se cumple | Aprobada |
| PA-189 | Controller::emailValido / telefonoValido / rifValido / normalizarRif | código de área inexistente (01xx) → inválido | Se cumple | Se cumple | Aprobada |
| PA-190 | Controller::emailValido / telefonoValido / rifValido / normalizarRif | RIF institucional → válido | Se cumple | Se cumple | Aprobada |
| PA-191 | Controller::emailValido / telefonoValido / rifValido / normalizarRif | RIF con letra no venezolana → inválido | Se cumple | Se cumple | Aprobada |
| PA-192 | Controller::emailValido / telefonoValido / rifValido / normalizarRif | normaliza el RIF a L-NNNNNNNN-N | 'G-20008498-7' | 'G-20008498-7' | Aprobada |
| PA-193 | Inventario::componerCodigo / descripcionOficial | compone el código como el BM-1 | '2-01-108-084' | '2-01-108-084' | Aprobada |
| PA-194 | Inventario::componerCodigo / descripcionOficial | si falta una parte, no hay código | Se cumple | Se cumple | Aprobada |
| PA-195 | Inventario::componerCodigo / descripcionOficial | marca, modelo y serial van dentro de la descripción, en mayúsculas | 'AIRE ACONDICIONADO, COLOR BEIGE, MARCA HYUNDAI, MODELO PISO TECHO, SERIAL SN1' | 'AIRE ACONDICIONADO, COLOR BEIGE, MARCA HYUNDAI, MODELO PISO TECHO, SERIAL SN1' | Aprobada |
| PA-196 | Empleado::elegibleParaFijo | contratado de IMATUR con 6 años → elegible (umbral 5) | Se cumple | Se cumple | Aprobada |
| PA-197 | Empleado::elegibleParaFijo | IMATUR con 4 años → no | Se cumple | Se cumple | Aprobada |
| PA-198 | Empleado::elegibleParaFijo | Gobernación con 3 años → elegible (umbral 3) | Se cumple | Se cumple | Aprobada |
| PA-199 | Empleado::elegibleParaFijo | un fijo no es «elegible a fijo» | Se cumple | Se cumple | Aprobada |
| PA-200 | Empleado::elegibleParaFijo | un egresado no | Se cumple | Se cumple | Aprobada |
| PA-201 | Taller::actualizarPersona — lista blanca de columnas | rechaza «cedula» (la identidad no se cambia por esta vía) | Se cumple | Se cumple | Aprobada |
| PA-202 | Taller::actualizarPersona — lista blanca de columnas | rechaza una clave que intenta inyectar SQL | Se cumple | Se cumple | Aprobada |
| PA-203 | Taller::actualizarPersona — lista blanca de columnas | las columnas permitidas son exactamente las que usan talleres y rutas | Se cumple | Se cumple | Aprobada |
| PA-204 | Taller::cuerpoOficioPropuesto (oficio de formación, D-NEW01) | usa tipo, nombre, fecha en letras y hora | Se cumple | Se cumple | Aprobada |
| PA-205 | Taller::cuerpoOficioPropuesto (oficio de formación, D-NEW01) | lugar y público de una actividad externa | Se cumple | Se cumple | Aprobada |
| PA-206 | Taller::cuerpoOficioPropuesto (oficio de formación, D-NEW01) | tres párrafos separados por línea en blanco | Se cumple | Se cumple | Aprobada |
| PA-207 | Taller::cuerpoOficioPropuesto (oficio de formación, D-NEW01) | artículo masculino para «taller» | Se cumple | Se cumple | Aprobada |
| PA-208 | Taller::cuerpoOficioPropuesto (oficio de formación, D-NEW01) | una actividad interna no menciona público externo | Se cumple | Se cumple | Aprobada |
| PA-209 | Nomina::diasAguinaldoEn (días del aguinaldo por año, mig. 092) | 2015 → 120 (hasta 2022) | 120.0 | 120.0 | Aprobada |
| PA-210 | Nomina::diasAguinaldoEn (días del aguinaldo por año, mig. 092) | 2022 → 120 (último año del tramo) | 120.0 | 120.0 | Aprobada |
| PA-211 | Nomina::diasAguinaldoEn (días del aguinaldo por año, mig. 092) | 2023 → 150 (primer año del tramo nuevo) | 150.0 | 150.0 | Aprobada |
| PA-212 | Nomina::diasAguinaldoEn (días del aguinaldo por año, mig. 092) | el último tramo rige en adelante | 150.0 | 150.0 | Aprobada |
| PA-213 | Nomina::diasAguinaldoEn (días del aguinaldo por año, mig. 092) | no depende del orden de la escala | 120.0 | 120.0 | Aprobada |
| PA-214 | Nomina::diasAguinaldoEn (días del aguinaldo por año, mig. 092) | un año anterior a la primera fila toma la primera | 150.0 | 150.0 | Aprobada |
| PA-215 | Nomina::diasAguinaldoEn (días del aguinaldo por año, mig. 092) | la alícuota de fin de año usa los días del año que recibe | Se cumple | Se cumple | Aprobada |
| PA-216 | Indicador::estado (semáforo de los indicadores, pre-defensa 2026-12-09) | más es mejor: 95 con deseable 90 → deseable | 'deseable' | 'deseable' | Aprobada |
| PA-217 | Indicador::estado (semáforo de los indicadores, pre-defensa 2026-12-09) | más es mejor: el límite deseable cuenta como deseable | 'deseable' | 'deseable' | Aprobada |
| PA-218 | Indicador::estado (semáforo de los indicadores, pre-defensa 2026-12-09) | más es mejor: entre 70 y 90 → precaución | 'precaucion' | 'precaucion' | Aprobada |
| PA-219 | Indicador::estado (semáforo de los indicadores, pre-defensa 2026-12-09) | más es mejor: el límite de peligro aún es precaución | 'precaucion' | 'precaucion' | Aprobada |
| PA-220 | Indicador::estado (semáforo de los indicadores, pre-defensa 2026-12-09) | más es mejor: bajo 70 → peligro | 'peligro' | 'peligro' | Aprobada |
| PA-221 | Indicador::estado (semáforo de los indicadores, pre-defensa 2026-12-09) | menos es mejor: 5 con deseable < 10 → deseable | 'deseable' | 'deseable' | Aprobada |
| PA-222 | Indicador::estado (semáforo de los indicadores, pre-defensa 2026-12-09) | menos es mejor: 10 ya no es < 10 → precaución | 'precaucion' | 'precaucion' | Aprobada |
| PA-223 | Indicador::estado (semáforo de los indicadores, pre-defensa 2026-12-09) | menos es mejor: 25 es el tope de precaución | 'precaucion' | 'precaucion' | Aprobada |
| PA-224 | Indicador::estado (semáforo de los indicadores, pre-defensa 2026-12-09) | menos es mejor: sobre 25 → peligro | 'peligro' | 'peligro' | Aprobada |
| PA-225 | Indicador::estado (semáforo de los indicadores, pre-defensa 2026-12-09) | sin valor → sin datos | 'sin_datos' | 'sin_datos' | Aprobada |
| PA-226 | Indicador::pct / num / franjas | 1 de 3 → 33,3 % | 33.3 | 33.3 | Aprobada |
| PA-227 | Indicador::pct / num / franjas | denominador cero → sin porcentaje (no divide entre cero) | NULL | NULL | Aprobada |
| PA-228 | Indicador::pct / num / franjas | entero sin decimales | '12' | '12' | Aprobada |
| PA-229 | Indicador::pct / num / franjas | decimal con coma | '12,5' | '12,5' | Aprobada |
| PA-230 | Indicador::pct / num / franjas | franjas de un indicador «más es mejor» | {"peligro":"< 70%","precaucion":"70–89,9%","deseable":"≥ 90%"} | {"peligro":"< 70%","precaucion":"70–89,9%","deseable":"≥ 90%"} | Aprobada |
| PA-231 | Indicador::pct / num / franjas | franjas de un indicador «menos es mejor» | {"peligro":"> 25%","precaucion":"10–25%","deseable":"< 10%"} | {"peligro":"> 25%","precaucion":"10–25%","deseable":"< 10%"} | Aprobada |
| PA-232 | Indicador::pct / num / franjas | rojo del semáforo → peligro | 'peligro' | 'peligro' | Aprobada |
| PA-233 | Indicador::pct / num / franjas | un indicador en alerta trae al menos dos recomendaciones | Se cumple | Se cumple | Aprobada |
| PA-234 | Indicador::pct / num / franjas | una clave desconocida no trae recomendaciones | Se cumple | Se cumple | Aprobada |
| PA-235 | Cmi (Cuadro de Mando Integral, mig. 099) | el CMI tiene los 8 indicadores del Mapa Estratégico | Se cumple | Se cumple | Aprobada |
| PA-236 | Cmi (Cuadro de Mando Integral, mig. 099) | dos indicadores por cada una de las 4 perspectivas | Se cumple | Se cumple | Aprobada |
| PA-237 | Cmi (Cuadro de Mando Integral, mig. 099) | lee los límites editados en Configuración | ["bajo",8,20] | ["bajo",8,20] | Aprobada |
| PA-238 | Cmi (Cuadro de Mando Integral, mig. 099) | límites cruzados → vuelve a los del tomo (10 / 25) | ["bajo",10,25] | ["bajo",10,25] | Aprobada |
| PA-239 | Cmi (Cuadro de Mando Integral, mig. 099) | valores no válidos → los del tomo (80 / 65) | ["alto",80,65] | ["alto",80,65] | Aprobada |
| PA-240 | Cmi (Cuadro de Mando Integral, mig. 099) | ocupación 78,7 % → precaución | 'precaucion' | 'precaucion' | Aprobada |
| PA-241 | Cmi (Cuadro de Mando Integral, mig. 099) | visitas atendidas es informativo (sin rangos en el tomo) | 'informativo' | 'informativo' | Aprobada |
| PA-242 | Cmi (Cuadro de Mando Integral, mig. 099) | la misma institución escrita distinto cuenta una vez | 'ueantoniojosedesucre' | 'ueantoniojosedesucre' | Aprobada |
| PA-243 | Amonestacion: fundamento legal (art. 79 LOTTT, mig. 099) | el catálogo trae los 11 literales (a–k) del art. 79 | Se cumple | Se cumple | Aprobada |
| PA-244 | Amonestacion: fundamento legal (art. 79 LOTTT, mig. 099) | etiqueta del literal f | 'Artículo 79, literal f' | 'Artículo 79, literal f' | Aprobada |
| PA-245 | Amonestacion: fundamento legal (art. 79 LOTTT, mig. 099) | un literal que no existe no se cita | '' | '' | Aprobada |
| PA-246 | Amonestacion: fundamento legal (art. 79 LOTTT, mig. 099) | el texto del literal f es el de la ley | Se cumple | Se cumple | Aprobada |
| PA-247 | Amonestacion: fundamento legal (art. 79 LOTTT, mig. 099) | inasistencia injustificada → literal f | '79-f' | '79-f' | Aprobada |
| PA-248 | Amonestacion: fundamento legal (art. 79 LOTTT, mig. 099) | incumplimiento de reglas → literal i | '79-i' | '79-i' | Aprobada |
| PA-249 | Documento: piezas comunes de los documentos imprimibles (2026-12-11) | cédula con letra y puntos | 'V-7.193.356' | 'V-7.193.356' | Aprobada |
| PA-250 | Documento: piezas comunes de los documentos imprimibles (2026-12-11) | respeta la letra E de extranjero | 'E-81.234.567' | 'E-81.234.567' | Aprobada |
| PA-251 | Documento: piezas comunes de los documentos imprimibles (2026-12-11) | normaliza una cédula ya formateada a mano | 'V-12.345.678' | 'V-12.345.678' | Aprobada |
| PA-252 | Documento: piezas comunes de los documentos imprimibles (2026-12-11) | vacía sigue vacía | '' | '' | Aprobada |
| PA-253 | Documento: piezas comunes de los documentos imprimibles (2026-12-11) | trato femenino | 'la ciudadana' | 'la ciudadana' | Aprobada |
| PA-254 | Documento: piezas comunes de los documentos imprimibles (2026-12-11) | trato masculino | 'el ciudadano' | 'el ciudadano' | Aprobada |
| PA-255 | Documento: piezas comunes de los documentos imprimibles (2026-12-11) | sin género registrado: forma neutra | 'el(la) ciudadano(a)' | 'el(la) ciudadano(a)' | Aprobada |
| PA-256 | Documento: piezas comunes de los documentos imprimibles (2026-12-11) | fecha larga sin cero inicial | '3 de diciembre de 2026' | '3 de diciembre de 2026' | Aprobada |
| PA-257 | Documento: piezas comunes de los documentos imprimibles (2026-12-11) | fecha de expedición en letras | 'a los once (11) días del mes de diciembre de dos mil veintiséis (2026)' | 'a los once (11) días del mes de diciembre de dos mil veintiséis (2026)' | Aprobada |
| PA-258 | Documento: piezas comunes de los documentos imprimibles (2026-12-11) | «veintiún días», con apócope | 'a los veintiún (21) días del mes de diciembre de dos mil veintiséis (2026)' | 'a los veintiún (21) días del mes de diciembre de dos mil veintiséis (2026)' | Aprobada |
| PA-259 | Documento: piezas comunes de los documentos imprimibles (2026-12-11) | el día 1 se redacta «al primer día» | 'al primer (1er) día del mes de marzo de dos mil veintiséis (2026)' | 'al primer (1er) día del mes de marzo de dos mil veintiséis (2026)' | Aprobada |
| PA-260 | sigtur_uid (ids únicos para label[for] en bucles) | dos llamadas dan ids distintos | Se cumple | Se cumple | Aprobada |
| PA-261 | sigtur_uid (ids únicos para label[for] en bucles) | el id solo lleva caracteres válidos (quita espacios) | Se cumple | Se cumple | Aprobada |
