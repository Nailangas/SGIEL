<?php
/** Render only known day/shift labels; input is the model's comma-separated pairs. */
function personnelAvailabilityPills(string $availability): string
{
    if (trim($availability) === '') return '<span class="badge personnel-availability-empty">No cargada</span>';
    $days = ['Lunes'=>['L','Lunes'], 'Martes'=>['M','Martes'], 'Miercoles'=>['X','Miércoles'], 'Jueves'=>['J','Jueves'], 'Viernes'=>['V','Viernes']];
    $found = [];
    foreach (explode(',', $availability) as $pair) {
        if (preg_match('/^(Lunes|Martes|Miercoles|Jueves|Viernes) (Manana|Tarde)$/u', trim($pair), $m)) $found[$m[1]][$m[2]] = true;
    }
    $html = '<div class="personnel-availability">';
    foreach ($days as $key => [$letter,$name]) {
        $morning = !empty($found[$key]['Manana']); $afternoon = !empty($found[$key]['Tarde']);
        $shift = $morning && $afternoon ? 'M·T' : ($morning ? 'M' : ($afternoon ? 'T' : ''));
        $description = $morning && $afternoon ? 'Mañana y Tarde' : ($morning ? 'Mañana' : ($afternoon ? 'Tarde' : 'Sin disponibilidad'));
        $html .= '<span class="personnel-availability__day'.($shift !== '' ? ' is-active' : '').'" title="'.escape($name.': '.$description).'">'.$letter.($shift !== '' ? '<small>'.$shift.'</small>' : '').'</span>';
    }
    return $html.'</div>';
}
