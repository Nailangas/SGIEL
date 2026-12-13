<?php
declare(strict_types=1);

final class PersonnelScheduleReconciliation
{
    public static function plan(array $rows, ?string $admission, string $start): array
    {
        if (!in_array($start, ['10:00:00', '14:00:00'], true)) {
            throw new InvalidArgumentException('Unsupported schedule start');
        }
        $plan = ['ready'=>false, 'unknown_admission'=>false, 'hours'=>$start === '10:00:00' ? 8 : 4, 'months'=>[], 'future_missing'=>0, 'existing'=>[]];
        $date = $admission === null ? false : DateTimeImmutable::createFromFormat('!Y-m-d', $admission);
        if (!$date || $date->format('Y-m-d') !== $admission) {
            $plan['unknown_admission'] = true;
        }
        $byDate = [];
        foreach ($rows as $row) {
            $byDate[$row['fecha']][] = $row;
            $plan['existing'][] = ['id'=>(int)$row['id_jornada'], 'liquidated'=>(bool)$row['liquidated']];
        }
        if ($plan['unknown_admission']) return $plan;
        for ($day = new DateTimeImmutable('2024-01-01'); $day <= new DateTimeImmutable('2027-03-31'); $day = $day->modify('+1 day')) {
            if ($day < $date || (int)$day->format('N') > 5) continue;
            $month = $day->format('Y-m');
            if (!isset($plan['months'][$month])) $plan['months'][$month] = array_fill_keys(['missing','match','different','annulled','open','incomplete','duplicate'], 0);
            $existing = $byDate[$day->format('Y-m-d')] ?? [];
            if (!$existing) {
                $kind = 'missing';
                if ($day->format('Y') === '2027') $plan['future_missing']++;
            } elseif (count($existing) > 1) $kind = 'duplicate';
            else {
                $row = $existing[0];
                if ($row['estado_jornada'] === 'Anulada') $kind = 'annulled';
                elseif ($row['estado_jornada'] === 'Abierta') $kind = 'open';
                elseif ($row['estado_jornada'] === 'Inconclusa' || !$row['hora_entrada'] || !$row['hora_salida']) $kind = 'incomplete';
                elseif (in_array($row['estado_jornada'], ['Cerrada','Regularizada'], true) && $row['hora_entrada'] === $start && $row['hora_salida'] === '18:00:00') $kind = 'match';
                else $kind = 'different';
            }
            $plan['months'][$month][$kind]++;
        }
        return $plan;
    }
}
