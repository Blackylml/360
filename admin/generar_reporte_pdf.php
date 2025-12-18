<?php
ob_start(); // Start output buffering to prevent any output before PDF
require_once '../config/database.php';
require_once '../classes/Evaluacion.php';
require_once '../classes/Auth.php';
require_once '../vendor/autoload.php'; // Composer autoload for TCPDF

use TCPDF as PDF;

$database = new Database();
$db = $database->connect();
$auth = new Auth($db);

// Require admin access
$auth->requireAdmin();
$currentUser = $auth->getCurrentUser();

$empresa_defecto = $auth->obtenerEmpresaDefecto();
if (!$empresa_defecto) {
    die('Error: No hay empresas configuradas en el sistema');
}

if (!isset($_GET['evaluacion_id']) || !$_GET['evaluacion_id']) {
    die('Error: ID de evaluación requerido');
}

$evaluacion_id = $_GET['evaluacion_id'];

// Verificar que la evaluación pertenece a la empresa
$verificar_query = "SELECT e.id FROM evaluaciones e WHERE e.id = ? AND e.empresa_id = ?";
$verificar_stmt = $db->prepare($verificar_query);
$verificar_stmt->execute([$evaluacion_id, $empresa_defecto['id']]);

if (!$verificar_stmt->fetch()) {
    die('Error: Evaluación no encontrada');
}

// Obtener datos completos de la evaluación
$query = "SELECT e.*, emp.nombre as empleado_nombre, emp.puesto, emp.departamento, emp.num_ficha,
                 COUNT(DISTINCT ea.id) as total_evaluadores,
                 COUNT(DISTINCT CASE WHEN ea.completada = 1 THEN ea.id END) as evaluadores_completados
          FROM evaluaciones e 
          JOIN empleados emp ON e.empleado_evaluado_id = emp.id 
          LEFT JOIN evaluadores_asignados ea ON e.id = ea.evaluacion_id
          WHERE e.id = ?
          GROUP BY e.id, e.empresa_id, e.empleado_evaluado_id, e.codigo_evaluacion, e.qr_code, e.titulo, e.fecha_inicio, e.fecha_fin, e.estado, e.creado_por, e.fecha_creacion, emp.nombre, emp.puesto, emp.departamento, emp.num_ficha";
$stmt = $db->prepare($query);
$stmt->execute([$evaluacion_id]);
$evaluacion = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$evaluacion) {
    die('Error: Datos de evaluación no encontrados');
}

// Obtener resultados por competencia
$query = "SELECT 
            c.id as competencia_id,
            c.nombre as competencia_nombre,
            c.descripcion as competencia_descripcion,
            c.orden,
            te.id as tipo_evaluador_id,
            te.nombre as tipo_evaluador,
            re.promedio_competencia,
            re.total_respuestas
          FROM resultados_evaluacion re
          JOIN competencias c ON re.competencia_id = c.id
          JOIN tipos_evaluador te ON re.tipo_evaluador_id = te.id
          WHERE re.evaluacion_id = ? AND c.nombre != 'Comentarios Abiertos'
          ORDER BY c.orden, te.id";
$stmt = $db->prepare($query);
$stmt->execute([$evaluacion_id]);
$resultados_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organizar resultados por competencia
$resultados = [];
foreach ($resultados_raw as $resultado) {
    $comp = $resultado['competencia_nombre'];
    if (!isset($resultados[$comp])) {
        $resultados[$comp] = [
            'id' => $resultado['competencia_id'],
            'descripcion' => $resultado['competencia_descripcion'],
            'tipos' => [],
            'promedio_general' => 0,
            'orden' => $resultado['orden']
        ];
    }
    
    $resultados[$comp]['tipos'][$resultado['tipo_evaluador']] = [
        'promedio' => $resultado['promedio_competencia'],
        'total_respuestas' => $resultado['total_respuestas']
    ];
}

// Calcular estadísticas avanzadas
foreach ($resultados as $comp => &$data) {
    $sum = 0;
    $count = 0;
    $valores = [];
    
    foreach ($data['tipos'] as $tipo => $valores_tipo) {
        if ($tipo !== 'Autoevaluación') {
            $sum += $valores_tipo['promedio'];
            $count++;
            $valores[] = $valores_tipo['promedio'];
        }
    }
    
    if ($count > 0) {
        $data['promedio_general'] = round($sum / $count, 2);
        
        if (count($valores) > 1) {
            $media = $data['promedio_general'];
            $varianza = array_sum(array_map(function($x) use ($media) { 
                return pow($x - $media, 2); 
            }, $valores)) / (count($valores) - 1);
            $data['desviacion_estandar'] = round(sqrt($varianza), 2);
        } else {
            $data['desviacion_estandar'] = 0;
        }
        
        $data['maximo'] = max($valores);
        $data['minimo'] = min($valores);
        
        // Nivel de madurez
        if ($data['promedio_general'] >= 4.5) $data['nivel_madurez'] = 'Líder Transformacional';
        elseif ($data['promedio_general'] >= 4.0) $data['nivel_madurez'] = 'Líder Avanzado';
        elseif ($data['promedio_general'] >= 3.5) $data['nivel_madurez'] = 'Líder Competente';
        elseif ($data['promedio_general'] >= 3.0) $data['nivel_madurez'] = 'Líder en Desarrollo';
        else $data['nivel_madurez'] = 'Requiere Desarrollo Urgente';
        
        // Brecha al ideal
        $data['brecha_ideal'] = round(5.0 - $data['promedio_general'], 2);
        
        // Índice de consenso
        $data['consenso'] = $data['desviacion_estandar'] < 0.5 ? 'Alto' : 
                           ($data['desviacion_estandar'] < 1.0 ? 'Moderado' : 'Bajo');
    }
}

// Obtener comentarios cualitativos
$query = "SELECT 
            ce.*,
            ea.nombre_evaluador,
            te.nombre as tipo_evaluador
          FROM comentarios_evaluacion ce
          JOIN evaluadores_asignados ea ON ce.evaluador_asignado_id = ea.id
          JOIN tipos_evaluador te ON ea.tipo_evaluador_id = te.id
          WHERE ce.evaluacion_id = ?
          ORDER BY te.id";
$stmt = $db->prepare($query);
$stmt->execute([$evaluacion_id]);
$comentarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcular estadísticas globales
$promedio_global = 0;
$total_competencias = count($resultados);
if ($total_competencias > 0) {
    $suma_global = array_sum(array_column($resultados, 'promedio_general'));
    $promedio_global = round($suma_global / $total_competencias, 2);
}

// Identificar fortalezas y oportunidades
$fortalezas = array_filter($resultados, function($comp) {
    return $comp['promedio_general'] >= 4.0;
});
$oportunidades = array_filter($resultados, function($comp) {
    return $comp['promedio_general'] < 3.5;
});

// Ordenar por puntuación
uasort($fortalezas, function($a, $b) { return $b['promedio_general'] <=> $a['promedio_general']; });
uasort($oportunidades, function($a, $b) { return $a['promedio_general'] <=> $b['promedio_general']; });

// Crear PDF
class ExecutiveReport extends TCPDF {
    public function Header() {
        // Logo placeholder
        $this->SetFont('helvetica', 'B', 20);
        $this->SetTextColor(44, 62, 80);
        $this->Cell(0, 15, 'EVALUACIÓN 360° LIDERAZGO', 0, false, 'C', 0, '', 0, false, 'M', 'M');
        $this->Ln(10);
        
        // Línea separadora
        $this->SetDrawColor(52, 152, 219);
        $this->SetLineWidth(0.8);
        $this->Line(15, 25, 195, 25);
        $this->Ln(5);
    }
    
    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 10, 'Reporte Confidencial - Evaluación 360° de Liderazgo | Página ' . $this->getAliasNumPage() . ' de ' . $this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

$pdf = new ExecutiveReport(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

$pdf->SetCreator('Sistema 360° Liderazgo');
$pdf->SetAuthor('Evaluación Ejecutiva');
$pdf->SetTitle('Reporte Ejecutivo - ' . $evaluacion['empleado_nombre']);
$pdf->SetSubject('Evaluación 360° de Liderazgo');

$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
$pdf->SetMargins(15, 30, 15);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(10);
$pdf->SetAutoPageBreak(TRUE, 25);
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

$pdf->AddPage();

// PORTADA EJECUTIVA
$pdf->SetFont('helvetica', 'B', 24);
$pdf->SetTextColor(44, 62, 80);
$pdf->Cell(0, 20, 'REPORTE EJECUTIVO', 0, 1, 'C');
$pdf->Ln(5);

$pdf->SetFont('helvetica', '', 16);
$pdf->SetTextColor(52, 152, 219);
$pdf->Cell(0, 10, 'Evaluación 360° de Liderazgo', 0, 1, 'C');
$pdf->Ln(15);

// Caja de información del evaluado
$pdf->SetFillColor(240, 248, 255);
$pdf->SetDrawColor(52, 152, 219);
$pdf->SetLineWidth(0.5);
$pdf->Rect(15, $pdf->GetY(), 180, 45, 'FD');

$pdf->SetFont('helvetica', 'B', 18);
$pdf->SetTextColor(44, 62, 80);
$pdf->Cell(0, 12, $evaluacion['empleado_nombre'], 0, 1, 'C');

$pdf->SetFont('helvetica', '', 12);
$pdf->SetTextColor(84, 110, 122);
$pdf->Cell(0, 8, $evaluacion['puesto'], 0, 1, 'C');
$pdf->Cell(0, 8, $evaluacion['departamento'], 0, 1, 'C');
$pdf->Cell(0, 8, 'Número de Ficha: ' . $evaluacion['num_ficha'], 0, 1, 'C');

$pdf->Ln(20);

// Métricas clave
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(44, 62, 80);
$pdf->Cell(0, 10, 'MÉTRICAS EJECUTIVAS CLAVE', 0, 1, 'L');
$pdf->Ln(5);

$pdf->SetFont('helvetica', '', 11);
$metricas = [
    ['Leadership Score Global', number_format($promedio_global, 1) . '/5.0'],
    ['Índice de Liderazgo', round(($promedio_global / 5) * 100, 1) . '%'],
    ['Evaluadores Participantes', $evaluacion['evaluadores_completados']],
    ['Competencias Evaluadas', $total_competencias],
    ['Fortalezas Identificadas', count($fortalezas)],
    ['Oportunidades de Desarrollo', count($oportunidades)]
];

foreach ($metricas as $i => $metrica) {
    $y_pos = $pdf->GetY();
    if ($i % 2 == 0) {
        $pdf->SetXY(15, $y_pos);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(80, 8, $metrica[0] . ':', 0, 0, 'L');
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(20, 8, $metrica[1], 0, 0, 'R');
    } else {
        $pdf->SetXY(115, $y_pos);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(80, 8, $metrica[0] . ':', 0, 0, 'L');
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(20, 8, $metrica[1], 0, 1, 'R');
    }
    if ($i % 2 == 1) $pdf->Ln(2);
}

$pdf->AddPage();

// RESUMEN EJECUTIVO
$pdf->SetFont('helvetica', 'B', 16);
$pdf->SetTextColor(44, 62, 80);
$pdf->Cell(0, 12, 'RESUMEN EJECUTIVO', 0, 1, 'L');
$pdf->Ln(5);

$pdf->SetFont('helvetica', '', 11);
$pdf->SetTextColor(44, 62, 80);

$resumen_texto = "Este reporte presenta los resultados de la Evaluación 360° de Liderazgo realizada a " . 
$evaluacion['empleado_nombre'] . ", " . $evaluacion['puesto'] . " en " . $evaluacion['departamento'] . 
". La evaluación fue completada por " . $evaluacion['evaluadores_completados'] . 
" evaluadores, analizando " . $total_competencias . " dimensiones clave de liderazgo.\n\n" .

"PERFIL DE LIDERAZGO:\n" .
"Con un Leadership Score de " . number_format($promedio_global, 1) . "/5.0 (" . 
round(($promedio_global / 5) * 100, 1) . "%), el evaluado demuestra ";

if ($promedio_global >= 4.5) {
    $resumen_texto .= "un nivel de liderazgo EXCEPCIONAL, posicionándose como un líder transformacional con capacidades sobresalientes.";
} elseif ($promedio_global >= 4.0) {
    $resumen_texto .= "un nivel de liderazgo AVANZADO, con competencias sólidas y potencial para roles de mayor responsabilidad.";
} elseif ($promedio_global >= 3.5) {
    $resumen_texto .= "un nivel de liderazgo COMPETENTE, con bases sólidas y oportunidades específicas de desarrollo.";
} elseif ($promedio_global >= 3.0) {
    $resumen_texto .= "un perfil EN DESARROLLO, con potencial de crecimiento mediante capacitación dirigida.";
} else {
    $resumen_texto .= "necesidades CRÍTICAS de desarrollo que requieren atención inmediata y plan de mejora estructurado.";
}

$pdf->MultiCell(0, 6, $resumen_texto, 0, 'J');
$pdf->Ln(5);

// FORTALEZAS PRINCIPALES
if (!empty($fortalezas)) {
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetTextColor(34, 139, 34);
    $pdf->Cell(0, 10, '⭐ FORTALEZAS PRINCIPALES', 0, 1, 'L');
    $pdf->Ln(2);
    
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetTextColor(44, 62, 80);
    
    $contador = 1;
    foreach (array_slice($fortalezas, 0, 3, true) as $comp => $data) {
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(15, 6, $contador . '.', 0, 0, 'L');
        $pdf->Cell(120, 6, $comp, 0, 0, 'L');
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(45, 6, number_format($data['promedio_general'], 1) . '/5.0 (' . $data['nivel_madurez'] . ')', 0, 1, 'R');
        $pdf->SetX(30);
        $pdf->MultiCell(150, 5, $data['descripcion'], 0, 'J');
        $pdf->Ln(3);
        $contador++;
    }
}

// OPORTUNIDADES DE DESARROLLO
if (!empty($oportunidades)) {
    $pdf->Ln(5);
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetTextColor(220, 53, 69);
    $pdf->Cell(0, 10, '🎯 OPORTUNIDADES DE DESARROLLO PRIORITARIAS', 0, 1, 'L');
    $pdf->Ln(2);
    
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetTextColor(44, 62, 80);
    
    $contador = 1;
    foreach (array_slice($oportunidades, 0, 3, true) as $comp => $data) {
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(15, 6, $contador . '.', 0, 0, 'L');
        $pdf->Cell(120, 6, $comp, 0, 0, 'L');
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(45, 6, number_format($data['promedio_general'], 1) . '/5.0 (Brecha: ' . $data['brecha_ideal'] . ')', 0, 1, 'R');
        $pdf->SetX(30);
        $pdf->MultiCell(150, 5, $data['descripcion'], 0, 'J');
        $pdf->Ln(3);
        $contador++;
    }
}

$pdf->AddPage();

// ANÁLISIS DETALLADO POR COMPETENCIA
$pdf->SetFont('helvetica', 'B', 16);
$pdf->SetTextColor(44, 62, 80);
$pdf->Cell(0, 12, 'ANÁLISIS DETALLADO POR COMPETENCIA', 0, 1, 'L');
$pdf->Ln(5);

// Ordenar resultados por orden de competencia
uasort($resultados, function($a, $b) {
    return $a['orden'] <=> $b['orden'];
});

foreach ($resultados as $competencia => $data) {
    // Verificar espacio disponible
    if ($pdf->GetY() > 220) {
        $pdf->AddPage();
    }
    
    // Título de competencia
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->SetTextColor(52, 152, 219);
    $pdf->Cell(10, 8, $data['orden'] . '.', 0, 0, 'L');
    $pdf->Cell(130, 8, strtoupper($competencia), 0, 0, 'L');
    
    // Score y nivel
    $pdf->SetFont('helvetica', 'B', 11);
    if ($data['promedio_general'] >= 4.0) {
        $pdf->SetTextColor(34, 139, 34);
    } elseif ($data['promedio_general'] >= 3.5) {
        $pdf->SetTextColor(255, 140, 0);
    } else {
        $pdf->SetTextColor(220, 53, 69);
    }
    $pdf->Cell(40, 8, number_format($data['promedio_general'], 1) . '/5.0', 0, 1, 'R');
    
    // Descripción
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetTextColor(84, 110, 122);
    $pdf->SetX(20);
    $pdf->MultiCell(160, 5, $data['descripcion'], 0, 'J');
    $pdf->Ln(2);
    
    // Nivel de madurez
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetTextColor(44, 62, 80);
    $pdf->SetX(20);
    $pdf->Cell(40, 6, 'Nivel de Madurez:', 0, 0, 'L');
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(60, 6, $data['nivel_madurez'], 0, 0, 'L');
    
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(30, 6, 'Consenso:', 0, 0, 'L');
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(30, 6, $data['consenso'], 0, 1, 'L');
    
    // Desglose por evaluador
    $pdf->SetFont('helvetica', '', 9);
    $pdf->SetX(20);
    $pdf->Cell(40, 5, 'Desglose por evaluador:', 0, 1, 'L');
    
    foreach ($data['tipos'] as $tipo => $valores) {
        $pdf->SetX(25);
        $pdf->Cell(80, 5, '• ' . $tipo . ':', 0, 0, 'L');
        $pdf->Cell(30, 5, number_format($valores['promedio'], 1) . '/5.0', 0, 0, 'L');
        $pdf->Cell(50, 5, '(' . $valores['total_respuestas'] . ' respuestas)', 0, 1, 'L');
    }
    
    $pdf->Ln(8);
}

// COMENTARIOS CUALITATIVOS
if (!empty($comentarios)) {
    $pdf->AddPage();
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->SetTextColor(44, 62, 80);
    $pdf->Cell(0, 12, 'RETROALIMENTACIÓN CUALITATIVA', 0, 1, 'L');
    $pdf->Ln(5);
    
    foreach ($comentarios as $comentario) {
        // Verificar espacio disponible
        if ($pdf->GetY() > 200) {
            $pdf->AddPage();
        }
        
        // Header del evaluador
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetTextColor(52, 152, 219);
        $pdf->Cell(0, 8, $comentario['tipo_evaluador'] . ' - ' . $comentario['nombre_evaluador'], 0, 1, 'L');
        $pdf->Ln(2);
        
        $secciones = [
            ['Fortalezas Identificadas', $comentario['fortalezas'] ?? '', '💪'],
            ['Áreas de Mejora', $comentario['areas_mejora'] ?? '', '🎯'],
            ['Impacto en el Trabajo', $comentario['impacto_trabajo'] ?? '', '📈'],
            ['Ejemplo de Liderazgo', $comentario['ejemplo_liderazgo'] ?? '', '⭐']
        ];
        
        foreach ($secciones as $seccion) {
            if (!empty($seccion[1]) && trim($seccion[1]) !== '' && !str_contains($seccion[1], 'PLACEHOLDER')) {
                $pdf->SetFont('helvetica', 'B', 10);
                $pdf->SetTextColor(44, 62, 80);
                $pdf->Cell(0, 6, $seccion[2] . ' ' . $seccion[0] . ':', 0, 1, 'L');
                
                $pdf->SetFont('helvetica', '', 9);
                $pdf->SetTextColor(84, 110, 122);
                $pdf->SetX(20);
                $pdf->MultiCell(160, 5, '"' . trim($seccion[1]) . '"', 0, 'J');
                $pdf->Ln(3);
            }
        }
        
        $pdf->Ln(5);
    }
}

// RECOMENDACIONES EJECUTIVAS
$pdf->AddPage();
$pdf->SetFont('helvetica', 'B', 16);
$pdf->SetTextColor(44, 62, 80);
$pdf->Cell(0, 12, 'RECOMENDACIONES EJECUTIVAS', 0, 1, 'L');
$pdf->Ln(5);

$recomendaciones = [];

// Generar recomendaciones basadas en resultados
if ($promedio_global >= 4.5) {
    $recomendaciones[] = "🚀 DESARROLLO DE SUCESIÓN: Considerar para roles de liderazgo de mayor alcance y responsabilidades estratégicas.";
    $recomendaciones[] = "👥 MENTORING: Asignar como mentor para desarrollar talento junior en la organización.";
    $recomendaciones[] = "📚 CERTIFICACIÓN EJECUTIVA: Programa de desarrollo ejecutivo para potenciar habilidades de C-Suite.";
} elseif ($promedio_global >= 4.0) {
    $recomendaciones[] = "📈 EXPANSIÓN DE RESPONSABILIDADES: Oportunidades de liderazgo en proyectos estratégicos.";
    $recomendaciones[] = "🎯 COACHING EJECUTIVO: Coaching personalizado para alcanzar el nivel transformacional.";
    $recomendaciones[] = "🌐 EXPOSICIÓN INTERNACIONAL: Proyectos globales para ampliar perspectiva de liderazgo.";
} elseif ($promedio_global >= 3.5) {
    $recomendaciones[] = "🔧 PLAN DE DESARROLLO ESPECÍFICO: Programa de 12 meses enfocado en competencias identificadas.";
    $recomendaciones[] = "👨‍🏫 MENTORING ESPECIALIZADO: Asignación de mentor senior en áreas de oportunidad.";
    $recomendaciones[] = "📊 SEGUIMIENTO TRIMESTRAL: Evaluaciones de progreso cada 90 días.";
} else {
    $recomendaciones[] = "🆘 PLAN DE MEJORA INMEDIATO: Programa intensivo de desarrollo de 6 meses.";
    $recomendaciones[] = "👨‍💼 COACHING INTENSIVO: Sesiones semanales con coach ejecutivo certificado.";
    $recomendaciones[] = "📈 OBJETIVOS ESPECÍFICOS: Metas cuantificables con revisión mensual.";
}

// Recomendaciones específicas por competencias críticas
if (!empty($oportunidades)) {
    $comp_critica = array_keys($oportunidades)[0];
    $recomendaciones[] = "🎯 PRIORIDAD CRÍTICA: Desarrollo inmediato en '" . $comp_critica . "' mediante programa especializado.";
}

$pdf->SetFont('helvetica', '', 11);
$pdf->SetTextColor(44, 62, 80);

$contador = 1;
foreach ($recomendaciones as $recomendacion) {
    $pdf->Cell(10, 8, $contador . '.', 0, 0, 'L');
    $pdf->MultiCell(170, 8, $recomendacion, 0, 'J');
    $pdf->Ln(3);
    $contador++;
}

$pdf->Ln(10);

// PLAN DE ACCIÓN SUGERIDO
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(44, 62, 80);
$pdf->Cell(0, 10, 'PLAN DE ACCIÓN SUGERIDO (90 DÍAS)', 0, 1, 'L');
$pdf->Ln(5);

$plan_accion = [
    ['Días 1-30', 'Socialización de resultados y definición de objetivos específicos de desarrollo'],
    ['Días 31-60', 'Implementación de acciones de mejora y inicio de programa de coaching'],
    ['Días 61-90', 'Evaluación de progreso y ajuste de estrategias de desarrollo']
];

$pdf->SetFont('helvetica', '', 11);
foreach ($plan_accion as $fase) {
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(25, 8, $fase[0] . ':', 0, 0, 'L');
    $pdf->SetFont('helvetica', '', 11);
    $pdf->MultiCell(155, 8, $fase[1], 0, 'J');
    $pdf->Ln(2);
}

// Footer del reporte
$pdf->Ln(15);
$pdf->SetFont('helvetica', 'I', 9);
$pdf->SetTextColor(128, 128, 128);
$pdf->MultiCell(0, 5, 'Este reporte es confidencial y está destinado exclusivamente al uso interno de la organización. Los resultados deben ser interpretados por profesionales calificados en desarrollo de liderazgo.', 0, 'C');

// Fecha de generación
$pdf->Ln(5);
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(0, 5, 'Reporte generado el: ' . date('d/m/Y H:i:s'), 0, 1, 'C');

// Clear any output buffer before sending PDF
ob_end_clean();

// Output PDF
$pdf->Output('Reporte_360_' . str_replace(' ', '_', $evaluacion['empleado_nombre']) . '_' . date('Y-m-d') . '.pdf', 'I');
?>
