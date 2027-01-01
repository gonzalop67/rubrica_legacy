<?php
session_start();
header('Content-Type: text/html; charset=utf-8'); // Devolvemos HTML puro para el div responsive
require_once __DIR__ . '/../scripts/clases/class.mysql.php';
$db = new MySQL();

// 1. Capturar variables del POST
$id_paralelo        = isset($_POST['id_paralelo']) ? $db->filtrar($_POST['id_paralelo']) : 0;
$id_asignatura      = isset($_POST['id_asignatura']) ? $db->filtrar($_POST['id_asignatura']) : 0;
$id_tipo_asignatura = isset($_POST['id_tipo_asignatura']) ? (int)$_POST['id_tipo_asignatura'] : 1;
$id_periodo_lectivo = isset($_SESSION['id_periodo_lectivo']) ? (int)$_SESSION['id_periodo_lectivo'] : 0;

if ($id_periodo_lectivo === 0) {
    echo "<div class='alert alert-warning'><i class='icon fa fa-warning'></i> No se detectó un período lectivo activo.</div>";
    exit;
}

// Consultar la modalidad de insumos del período lectivo activo (0 = Global / 1 = Por asignatura)
$sql_periodo_cfg = "SELECT pe_insumos_por_asignatura 
                      FROM sw_periodo_lectivo 
                     WHERE id_periodo_lectivo = $id_periodo_lectivo 
                     LIMIT 1";
$res_periodo_cfg = $db->consulta($sql_periodo_cfg);
$dat_periodo_cfg = $db->fetch_object($res_periodo_cfg);
$insumos_por_asignatura = (isset($dat_periodo_cfg->pe_insumos_por_asignatura) && (int)$dat_periodo_cfg->pe_insumos_por_asignatura === 1);

// =========================================================================
// 2. Cargar nómina de estudiantes y notas a la caché
// =========================================================================
$sql_estudiantes = "SELECT e.id_estudiante, CONCAT(e.es_apellidos, ' ', e.es_nombres) AS nombre_completo
                      FROM sw_estudiante e
                      INNER JOIN sw_estudiante_periodo_lectivo ep ON ep.id_estudiante = e.id_estudiante 
                      WHERE ep.activo = 1
                        AND ep.id_paralelo = $id_paralelo 
                     ORDER BY e.es_apellidos ASC, e.es_nombres ASC";
$res_estudiantes = $db->consulta($sql_estudiantes);

if ($db->num_rows($res_estudiantes) == 0) {
    echo "false";
    exit;
}

// Inicializar la caché de notas en memoria
$cache_notas = [];

if ($id_tipo_asignatura === 1) {
    // 🔢 Cargar desde la tabla cuantitativa tradicional
    $sql_cache = "SELECT id_estudiante, id_rubrica_personalizada, re_calificacion AS nota 
                  FROM sw_rubrica_estudiante 
                  WHERE id_paralelo = $id_paralelo 
                  AND id_asignatura = $id_asignatura";
} else {
    // 🔤 Cargar desde tu OTRA tabla cualitativa oficial
    $sql_cache = "SELECT id_estudiante, id_rubrica_personalizada, rc_calificacion AS nota 
                  FROM sw_rubrica_cualitativa 
                  WHERE id_paralelo = $id_paralelo 
                  AND id_asignatura = $id_asignatura";
}

$res_cache = $db->consulta($sql_cache);
while ($r = $db->fetch_object($res_cache)) {
    // Guardamos la nota tradicional de la rúbrica
    $cache_notas[$r->id_estudiante][$r->id_rubrica_personalizada] = $r->nota;
}

// 🎯 NUEVO: SI ES ASIGNATURA CUANTITATIVA, EXTRAEMOS TAMBIÉN EL COMPORTAMIENTO
if ($id_tipo_asignatura === 1) {
    $sql_comportamiento = "SELECT id_estudiante, id_aporte_evaluacion, co_cualitativa 
                           FROM sw_calificacion_comportamiento 
                           WHERE id_paralelo = $id_paralelo 
                             AND id_asignatura = $id_asignatura";

    $res_comp = $db->consulta($sql_comportamiento);
    if ($res_comp) {
        while ($c = $db->fetch_object($res_comp)) {
            $cache_notas[$c->id_estudiante]['comportamiento'][$c->id_aporte_evaluacion] = $c->co_cualitativa;
        }
    }
}

// 3. Enrutador Maestro: Decidir qué motor de funciones ejecutar
if ($id_tipo_asignatura === 1) {
    // 🔢 MOTOR CUANTITATIVO NUMÉRICO
    $resultado_estructura = armarEstructuraCuantitativa($db, $id_periodo_lectivo, $id_paralelo, $id_asignatura, $insumos_por_asignatura);

    $estructura = $resultado_estructura['periodos'];

    generarTablaCuantitativa($db, $estructura, $res_estudiantes, $cache_notas, $id_periodo_lectivo, $id_paralelo, $id_asignatura, $insumos_por_asignatura);
} else {
    // 🔤 MOTOR CUALITATIVO DE LETRAS (Cívica, Comportamiento, etc.)
    $estructura = armarEstructuraCualitativa($db, $id_periodo_lectivo, $id_paralelo, $id_asignatura);
    generarTablaCualitativa($db, $estructura, $res_estudiantes, $cache_notas, $id_periodo_lectivo, $id_paralelo, $id_asignatura);
}

function armarEstructuraCualitativa($db, $id_periodo_lectivo, $id_paralelo, $id_asignatura)
{
    $estructura = [];
    $sql_periodo = "SELECT id_periodo_evaluacion, pe_nombre FROM sw_periodo_evaluacion WHERE id_periodo_lectivo = {$id_periodo_lectivo} AND id_tipo_periodo = 1";
    $res_periodo = $db->consulta($sql_periodo);

    while ($p = $db->fetch_object($res_periodo)) {
        $periodo_item = ['id' => $p->id_periodo_evaluacion, 'nombre' => $p->pe_nombre, 'aportes' => [], 'total_columnas' => 0];

        // Solo trae aportes cualitativos que tengan al menos un insumo
        $sql_aporte = "SELECT a.id_aporte_evaluacion, a.ap_nombre, a.id_tipo_aporte, a.ap_ponderacion 
                       FROM sw_aporte_evaluacion a
                       WHERE a.id_periodo_evaluacion = {$p->id_periodo_evaluacion}
                       AND EXISTS (SELECT 1 FROM sw_rubrica_evaluacion r WHERE r.id_aporte_evaluacion = a.id_aporte_evaluacion AND r.id_tipo_asignatura != 1)";
        $res_aporte = $db->consulta($sql_aporte);

        while ($a = $db->fetch_object($res_aporte)) {

            // 🚀 OPTIMIZACIÓN: Traemos la fecha de cierre y el estado en una sola consulta
            $sql_cierre = "SELECT ap_fecha_cierre, ap_estado FROM sw_aporte_paralelo_cierre WHERE id_aporte_evaluacion = {$a->id_aporte_evaluacion} AND id_paralelo = {$id_paralelo}";
            $res_cierre = $db->consulta($sql_cierre);
            $dat_cierre = $db->fetch_object($res_cierre);

            // Valores por defecto si no existe el registro en la tabla pivot
            $fecha_cierre_str = isset($dat_cierre) ? $dat_cierre->ap_fecha_cierre : null;
            $estado_final = isset($dat_cierre->ap_estado) ? $dat_cierre->ap_estado : 'A';

            // 🕒 LÓGICA DE COMPARACIÓN DE FECHA
            if ($fecha_cierre_str) {
                $fecha_cierre = new DateTime($fecha_cierre_str);
                $hoy = new DateTime(); // Fecha y hora actuales del servidor

                if ($hoy > $fecha_cierre && $estado_final === 'A') {
                    $estado_final = 'C';

                    $sql_update_cierre = "UPDATE sw_aporte_paralelo_cierre 
                                             SET ap_estado = 'C' 
                                           WHERE id_aporte_evaluacion = {$a->id_aporte_evaluacion} 
                                             AND id_paralelo = {$id_paralelo}";
                    $db->consulta($sql_update_cierre);
                }
            }

            $aporte_item = ['id' => $a->id_aporte_evaluacion, 'nombre' => $a->ap_nombre, 'tipo' => $a->id_tipo_aporte, 'ponderacion' => (float)$a->ap_ponderacion, 'estado' => $estado_final, 'insumos' => []];

            $sql_rubrica = "SELECT id_rubrica_evaluacion, ru_nombre FROM sw_rubrica_evaluacion WHERE id_aporte_evaluacion = {$a->id_aporte_evaluacion} AND id_tipo_asignatura != 1";
            $res_rubrica = $db->consulta($sql_rubrica);

            while ($r = $db->fetch_object($res_rubrica)) {
                $aporte_item['insumos'][] = ['id' => $r->id_rubrica_evaluacion, 'nombre' => $r->ru_nombre];
                $periodo_item['total_columnas']++;
            }

            if ($a->id_tipo_aporte == 1 && count($aporte_item['insumos']) > 1) {
                $periodo_item['total_columnas']++;
                $periodo_item['total_columnas']++;
            }
            $periodo_item['aportes'][] = $aporte_item;
        }

        if ($periodo_item['total_columnas'] == 0) {
            $periodo_item['total_columnas'] = 2;
        } else {
            $periodo_item['total_columnas']++;
        }
        $estructura[] = $periodo_item;
    }
    return $estructura;
}

function generarTablaCualitativa($db, $estructura, $res_estudiantes, $cache_notas, $id_periodo_lectivo, $id_paralelo, $id_asignatura)
{
?>
    <table class="table table-bordered table-striped table-hover text-center align-middle" style="margin-bottom: 0; font-size: 12px;">
        <thead>
            <!-- Fila Cabecera 1: Períodos (Trimestres Cualitativos) -->
            <tr style="background-color: #605ca8; color: #fff;">
                <th scope="col" rowspan="3" style="vertical-align: middle; width: 5%;">Nro.</th>
                <th scope="col" rowspan="3" style="vertical-align: middle; width: 25%; text-align: left;">Nómina de Estudiantes</th>
                <?php foreach ($estructura as $p): ?>
                    <th scope="col" colspan="<?php echo $p['total_columnas']; ?>" style="vertical-align: middle; letter-spacing: 0.5px;">
                        <b><?php echo strtoupper($p['nombre']); ?></b>
                    </th>
                <?php endforeach; ?>
                <th scope="col" rowspan="3" style="vertical-align: middle; background-color: #555299; width: 10%;">PROMEDIO FINAL</th>
            </tr>

            <!-- Fila Cabecera 2: Aportes (Parciales Cualitativos) -->
            <tr style="background-color: #f4f4f4; color: #333;">
                <?php foreach ($estructura as $p): ?>
                    <?php if (!empty($p['aportes'])):
                        foreach ($p['aportes'] as $a):
                            $total_insumos_aporte = isset($a['insumos']) ? count($a['insumos']) : 0;
                            $colspan_aporte = $total_insumos_aporte;

                            if ($a['tipo'] == 1 && $total_insumos_aporte > 1) {
                                $colspan_aporte++;
                            }
                    ?>
                            <th colspan="<?php echo $colspan_aporte; ?>" style="font-size: 11px; vertical-align: middle;">
                                <?php echo strtoupper($a['nombre']); ?>
                            </th>
                        <?php endforeach;
                    else: ?>
                        <th style="font-size: 11px; vertical-align: middle; color:#999; font-style: italic;">Sin configurar</th>
                    <?php endif; ?>
                    <th rowspan="2" style="background-color: #e7e7e7; vertical-align: middle; width: 6%;"><b>PROM.</b></th>
                <?php endforeach; ?>
            </tr>

            <!-- Fila Cabecera 3: Insumos o Destrezas Individuales -->
            <tr style="background-color: #fafafa; color: #666; font-size: 10px;">
                <?php foreach ($estructura as $p): ?>
                    <?php if (!empty($p['aportes'])):
                        foreach ($p['aportes'] as $a):
                            foreach ($a['insumos'] as $insumo): ?>
                                <th title="<?php echo $insumo['nombre']; ?>" style="vertical-align: middle;">
                                    <?php echo strtoupper(mb_substr($insumo['nombre'], 0, 5, 'UTF-8')); ?>.
                                </th>
                            <?php endforeach;

                            if ($a['tipo'] == 1 && count($a['insumos']) > 1): ?>
                                <th style="background-color: #eaeaea; color: #333; vertical-align: middle;">P. PARCIAL</th>
                        <?php endif;
                        endforeach;
                    else: ?>
                        <th style="vertical-align: middle; color:#999;">-</th>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php
            $escala_ecuador = [
                'A+' => ['color' => '#2b542c'],
                'A-' => ['color' => '#3c763d'],
                'B+' => ['color' => '#245269'],
                'B-' => ['color' => '#31708f'],
                'C+' => ['color' => '#66512c'],
                'C-' => ['color' => '#8a6d3b'],
                'D+' => ['color' => '#a94442'],
                'D-' => ['color' => '#ce8483'],
                'E+' => ['color' => '#d9534f'],
                'E-' => ['color' => '#dd4b39'],
                'S/N' => ['color' => '#cccccc']
            ];

            $cache_autorizaciones = [];
            $res_auth = $db->consulta("SELECT id_estudiante, id_aporte_evaluacion FROM sw_autorizacion WHERE id_paralelo = $id_paralelo");
            if ($res_auth) {
                while ($au = $db->fetch_object($res_auth)) {
                    $cache_autorizaciones[(int)$au->id_estudiante][(int)$au->id_aporte_evaluacion] = true;
                }
            }

            $contador_nro = 1;
            while ($estudiante = $db->fetch_object($res_estudiantes)):
                $id_est_actual = $estudiante->id_estudiante;
                $suma_periodos_num = 0;
                $cant_periodos_num = 0;
            ?>
                <tr class="row-alumno-sabana">
                    <td style="font-weight: bold; background-color: #f9f9f9; vertical-align: middle;"><?php echo $contador_nro++; ?></td>

                    <td style="text-align: left; font-weight: 500; vertical-align: middle; white-space: nowrap;">
                        <span class="text-muted small" style="margin-right: 5px;">[<?php echo $id_est_actual; ?>]</span>
                        <b><?php echo $estudiante->nombre_completo; ?></b>
                    </td>

                    <?php
                    foreach ($estructura as $p):
                        $suma_ponderada_periodo = 0;
                        $suma_factor_periodo = 0;

                        foreach ($p['aportes'] as $a):
                            $estado_aporte   = isset($a['estado']) ? strtoupper(trim($a['estado'])) : 'A';
                            $es_cerrado_bd   = ($estado_aporte === 'C');
                            $esta_autorizado = isset($cache_autorizaciones[(int)$id_est_actual][(int)$a['id']]);
                            $esta_cerrado    = ($es_cerrado_bd && !$esta_autorizado);

                            $input_disabled  = $esta_cerrado ? 'disabled' : '';
                            $fondo_bloqueado = $esta_cerrado
                                ? 'background-color: #eeeeee; cursor: not-allowed; color: #777 !important;'
                                : (($es_cerrado_bd && $esta_autorizado)
                                    ? 'background-color: #fcf8e3; box-shadow: inset 0 0 0 1px #f39c12;'
                                    : 'background: transparent;');

                            $total_insumos = count($a['insumos']);

                            $suma_insumos_num = 0;
                            $cant_insumos_num = 0;
                            $factor = ($a['ponderacion'] > 1) ? ($a['ponderacion'] / 100) : $a['ponderacion'];

                            foreach ($a['insumos'] as $insumo):
                                $id_rub = $insumo['id'];
                                $nota_letra = isset($cache_notas[$id_est_actual][$id_rub]) ? trim($cache_notas[$id_est_actual][$id_rub]) : "-";

                                // Convertir letra a número si es válida
                                $valor_num = letraANumeroCualitativo($nota_letra);
                                if ($valor_num !== null) {
                                    $suma_insumos_num += $valor_num;
                                    $cant_insumos_num++;
                                }

                                $color_letra_actual = isset($escala_ecuador[$nota_letra]) ? $escala_ecuador[$nota_letra]['color'] : '#333';

                                echo "<td style='padding: 0; vertical-align: middle; min-width: 65px; " . ($esta_cerrado ? "background-color: #eeeeee;" : "") . "'>";
                    ?>
                                <select class="excel-cell text-center"
                                    data-estudiante="<?php echo $id_est_actual; ?>"
                                    data-rubrica="<?php echo $id_rub; ?>"
                                    data-aporte="<?php echo $a['id']; ?>"
                                    data-periodo="<?php echo $p['id']; ?>"
                                    data-tipo-aporte="<?php echo $a['tipo']; ?>"
                                    data-ponderacion="<?php echo $factor; ?>"
                                    <?php echo $input_disabled; ?>
                                    style="width: 100%; height: 34px; border: none; padding: 2px; outline: none; <?php echo $fondo_bloqueado; ?> font-weight: bold; color: <?php echo $color_letra_actual; ?>; text-align-last: center;">
                                    <option value="-">-</option>

                                    <optgroup label="APRENDIZAJE ALCANZADO (DA)" style="color:#3c763d; font-style:normal;">
                                        <option value="A+" <?php echo $nota_letra == 'A+' ? 'selected' : ''; ?> style="color:#2b542c; font-weight:bold;">A+ (Alcanzado Superior)</option>
                                        <option value="A-" <?php echo $nota_letra == 'A-' ? 'selected' : ''; ?> style="color:#3c763d; font-weight:bold;">A- (Alcanzado Alto)</option>
                                    </optgroup>

                                    <optgroup label="APRENDIZAJE EN PROCESO (EP)" style="color:#31708f; font-style:normal;">
                                        <option value="B+" <?php echo $nota_letra == 'B+' ? 'selected' : ''; ?> style="color:#245269; font-weight:bold;">B+ (En Proceso Superior)</option>
                                        <option value="B-" <?php echo $nota_letra == 'B-' ? 'selected' : ''; ?> style="color:#31708f; font-weight:bold;">B- (En Proceso Alto)</option>
                                        <option value="C+" <?php echo $nota_letra == 'C+' ? 'selected' : ''; ?> style="color:#66512c; font-weight:bold;">C+ (En Proceso Medio)</option>
                                        <option value="C-" <?php echo $nota_letra == 'C-' ? 'selected' : ''; ?> style="color:#8a6d3b; font-weight:bold;">C- (En Proceso Básico)</option>
                                    </optgroup>

                                    <optgroup label="APRENDIZAJE INICIADO (EI)" style="color:#a94442; font-style:normal;">
                                        <option value="D+" <?php echo $nota_letra == 'D+' ? 'selected' : ''; ?> style="color:#a94442; font-weight:bold;">D+ (Iniciado Avanzado)</option>
                                        <option value="D-" <?php echo $nota_letra == 'D-' ? 'selected' : ''; ?> style="color:#ce8483; font-weight:bold;">D- (Iniciado Medio)</option>
                                        <option value="E+" <?php echo $nota_letra == 'E+' ? 'selected' : ''; ?> style="color:#d9534f; font-weight:bold;">E+ (Iniciado Básico)</option>
                                        <option value="E-" <?php echo $nota_letra == 'E-' ? 'selected' : ''; ?> style="color:#dd4b39; font-weight:bold;">E- (Intervención Urgente)</option>
                                        <option value="S/N" <?php echo $nota_letra == 'S/N' ? 'selected' : ''; ?> style="color:grey; font-weight:bold;">S/N (Sin Nota)</option>
                                    </optgroup>
                                </select>
                    <?php
                                echo "</td>";
                            endforeach;

                            // 1. PROMEDIO DEL PARCIAL (APORTE)
                            $prom_aporte_num = ($cant_insumos_num > 0) ? truncarDosDecimales($suma_insumos_num / $cant_insumos_num) : 0;
                            $letra_prom_aporte = numeroALetraCualitativo($prom_aporte_num);
                            $color_prom_aporte = $escala_ecuador[$letra_prom_aporte]['color'] ?? '#777';

                            if ($a['tipo'] == 1 && $total_insumos > 1):
                                echo "<td class='promedio-aporte-dinamico' data-estudiante='{$id_est_actual}' data-aporte='{$a['id']}' data-periodo='{$p['id']}' style='vertical-align: middle; background-color:#f5f5f5; font-weight: bold; color: {$color_prom_aporte};'><b>{$letra_prom_aporte}</b></td>";
                            endif;

                            if ($prom_aporte_num > 0) {
                                $suma_ponderada_periodo += ($prom_aporte_num * $factor);
                                $suma_factor_periodo += $factor;
                            }

                        endforeach;

                        // 2. PROMEDIO DEL TRIMESTRE (PERÍODO)
                        $prom_periodo_num = ($suma_factor_periodo > 0) ? truncarDosDecimales($suma_ponderada_periodo / $suma_factor_periodo) : 0;
                        $letra_prom_periodo = numeroALetraCualitativo($prom_periodo_num);
                        $color_prom_periodo = $escala_ecuador[$letra_prom_periodo]['color'] ?? '#777';

                        echo "<td class='promedio-periodo-dinamico' data-estudiante='{$id_est_actual}' data-periodo='{$p['id']}' style='vertical-align: middle; background-color:#f5f5f5; font-weight: bold; color: {$color_prom_periodo};'><b>{$letra_prom_periodo}</b></td>";

                        if ($prom_periodo_num > 0) {
                            $suma_periodos_num += $prom_periodo_num;
                            $cant_periodos_num++;
                        }
                    endforeach;

                    // 3. PROMEDIO FINAL ANUAL
                    $prom_final_num = ($cant_periodos_num > 0) ? truncarDosDecimales($suma_periodos_num / $cant_periodos_num) : 0;
                    $letra_prom_final = numeroALetraCualitativo($prom_final_num);
                    $color_prom_final = $escala_ecuador[$letra_prom_final]['color'] ?? '#777';
                    ?>

                    <td class='promedio-final-dinamico' data-estudiante='<?php echo $id_est_actual; ?>' style='vertical-align: middle; font-weight: bold; background-color: #f5f5f5; color: <?php echo $color_prom_final; ?>;'>
                        <b><?php echo $letra_prom_final; ?></b>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php
}

function armarEstructuraCuantitativa($db, $id_periodo_lectivo, $id_paralelo, $id_asignatura, $insumos_por_asignatura = false)
{
    $estructura = [];
    $sql_periodo = "SELECT id_periodo_evaluacion, pe_nombre FROM sw_periodo_evaluacion WHERE id_periodo_lectivo = {$id_periodo_lectivo} AND id_tipo_periodo = 1";
    $res_periodo = $db->consulta($sql_periodo);

    $todosLosAportesCerradosAnual = true;

    // Filtro dinámico según si el periodo maneja insumos propios por paralelo/asignatura o globales
    $filtro_rubrica_existe = $insumos_por_asignatura
        ? "AND ((r.id_paralelo = {$id_paralelo} AND r.id_asignatura = {$id_asignatura}) OR (a.id_tipo_aporte != 1 AND r.id_asignatura IS NULL AND r.id_paralelo IS NULL AND r.id_tipo_asignatura = 1))"
        : "AND r.id_tipo_asignatura = 1 AND r.id_asignatura IS NULL AND r.id_paralelo IS NULL";

    while ($p = $db->fetch_object($res_periodo)) {
        $periodoCerrado = true;
        $hasAportes = false;

        $periodo_item = [
            'id' => $p->id_periodo_evaluacion,
            'nombre' => $p->pe_nombre,
            'aportes' => [],
            'total_columnas' => 0,
            'mostrar_promedio' => true
        ];

        $sql_aporte = "SELECT a.id_aporte_evaluacion, a.ap_nombre, a.id_tipo_aporte, a.ap_ponderacion 
                       FROM sw_aporte_evaluacion a
                       WHERE a.id_periodo_evaluacion = {$p->id_periodo_evaluacion}
                       AND EXISTS (
                           SELECT 1 
                             FROM sw_rubrica_evaluacion r 
                            WHERE r.id_aporte_evaluacion = a.id_aporte_evaluacion 
                            {$filtro_rubrica_existe}
                       )";
        $res_aporte = $db->consulta($sql_aporte);

        while ($a = $db->fetch_object($res_aporte)) {
            $hasAportes = true;
            $sql_cierre = "SELECT ap_fecha_cierre, ap_estado 
                             FROM sw_aporte_paralelo_cierre 
                            WHERE id_aporte_evaluacion = {$a->id_aporte_evaluacion} 
                              AND id_paralelo = {$id_paralelo}";
            $res_cierre = $db->consulta($sql_cierre);
            $dat_cierre = $db->fetch_object($res_cierre);

            $fecha_cierre_str = $dat_cierre->ap_fecha_cierre ?? null;
            $estado_final     = $dat_cierre->ap_estado ?? 'A';

            if ($fecha_cierre_str) {
                $fecha_cierre = new DateTime($fecha_cierre_str);
                $hoy = new DateTime();

                if ($hoy > $fecha_cierre && $estado_final === 'A') {
                    $estado_final = 'C';
                    $db->consulta("UPDATE sw_aporte_paralelo_cierre 
                                      SET ap_estado = 'C' 
                                    WHERE id_aporte_evaluacion = {$a->id_aporte_evaluacion} 
                                      AND id_paralelo = {$id_paralelo}");
                }
            }

            $aporte_item = ['id' => $a->id_aporte_evaluacion, 'nombre' => $a->ap_nombre, 'tipo' => $a->id_tipo_aporte, 'ponderacion' => (float)$a->ap_ponderacion, 'estado' => $estado_final, 'insumos' => []];

            // Filtro de insumos según modalidad (Parciales vs Exámenes)
            $filtro_insumo = $insumos_por_asignatura
                ? (($a->id_tipo_aporte == 1)
                    ? "AND r.id_paralelo = {$id_paralelo} AND r.id_asignatura = {$id_asignatura}"
                    : "AND r.id_tipo_asignatura = 1 AND r.id_asignatura IS NULL AND r.id_paralelo IS NULL")
                : "AND r.id_tipo_asignatura = 1 AND r.id_asignatura IS NULL AND r.id_paralelo IS NULL";

            $sql_rubrica = "SELECT r.id_rubrica_evaluacion, r.ru_nombre 
                              FROM sw_rubrica_evaluacion r 
                             WHERE r.id_aporte_evaluacion = {$a->id_aporte_evaluacion} 
                             {$filtro_insumo}
                          ORDER BY r.id_rubrica_evaluacion ASC";
            $res_rubrica = $db->consulta($sql_rubrica);

            while ($r = $db->fetch_object($res_rubrica)) {
                $aporte_item['insumos'][] = ['id' => $r->id_rubrica_evaluacion, 'nombre' => $r->ru_nombre];
                $periodo_item['total_columnas']++;
            }

            if ($a->id_tipo_aporte == 1) {
                $periodo_item['total_columnas']++; // Promedio Parcial Fijo
            }
            $periodo_item['aportes'][] = $aporte_item;
        }

        if ($periodo_item['total_columnas'] == 0) {
            $periodo_item['total_columnas'] = 2;
        } else {
            $periodo_item['total_columnas']++; // Promedio Trimestral Fijo
        }

        $periodo_item['mostrar_promedio'] = ($hasAportes && $periodoCerrado);
        $estructura[] = $periodo_item;
    }

    return [
        'periodos' => $estructura,
        'mostrar_final' => $todosLosAportesCerradosAnual
    ];
}

function generarTablaCuantitativa($db, $estructura, $res_estudiantes, $cache_notas, $id_periodo_lectivo, $id_paralelo, $id_asignatura, $insumos_por_asignatura = false)
{
?>
    <table class="table table-bordered table-striped table-hover text-center align-middle" style="margin-bottom: 0; font-size: 12px;">
        <thead>
            <!-- Cabecera 1: Períodos (Fila 1) -->
            <tr style="background-color: #3c8dbc; color: #fff;">
                <th rowspan="3" class="th-fijo-columna" style="vertical-align: middle; width: 5%; border-bottom: 2px solid #ddd;">Nro.</th>
                <th rowspan="3" class="th-fijo-columna" style="vertical-align: middle; width: 25%; text-align: left; border-bottom: 2px solid #ddd;">Nómina de Estudiantes</th>

                <?php foreach ($estructura as $p):
                    $colspan_real_periodo = 0;
                    if (!empty($p['aportes'])) {
                        foreach ($p['aportes'] as $a) {
                            $colspan_real_periodo += count($a['insumos']);
                            if ($a['tipo'] == 1) {
                                $colspan_real_periodo += 2; // +1 P. Parcial y +1 Comportamiento
                            }
                        }
                    } else {
                        $colspan_real_periodo = 1;
                    }
                    $colspan_real_periodo += 1; // +1 para la columna "PROM." del periodo
                ?>
                    <th colspan="<?php echo $colspan_real_periodo; ?>" style="vertical-align: middle;"><b><?php echo strtoupper($p['nombre']); ?></b></th>
                <?php endforeach; ?>

                <th rowspan="3" class="th-fijo-columna" style="vertical-align: middle; background-color: #337ab7; color: #fff; width: 8%; border-bottom: 2px solid #ddd;">PROMEDIO FINAL</th>
                <th rowspan="3" class="th-fijo-columna" style="vertical-align: middle; background-color: #605ca8; color: #fff; width: 7%; border-bottom: 2px solid #ddd;">SUPLETORIO</th>
                <th rowspan="3" class="th-fijo-columna" style="vertical-align: middle; background-color: #337ab7; color: #fff; width: 8%; border-bottom: 2px solid #ddd;">ESTADO</th>
            </tr>

            <!-- Cabecera 2: Parciales / Bloques (Fila 2) -->
            <tr style="background-color: #f4f4f4; color: #333;">
                <?php foreach ($estructura as $p): ?>
                    <?php if (!empty($p['aportes'])): ?>
                        <?php foreach ($p['aportes'] as $a):
                            $colspan_aporte = count($a['insumos']);
                            if ($a['tipo'] == 1) $colspan_aporte += 2;
                        ?>
                            <th colspan="<?php echo $colspan_aporte; ?>" style="font-size: 11px; vertical-align: middle;"><?php echo strtoupper($a['nombre']); ?></th>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <th style="font-size: 11px; vertical-align: middle; color:#999;">Sin configurar</th>
                    <?php endif; ?>

                    <th style="background-color: #e7e7e7; vertical-align: middle; width: 6%;"><b>PROM.</b></th>
                <?php endforeach; ?>
            </tr>

            <!-- Cabecera 3: Insumos específicos (Fila 3) -->
            <tr style="background-color: #fafafa; color: #666; font-size: 10px;">
                <?php foreach ($estructura as $p): ?>
                    <?php if (!empty($p['aportes'])): ?>
                        <?php foreach ($p['aportes'] as $a): ?>
                            <?php foreach ($a['insumos'] as $insumo): ?>
                                <th style="vertical-align: middle; border-bottom: 1px solid #ddd !important;"><?php echo strtoupper(mb_substr($insumo['nombre'], 0, 5, 'UTF-8')); ?>.</th>
                            <?php endforeach; ?>

                            <?php if ($a['tipo'] == 1): ?>
                                <th style="background-color: #eaeaea; color: #333; vertical-align: middle; border-bottom: 1px solid #ddd !important;">P. PARCIAL</th>
                                <th style="background-color: #e3f2fd; color: #0d47a1; vertical-align: middle; font-weight: bold; border-bottom: 1px solid #ddd !important;">COMP.</th>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <th style="vertical-align: middle; color:#999; border-bottom: 1px solid #ddd !important;">-</th>
                    <?php endif; ?>
                    <th style="background-color: #e7e7e7; border-bottom: 1px solid #ddd !important;"></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php

            // =========================================================================
            // 🎯 CONTROL DE CONFIGURACIÓN GENERAL DEL EXAMEN SUPLETORIO (AL INICIO)
            // =========================================================================
            $id_aporte_supletorio = 0;
            $id_periodo_supletorio = 0;
            $id_rubrica_supletorio = 0;
            $supletorio_esta_cerrado = false;
            $configuracion_supletorio_existe = false;

            // Consultamos el aporte tipo 3 (Supletorio) asegurando que use la rúbrica global (id_asignatura IS NULL)
            $qry_verificar = "SELECT a.id_aporte_evaluacion, 
                         a.id_periodo_evaluacion, 
                         r.id_rubrica_evaluacion 
                    FROM sw_aporte_evaluacion a
              INNER JOIN sw_periodo_evaluacion p ON p.id_periodo_evaluacion = a.id_periodo_evaluacion
              INNER JOIN sw_rubrica_evaluacion r ON r.id_aporte_evaluacion = a.id_aporte_evaluacion
                   WHERE a.id_tipo_aporte = 3 
                     AND p.id_periodo_lectivo = {$id_periodo_lectivo} 
                     AND r.id_tipo_asignatura = 1
                     AND r.id_asignatura IS NULL
                   LIMIT 1";

            $resultado_verificar = $db->consulta($qry_verificar);

            if ($resultado_verificar) {
                $result_verificar = $db->fetch_object($resultado_verificar);

                if ($result_verificar !== null && isset($result_verificar->id_aporte_evaluacion)) {
                    $id_aporte_supletorio = (int)$result_verificar->id_aporte_evaluacion;
                    $id_periodo_supletorio = (int)$result_verificar->id_periodo_evaluacion;
                    $id_rubrica_supletorio = (int)$result_verificar->id_rubrica_evaluacion;
                    $configuracion_supletorio_existe = true;

                    $qry_cierre = "SELECT ap_estado FROM sw_aporte_paralelo_cierre WHERE id_aporte_evaluacion = {$id_aporte_supletorio} AND id_paralelo = {$id_paralelo} LIMIT 1";
                    $resultado_cierre = $db->consulta($qry_cierre);

                    if ($resultado_cierre) {
                        $result_cierre = $db->fetch_object($resultado_cierre);
                        if ($result_cierre !== null && isset($result_cierre->ap_estado)) {
                            $estado = strtoupper(trim($result_cierre->ap_estado));
                            $supletorio_esta_cerrado = ($estado == "C");
                        }
                    }
                }
            }

            $nro = 1;
            $cache_autorizaciones = [];
            $res_auth = $db->consulta("SELECT id_estudiante, id_aporte_evaluacion FROM sw_autorizacion WHERE id_paralelo = $id_paralelo");
            if ($res_auth) {
                while ($au = $db->fetch_object($res_auth)) {
                    $cache_autorizaciones[(int)$au->id_estudiante][(int)$au->id_aporte_evaluacion] = true;
                }
            }
            while ($est = $db->fetch_object($res_estudiantes)):
                $id_est = $est->id_estudiante;
                $suma_promedios_periodos = 0;
                $total_periodos_contados = 0;
            ?>
                <tr class="row-alumno-sabana">
                    <!-- Nro Correlativo -->
                    <td style="font-weight: bold; background-color: #f9f9f9; vertical-align: middle;"><?php echo $nro++; ?></td>

                    <!-- Datos Alumno -->
                    <td style="text-align: left; font-weight: 500; vertical-align: middle; white-space: nowrap;">
                        <span class="text-muted small" style="margin-right: 5px;">[<?php echo $id_est; ?>]</span> <b><?php echo $est->nombre_completo; ?></b>
                    </td>

                    <?php
                    $todos_los_trimestres_cerrados = (!empty($estructura)) ? true : false;
                    $tiene_calificaciones = false;

                    // 1. RECORRER PERIODOS (Trimestres)
                    foreach ($estructura as $p):
                        $prom_ponderado_bim = 0;
                        $suma_pond_efectiva = 0;
                        $todos_los_aportes_cerrados = true;

                        // 2. RECORRER APORTES (Parciales de este Trimestre)
                        foreach ($p['aportes'] as $a):
                            $estado_aporte   = isset($a['estado']) ? strtoupper(trim($a['estado'])) : 'A';
                            $es_cerrado_bd   = ($estado_aporte === 'C');
                            $esta_autorizado = isset($cache_autorizaciones[(int)$id_est][(int)$a['id']]);
                            $esta_cerrado    = ($es_cerrado_bd && !$esta_autorizado);

                            $disabled = $esta_cerrado ? 'disabled' : '';
                            $fondo    = $esta_cerrado
                                ? 'background-color: #eeeeee; cursor: not-allowed;'
                                : (($es_cerrado_bd && $esta_autorizado)
                                    ? 'background-color: #fcf8e3; box-shadow: inset 0 0 0 1px #f39c12;'
                                    : 'background: transparent;');

                            $factor = ($a['ponderacion'] > 1) ? ($a['ponderacion'] / 100) : $a['ponderacion'];

                            if (!$esta_cerrado) {
                                $todos_los_aportes_cerrados = false;
                                $todos_los_trimestres_cerrados = false;
                            }

                            $suma_insumos = 0;
                            $cant_insumos = 0;

                            // 3. RECORRER INSUMOS/TAREAS DE ESTE PARCIAL
                            foreach ($a['insumos'] as $insumo):
                                $cant_insumos++;
                                $id_rub = $insumo['id'];
                                $nota_num = "-";

                                if (isset($cache_notas[$id_est][$id_rub])) {
                                    $nota_num = number_format((float)$cache_notas[$id_est][$id_rub], 2);
                                    $suma_insumos += (float)$cache_notas[$id_est][$id_rub];
                                    $tiene_calificaciones = true;
                                }

                                $input_color = ($nota_num !== "-" && (float)$nota_num < 7) ? 'color: #dd4b39; font-weight: bold;' : '';

                                echo "<td style='padding: 0; vertical-align: middle; min-width: 65px; " . ($esta_cerrado ? "background-color: #eeeeee;" : "") . "'>";
                                echo "<input type='text' class='excel-cell text-center' value='{$nota_num}' data-estudiante='{$id_est}' data-rubrica='{$id_rub}' data-aporte='{$a['id']}' data-periodo='{$p['id']}' data-tipo-aporte='{$a['tipo']}' data-ponderacion='{$factor}' maxlength='5' placeholder='-' {$disabled} style='width: 100%; height: 34px; border: none; padding: 5px; outline: none; {$fondo} {$input_color}'>";
                                echo "</td>";
                            endforeach;

                            $prom_aporte = $cant_insumos > 0 ? truncarDosDecimales($suma_insumos / $cant_insumos) : 0;

                            // 🎯 CELDA DEL PROMEDIO PARCIAL Y COMPORTAMIENTO (Dentro del bucle de aportes)
                            if ($a['tipo'] == 1):
                                $clase_prom = ($prom_aporte < 7) ? 'color: #dd4b39; background-color: #f2dede;' : 'color: #3c763d; background-color: #dff0d8;';
                                $texto_prom_aporte = ($prom_aporte == 0) ? "-" : number_format($prom_aporte, 2);

                                echo "<td class='promedio-aporte-dinamico' 
                                    data-estudiante='{$id_est}' 
                                    data-aporte='{$a['id']}' 
                                    data-periodo='{$p['id']}' 
                                    style='vertical-align: middle; font-weight: bold; pointer-events: none; user-select: none; cursor: default; {$clase_prom}'>
                                    <b>{$texto_prom_aporte}</b>
                                </td>";

                                $nota_comp = isset($cache_notas[$id_est]['comportamiento'][$a['id']]) ? $cache_notas[$id_est]['comportamiento'][$a['id']] : '';

                                $disabled_comp = $esta_cerrado ? 'disabled' : '';
                                $fondo_comp = $esta_cerrado ? 'background-color: #eeeeee; cursor: not-allowed;' : 'background: transparent;';

                                echo "<td style='background-color: #f7faff; padding: 0; vertical-align: middle;'>";
                                echo "<input type='text' 
                                    class='excel-cell text-center' 
                                    maxlength='2'
                                    style='font-weight: bold; color: #0d47a1; text-transform: uppercase; width: 100%; height: 34px; border: none; outline: none; {$fondo_comp}'
                                    data-id-estudiante='{$id_est}' 
                                    data-id-aporte='{$a['id']}' 
                                    data-tipo-input='comportamiento' 
                                    value='{$nota_comp}' 
                                    placeholder='-' {$disabled_comp} />";
                                echo "</td>";

                            endif;

                            $prom_ponderado_bim += ($prom_aporte * $factor);
                            $suma_pond_efectiva += $factor;

                        endforeach; // Cierre de Aportes

                        $divisor_absoluto_periodo = 1.00;
                        $prom_periodo = round($prom_ponderado_bim / $divisor_absoluto_periodo, 2, PHP_ROUND_HALF_UP);

                        $prom_periodo_real = $suma_pond_efectiva > 0 ? round($prom_ponderado_bim / $suma_pond_efectiva, 2, PHP_ROUND_HALF_UP) : 0;

                        $texto_prom_periodo = ($prom_periodo_real == 0) ? "-" : number_format($prom_periodo_real, 2);
                        $clase_per = ($prom_periodo_real < 7 && $prom_periodo_real > 0)
                            ? 'color: #dd4b39; font-weight: bold; background-color: #f2dede;'
                            : (($prom_periodo_real >= 7) ? 'color: #3c763d; font-weight: bold; background-color: #dff0d8;' : 'background-color: #f5f5f5; color: #999;');

                        echo "<td class='promedio-periodo-dinamico' 
                                  data-estudiante='{$id_est}' 
                                  data-periodo='{$p['id']}' 
                                  data-ocultar-por-abierto='false' 
                                  style='vertical-align: middle; font-weight: bold; pointer-events: none; user-select: none; cursor: default; {$clase_per}'>
                                  <b>{$texto_prom_periodo}</b>
                              </td>";

                        if ($prom_periodo > 0) {
                            $suma_promedios_periodos += $prom_periodo;
                            $total_periodos_contados++;
                        }

                    endforeach; // Cierre de Periodos

                    // =========================================================================
                    // 🎯 PARTE 1: PROMEDIO FINAL ANUAL
                    // =========================================================================
                    $texto_prom_final = "-";
                    $estilo_f = 'background-color: #f5f5f5; color: #999;';
                    $prom_final_calculado = null;

                    $total_periodos_configurados = count($estructura);
                    $tiene_todos_los_periodos = ($total_periodos_configurados > 0 && $total_periodos_contados === $total_periodos_configurados);

                    if ($tiene_calificaciones && $tiene_todos_los_periodos) {
                        $prom_final_calculado = round($suma_promedios_periodos / $total_periodos_configurados, 2, PHP_ROUND_HALF_UP);

                        $texto_prom_final = number_format($prom_final_calculado, 2);

                        if ($prom_final_calculado > 0 && $prom_final_calculado <= 4) {
                            $estilo_f = 'color: #dd4b39; background-color: #f2dede;';
                        } elseif ($prom_final_calculado > 4 && $prom_final_calculado < 7) {
                            $estilo_f = 'color: #8a6d3b; background-color: #fcf8e3;';
                        } else {
                            $estilo_f = 'color: #3c763d; background-color: #dff0d8;';
                        }
                    }

                    // =========================================================================
                    // 🎯 PARTE 2: EXAMEN SUPLETORIO NUMÉRICO INTERACTIVO
                    // =========================================================================
                    $sup_valor = "-";
                    $sup_disabled = "disabled";
                    $fondo_sup = "background-color: #f5f5f5; color: #999; cursor: not-allowed;";
                    $input_color_sup = "";
                    $nota_supletorio_num = 0;

                    if ($tiene_calificaciones && $configuracion_supletorio_existe && $todos_los_trimestres_cerrados && $prom_final_calculado !== null && $prom_final_calculado < 7 && $prom_final_calculado >= 4 && !$supletorio_esta_cerrado) {

                        $sup_disabled = "";
                        $fondo_sup = "background: transparent; cursor: text;";

                        if ($id_periodo_lectivo > 0 && $id_est > 0 && $id_paralelo > 0 && $id_asignatura > 0) {
                            $qry = "SELECT calcular_examen_supletorio($id_periodo_lectivo, $id_est, $id_paralelo, $id_asignatura, 2) AS supletorio";
                            $res_supletorio = mysqli_query($db->conexion, $qry);

                            if ($res_supletorio) {
                                $calif = mysqli_fetch_assoc($res_supletorio);
                                if (isset($calif["supletorio"]) && $calif["supletorio"] > 0) {
                                    $nota_supletorio_num = (float)$calif["supletorio"];
                                    $sup_valor = number_format($nota_supletorio_num, 2);

                                    if ($nota_supletorio_num < 7) {
                                        $input_color_sup = "color: #dd4b39; font-weight: bold;";
                                        $fondo_sup = "background-color: #f2dede; cursor: text;";
                                    } else {
                                        $input_color_sup = "color: #3c763d; font-weight: bold;";
                                        $fondo_sup = "background-color: #dff0d8; cursor: text;";

                                        $texto_prom_final = "7.00";
                                        $estilo_f = 'color: #3c763d; background-color: #dff0d8; font-weight: bold;';
                                    }
                                }
                            }
                        }
                    } elseif ($tiene_calificaciones && $configuracion_supletorio_existe && $todos_los_trimestres_cerrados && $prom_final_calculado !== null && $prom_final_calculado < 7 && $prom_final_calculado >= 4 && $supletorio_esta_cerrado) {

                        $sup_disabled = "disabled";
                        $fondo_sup = "background-color: #eeeeee; color: #999; cursor: not-allowed;";

                        if ($id_periodo_lectivo > 0 && $id_est > 0 && $id_paralelo > 0 && $id_asignatura > 0) {
                            $qry = "SELECT calcular_examen_supletorio($id_periodo_lectivo, $id_est, $id_paralelo, $id_asignatura, 2) AS supletorio";
                            $res_supletorio = mysqli_query($db->conexion, $qry);

                            if ($res_supletorio) {
                                $calif = mysqli_fetch_assoc($res_supletorio);
                                if (isset($calif["supletorio"]) && $calif["supletorio"] > 0) {
                                    $nota_supletorio_num = (float)$calif["supletorio"];
                                    $sup_valor = number_format($nota_supletorio_num, 2);

                                    if ($nota_supletorio_num < 7) {
                                        $input_color_sup = "color: #dd4b39; font-weight: bold;";
                                        $texto_prom_final = number_format($prom_final_calculado, 2);
                                    } else {
                                        $input_color_sup = "color: #3c763d; font-weight: bold;";
                                        $texto_prom_final = "7.00";
                                        $estilo_f = 'color: #3c763d; background-color: #dff0d8; font-weight: bold;';
                                    }
                                }
                            }
                        }
                    } else {
                        $sup_disabled = "disabled";
                        $fondo_sup = "background-color: #eeeeee; color: #999; cursor: not-allowed;";
                        $sup_valor = "-";
                    }

                    // =========================================================================
                    // 🎯 PARTE 3: RENDERIZADO HTML DE LAS CELDAS DE PROMEDIO FINAL Y SUPLETORIO
                    // =========================================================================
                    echo "<td class='promedio-final-dinamico' data-estudiante='{$id_est}' style='font-weight: bold; vertical-align: 
                            middle; font-size: 13px; pointer-events: none; user-select: none; cursor: default; {$estilo_f}'>
                            <b>{$texto_prom_final}</b>
                        </td>";

                    $p_holder = isset($placeholder_sup) ? $placeholder_sup : '-';
                    echo "<td style='padding: 0; vertical-align: middle; min-width: 65px; " . ($sup_disabled ? "background-color: #eeeeee;" : "") . "'>";
                    echo "<input type='text' 
                        class='excel-cell text-center' 
                        value='{$sup_valor}' 
                        data-estudiante='{$id_est}' 
                        data-rubrica='{$id_rubrica_supletorio}' 
                        data-aporte='{$id_aporte_supletorio}' 
                        data-periodo='{$id_periodo_supletorio}' 
                        data-tipo-aporte='3' 
                        maxlength='5' 
                        placeholder='{$p_holder}' 
                        {$sup_disabled} 
                        style='width: 100%; height: 34px; border: none; padding: 5px; outline: none; {$fondo_sup} {$input_color_sup}'>";
                    echo "</td>";

                    // =========================================================================
                    // 🎯 PARTE 4: REGLA DE NEGOCIO INTEGRADA PARA LA COLUMNA "ESTADO"
                    // =========================================================================
                    $texto_estado = "-";
                    $estilo_estado = "background-color: #f5f5f5; color: #999;";

                    if ($todos_los_trimestres_cerrados) {

                        if (!$tiene_calificaciones) {
                            $texto_estado = "DESERTOR";
                            $estilo_estado = "background-color: #e0e0e0; color: #666666; font-weight: bold;";
                        } elseif ($prom_final_calculado !== null && $prom_final_calculado > 0) {

                            if ($prom_final_calculado > 4 && $prom_final_calculado < 7) {
                                if (!$configuracion_supletorio_existe) {
                                    $texto_estado = "SUPLETORIO";
                                    $estilo_estado = "background-color: #fcf8e3; color: #8a6d3b; font-weight: bold;";
                                } elseif ($nota_supletorio_num >= 7) {
                                    $texto_estado = "APROBADO";
                                    $estilo_estado = "background-color: #dff0d8; color: #3c763d; font-weight: bold;";
                                } else {
                                    $texto_estado = "REPITENCIA";
                                    $estilo_estado = "background-color: #f2dede; color: #dd4b39; font-weight: bold;";
                                }
                            } elseif ($prom_final_calculado >= 7) {
                                $texto_estado = "APROBADO";
                                $estilo_estado = "background-color: #dff0d8; color: #3c763d; font-weight: bold;";
                            } elseif ($prom_final_calculado <= 4) {
                                $texto_estado = "REPITENCIA";
                                $estilo_estado = "background-color: #f2dede; color: #dd4b39; font-weight: bold;";
                            }
                        } else {
                            $texto_estado = "REPITENCIA";
                            $estilo_estado = "background-color: #f2dede; color: #dd4b39; font-weight: bold;";
                        }
                    }

                    echo "<td class='estado-alumno-dinamico' data-estudiante='{$id_est}' style='vertical-align: middle; font-size: 11px; pointer-events: none; user-select: none; cursor: default; {$estilo_estado}'>";
                    echo "<b>{$texto_estado}</b>";
                    echo "</td>";

                    ?>
                </tr>
            <?php
            endwhile;
            ?>
        </tbody>
    </table>
<?php
}

/**
 * 🎯 FUNCIÓN MAESTRA DE TRUNCADO EN PHP
 */
function truncarDosDecimales($valor)
{
    $float = (float)$valor;
    if ($float == 0) return 0;

    $comprobacion = $float + 0.000001;
    return floor($comprobacion * 100) / 100;
}

function letraANumeroCualitativo(string $letra): ?float
{
    $mapa = [
        'A+' => 10.00,
        'A-' => 9.00,
        'B+' => 8.50,
        'B-' => 8.00,
        'C+' => 7.50,
        'C-' => 7.00,
        'D+' => 6.00,
        'D-' => 5.00,
        'E+' => 4.00,
        'E-' => 3.00,
    ];

    $clave = strtoupper(trim($letra));
    return $mapa[$clave] ?? null; // Devuelve null si es '-' o 'S/N'
}

function numeroALetraCualitativo(float $promedio): string
{
    if ($promedio <= 0) return '-';
    if ($promedio >= 9.50) return 'A+';
    if ($promedio >= 9.00) return 'A-';
    if ($promedio >= 8.50) return 'B+';
    if ($promedio >= 8.00) return 'B-';
    if ($promedio >= 7.50) return 'C+';
    if ($promedio >= 7.00) return 'C-';
    if ($promedio >= 6.00) return 'D+';
    if ($promedio >= 5.00) return 'D-';
    if ($promedio >= 4.00) return 'E+';
    return 'E-';
}
