<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../lib/Seed/F1Ghibli40Manifest.php';

final class F1Ghibli40Seeder
{
    private PDO $db;
    private array $dataset;
    private int $directorId;
    private array $idMap = [];

    public function __construct(PDO $db, string $datasetPath)
    {
        $this->db = $db;
        $this->dataset = F1Ghibli40Manifest::parseFile($datasetPath);
    }

    public function run(): array
    {
        // 1. Resguardo obligatorio verificado (cualquier dump SQL no vacío en storage/backups/)
        $backups = array_merge(
            glob(dirname(__DIR__) . '/storage/backups/*.sql') ?: [],
            glob(dirname(__DIR__) . '/storage/backups/*/dump.sql') ?: []
        );
        $hasValidBackup = false;
        foreach ($backups as $b) {
            if (is_file($b) && filesize($b) > 0) {
                $hasValidBackup = true;
                break;
            }
        }
        if (!$hasValidBackup) {
            throw new RuntimeException('Respaldo previo obligatorio no encontrado en storage/backups/');
        }

        // 2. Directora existente: vincular SOLO mediante SELECT sin UPDATE
        $dirUsername = $this->dataset['meta']['directora_existente_username'] ?? 'naila.lesiw';
        $qDir = $this->db->prepare('SELECT id_usuario, username, id_rol, activo FROM usuario WHERE username = ?');
        $qDir->execute([$dirUsername]);
        $dir = $qDir->fetch(PDO::FETCH_ASSOC);
        if (!$dir || (int)$dir['activo'] !== 1) {
            throw new RuntimeException("Directora '$dirUsername' no encontrada o inactiva");
        }
        $this->directorId = (int)$dir['id_usuario'];

        $summary = [
            'usuarios' => 0,
            'personal_voluntario' => 0,
            'auxiliares_sala' => 0,
            'espacios_formativos' => 0,
            'asignaciones_custodia' => 0,
            'jornadas_laborales' => 0,
            'tutores_responsables' => 0,
            'infantes' => 0,
            'matriculas' => 0,
            'lista_espera_fifo' => 0,
            'fichas_medicas' => 0,
            'alergias_infante' => 0,
            'vacunas_infante' => 0,
            'certificados_apto_fisico' => 0,
            'estudios_cardiograma' => 0,
            'asistencias_hoy' => 0,
            'polizas_seguro' => 0,
        ];

        $this->db->beginTransaction();
        try {
            // BLOQUE 1: Personal Voluntario y Usuarios
            $summary['personal_voluntario'] = $this->seedPersonal();

            // BLOQUE 2: Espacios Formativos
            $summary['espacios_formativos'] = $this->seedEspacios();

            // BLOQUE 3: Custodia Ex-Ante
            $summary['asignaciones_custodia'] = $this->seedAsignaciones();

            // BLOQUE 4: Jornadas Laborales
            $summary['jornadas_laborales'] = $this->seedJornadas();

            // BLOQUE 5: Tutores Responsables
            $summary['tutores_responsables'] = $this->seedTutores();

            // BLOQUE 6: Infantes
            $summary['infantes'] = $this->seedInfantes();

            // BLOQUE 7: Matriculas
            $summary['matriculas'] = $this->seedMatriculas();

            // BLOQUE 8: Lista de Espera FIFO
            $summary['lista_espera_fifo'] = $this->seedListaEspera();

            // BLOQUE 9: Fichas Médicas y Salud 3FN
            $med = $this->seedSalud();
            $summary['fichas_medicas'] = $med['fichas'];
            $summary['alergias_infante'] = $med['alergias'];
            $summary['vacunas_infante'] = $med['vacunas'];
            $summary['certificados_apto_fisico'] = $med['aptos'];
            $summary['estudios_cardiograma'] = $med['cardio'];

            // BLOQUE 10: Asistencia Hoy
            $summary['asistencias_hoy'] = $this->seedAsistenciaHoy();

            // BLOQUE 11: Pólizas EBY
            $summary['polizas_seguro'] = $this->seedPolizas();

            // BLOQUE 12..17: Liquidaciones, Retiros, Avisos, Reportes, Incidencias y Alertas
            $summary['liquidaciones'] = $this->seedLiquidaciones();
            $summary['retiros_anticipados'] = $this->seedRetiros();
            $summary['avisos_inasistencia'] = $this->seedAvisos();
            $summary['reportes_memoria'] = $this->seedReportes();
            $summary['incidencias_seguros'] = $this->seedIncidenciasSeguros();
            $summary['alertas_sistema'] = $this->seedAlertas();

            $this->db->commit();
            return $summary;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function seedPersonal(): int
    {
        $count = 0;
        foreach ($this->dataset['personal_voluntario'] as $row) {
            // [id_ref, dni, apellido, nombre, fecha_nac, telefono_whatsapp, funcion, valor_hora, fecha_ingreso, estado, fecha_baja, pin, username, password_web, disponibilidad]
            [$ref, $dni, $apellido, $nombre, $fechaNac, $tel, $funcion, $valorHora, $fechaIngreso, $estado, $fechaBaja, $pin, $username, $passWeb, $disp] = $row;
            $fechaBaja = ($fechaBaja === 'NULL' || trim($fechaBaja) === '') ? null : $fechaBaja;
            $username = ($username === 'NULL' || trim($username) === '') ? null : $username;
            $passWeb = ($passWeb === 'NULL' || trim($passWeb) === '') ? null : $passWeb;

            // Mapeo función operativa al ENUM de MySQL
            $funcionDb = match ($funcion) {
                'Mantenimiento y Huerta' => 'Mantenimiento y Limpieza',
                'Gabinete Psicopedagogico' => 'Gabinete Profesional',
                default => $funcion
            };

            $activo = ($estado === 'Activo') ? 1 : 0;
            $pinHash = password_hash($pin, PASSWORD_BCRYPT);

            // Usuario web si corresponde
            $idUsuario = null;
            if ($username !== null) {
                $qU = $this->db->prepare('SELECT id_usuario FROM usuario WHERE username = ?');
                $qU->execute([$username]);
                $idUsuario = $qU->fetchColumn();
                if (!$idUsuario) {
                    $idRol = ($funcionDb === 'Auxiliar de Sala') ? 2 : 3;
                    $insU = $this->db->prepare('INSERT INTO usuario (id_rol, username, email, password_hash, activo, creado_en, debe_cambiar_password) VALUES (?, ?, ?, ?, ?, ?, 0)');
                    $insU->execute([
                        $idRol,
                        $username,
                        $username . '@f1.sgiel.local',
                        password_hash($passWeb ?: '123456', PASSWORD_BCRYPT),
                        $activo,
                        '2026-11-23 00:00:00'
                    ]);
                    $idUsuario = (int)$this->db->lastInsertId();
                } else {
                    $idUsuario = (int)$idUsuario;
                }
            }

            // Personal voluntario
            $qV = $this->db->prepare('SELECT id_voluntario FROM personal_voluntario WHERE dni = ?');
            $qV->execute([$dni]);
            $idVol = $qV->fetchColumn();
            if (!$idVol) {
                $insV = $this->db->prepare(
                    'INSERT INTO personal_voluntario 
                    (id_usuario, dni, nombre, apellido, telefono_whatsapp, funcion_operativa, pin_fichaje, valor_hora, activo, fecha_nacimiento, fecha_ingreso, fecha_baja, estado)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insV->execute([
                    $idUsuario,
                    $dni,
                    $nombre,
                    $apellido,
                    $tel,
                    $funcionDb,
                    $pinHash,
                    (float)$valorHora,
                    $activo,
                    $fechaNac,
                    $fechaIngreso,
                    $fechaBaja,
                    $estado
                ]);
                $idVol = (int)$this->db->lastInsertId();
            } else {
                $idVol = (int)$idVol;
            }

            $this->idMap[$ref] = $idVol;

            // Si es Auxiliar de Sala, registrar en auxiliar_sala y disponibilidad_auxiliar
            if ($funcionDb === 'Auxiliar de Sala') {
                $qAux = $this->db->prepare('SELECT id_auxiliar FROM auxiliar_sala WHERE id_voluntario = ?');
                $qAux->execute([$idVol]);
                $idAux = $qAux->fetchColumn();
                if (!$idAux) {
                    $insAux = $this->db->prepare('INSERT INTO auxiliar_sala (id_voluntario, especialidad_pedagogica) VALUES (?, ?)');
                    $insAux->execute([$idVol, 'Auxiliar Sala F1']);
                    $idAux = (int)$this->db->lastInsertId();
                } else {
                    $idAux = (int)$idAux;
                }
                $this->idMap['AUX_' . $ref] = $idAux;

                // Disponibilidad
                if ($disp !== 'NONE') {
                    $this->seedDisponibilidad($idAux, $disp);
                }
            }

            $count++;
        }
        return $count;
    }

    private function seedDisponibilidad(int $idAux, string $dispStr): void
    {
        // Ejemplos: "LUN-VIE:Manana", "LUN-VIE:Manana,Tarde", "LUN-VIE:Tarde", "LUN-MIE-VIE:Manana", "MAR-JUE:Manana"
        if (!str_contains($dispStr, ':')) return;
        [$diasPart, $turnosPart] = explode(':', $dispStr, 2);
        $turnos = array_map('trim', explode(',', $turnosPart));

        $dias = [];
        if ($diasPart === 'LUN-VIE') {
            $dias = ['Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes'];
        } elseif ($diasPart === 'LUN-MIE-VIE') {
            $dias = ['Lunes', 'Miercoles', 'Viernes'];
        } elseif ($diasPart === 'MAR-JUE') {
            $dias = ['Martes', 'Jueves'];
        }

        $check = $this->db->prepare('SELECT COUNT(*) FROM disponibilidad_auxiliar WHERE id_auxiliar = ? AND dia_semana = ? AND turno = ?');
        $ins = $this->db->prepare('INSERT INTO disponibilidad_auxiliar (id_auxiliar, dia_semana, turno, disponible) VALUES (?, ?, ?, 1)');

        foreach ($dias as $dia) {
            foreach ($turnos as $turno) {
                $check->execute([$idAux, $dia, $turno]);
                if ((int)$check->fetchColumn() === 0) {
                    $ins->execute([$idAux, $dia, $turno]);
                }
            }
        }
    }

    private function seedEspacios(): int
    {
        $count = 0;
        foreach ($this->dataset['espacios_formativos'] as $row) {
            // [id_ref, nombre, tipo_espacio, turno, cupo_maximo, cupo_disponible, ratio_ninos_aux, estado]
            [$ref, $nombre, $tipo, $turno, $cupoMax, $cupoDisp, $ratio, $estado] = $row;
            $tipoDb = match ($tipo) {
                'Apoyo Escolar' => 'Taller Apoyo Escolar',
                default => $tipo
            };
            $activo = ($estado === 'Activo') ? 1 : 0;

            $qE = $this->db->prepare('SELECT id_espacio FROM espacio_formativo WHERE nombre_espacio = ?');
            $qE->execute([$nombre]);
            $idE = $qE->fetchColumn();
            if (!$idE) {
                $insE = $this->db->prepare(
                    'INSERT INTO espacio_formativo (nombre_espacio, tipo_espacio, turno, cupo_maximo, cupo_disponible, ratio_recomendado_auxiliar, activo) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $insE->execute([$nombre, $tipoDb, $turno, (int)$cupoMax, (int)$cupoDisp, (int)$ratio, $activo]);
                $idE = (int)$this->db->lastInsertId();
            } else {
                $idE = (int)$idE;
                // Garantizar los cupos requeridos (cupo_disponible = 0 en los 3 primeros)
                $upd = $this->db->prepare('UPDATE espacio_formativo SET cupo_maximo = ?, cupo_disponible = ?, ratio_recomendado_auxiliar = ?, activo = ? WHERE id_espacio = ?');
                $upd->execute([(int)$cupoMax, (int)$cupoDisp, (int)$ratio, $activo, $idE]);
            }

            $this->idMap[$ref] = $idE;
            $count++;
        }
        return $count;
    }

    private function seedAsignaciones(): int
    {
        $count = 0;
        foreach ($this->dataset['asignaciones_custodia'] as $row) {
            // [id_ref, id_espacio, id_auxiliar, turno, tipo_designacion, fecha_desde, fecha_hasta, estado_cobertura]
            [$ref, $espRef, $volRef, $turno, $tipoDesig, $desde, $hasta, $estadoCob] = $row;
            $idEspacio = $this->idMap[$espRef] ?? null;
            $idAuxiliar = $this->idMap['AUX_' . $volRef] ?? null;
            if (!$idEspacio || !$idAuxiliar) {
                throw new RuntimeException("Espacio ($espRef) o Auxiliar ($volRef) no mapeado para asignación $ref");
            }

            $estadoCobDb = ($estadoCob === 'Cubierta') ? 'Activa' : $estadoCob;

            $qA = $this->db->prepare('SELECT id_asignacion FROM asignacion_sala_turno WHERE id_auxiliar = ? AND id_espacio = ? AND fecha_asignacion = ? AND turno = ?');
            $qA->execute([$idAuxiliar, $idEspacio, '2026-11-23', $turno]);
            $idAsig = $qA->fetchColumn();
            if (!$idAsig) {
                $insA = $this->db->prepare(
                    'INSERT INTO asignacion_sala_turno (id_auxiliar, id_espacio, fecha_asignacion, turno, estado_cobertura, asignado_por_directora) 
                    VALUES (?, ?, ?, ?, ?, ?)'
                );
                $insA->execute([$idAuxiliar, $idEspacio, '2026-11-23', $turno, $estadoCobDb, $this->directorId]);
                $idAsig = (int)$this->db->lastInsertId();

                // Registrar versión histórica inicial
                $qVer = $this->db->prepare('SELECT COUNT(*) FROM asignacion_custodia_version WHERE id_asignacion = ? AND version = 1');
                $qVer->execute([$idAsig]);
                if ((int)$qVer->fetchColumn() === 0) {
                    $insVer = $this->db->prepare(
                        'INSERT INTO asignacion_custodia_version (id_asignacion, version, id_usuario, origen_anterior, anterior, posterior, capturado_en) 
                        VALUES (?, 1, ?, \'Inexistente\', NULL, ?, ?)'
                    );
                    $insVer->execute([
                        $idAsig,
                        $this->directorId,
                        json_encode(['id_auxiliar' => $idAuxiliar, 'id_espacio' => $idEspacio, 'estado_cobertura' => $estadoCobDb]),
                        '2026-11-23 00:00:00'
                    ]);
                }
            } else {
                $idAsig = (int)$idAsig;
            }

            $this->idMap[$ref] = $idAsig;
            $count++;
        }
        return $count;
    }

    private function seedJornadas(): int
    {
        $count = 0;
        foreach ($this->dataset['jornadas_laborales'] as $row) {
            // [id_ref, id_voluntario, fecha, hora_entrada, hora_salida, estado, observacion]
            [$ref, $volRef, $fecha, $horaIn, $horaOut, $estado, $obs] = $row;
            $idVol = $this->idMap[$volRef] ?? null;
            if (!$idVol) {
                throw new RuntimeException("Voluntario ($volRef) no mapeado para jornada $ref");
            }

            $horaOutDb = ($horaOut === 'NULL' || trim($horaOut) === '') ? null : $horaOut;
            $horasTrabajadas = 0.00;
            if ($horaOutDb !== null) {
                $t1 = strtotime("$fecha $horaIn");
                $t2 = strtotime("$fecha $horaOutDb");
                if ($t2 > $t1) {
                    $horasTrabajadas = round(($t2 - $t1) / 3600, 2);
                }
            }

            $qJ = $this->db->prepare('SELECT id_jornada FROM jornada WHERE id_voluntario = ? AND fecha = ? AND hora_entrada = ?');
            $qJ->execute([$idVol, $fecha, $horaIn]);
            $idJ = $qJ->fetchColumn();
            if (!$idJ) {
                $insJ = $this->db->prepare(
                    'INSERT INTO jornada (id_voluntario, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada, justificacion_directora) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $insJ->execute([$idVol, $fecha, $horaIn, $horaOutDb, $horasTrabajadas, $estado, $obs]);
                $idJ = (int)$this->db->lastInsertId();
            } else {
                $idJ = (int)$idJ;
            }

            $this->idMap[$ref] = $idJ;
            $count++;
        }
        return $count;
    }

    private function seedTutores(): int
    {
        $count = 0;
        foreach ($this->dataset['tutores_responsables'] as $row) {
            // [id_ref, dni, apellido, nombre, parentesco, telefono_whatsapp, domicilio, email, observaciones]
            [$ref, $dni, $apellido, $nombre, $parentesco, $tel, $domicilio, $email, $obs] = $row;
            $email = ($email === 'NULL' || trim($email) === '') ? null : $email;
            $obs = ($obs === 'NULL' || trim($obs) === '') ? null : $obs;

            $qT = $this->db->prepare('SELECT id_tutor FROM tutor_responsable WHERE dni = ?');
            $qT->execute([$dni]);
            $idT = $qT->fetchColumn();
            if (!$idT) {
                $insT = $this->db->prepare(
                    'INSERT INTO tutor_responsable (dni, nombre, apellido, parentesco, telefono_whatsapp, domicilio_barrio, domicilio, email, observaciones) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insT->execute([$dni, $nombre, $apellido, $parentesco, $tel, $domicilio, $domicilio, $email, $obs]);
                $idT = (int)$this->db->lastInsertId();
            } else {
                $idT = (int)$idT;
            }

            $this->idMap[$ref] = $idT;
            $count++;
        }
        return $count;
    }

    private function seedInfantes(): int
    {
        $count = 0;
        foreach ($this->dataset['infantes'] as $row) {
            // [id_ref, id_tutor, dni, apellido, nombre, fecha_nac, fecha_alta, estado, fecha_baja, motivo_baja, autorizados_retiro, obs_pedagogicas]
            [$ref, $tutRef, $dni, $apellido, $nombre, $fechaNac, $fechaAlta, $estado, $fechaBaja, $motivoBaja, $retiro, $obsPed] = $row;
            $idTutor = $this->idMap[$tutRef] ?? null;
            if (!$idTutor) {
                throw new RuntimeException("Tutor ($tutRef) no mapeado para infante $ref");
            }

            $fechaBaja = ($fechaBaja === 'NULL' || trim($fechaBaja) === '') ? null : $fechaBaja;
            $motivoBaja = ($motivoBaja === 'NULL' || trim($motivoBaja) === '') ? null : $motivoBaja;
            $retiro = ($retiro === 'NULL' || trim($retiro) === '') ? null : $retiro;
            $obsPed = ($obsPed === 'NULL' || trim($obsPed) === '') ? null : $obsPed;

            $estadoExpediente = match ($estado) {
                'Aspirante en Espera' => 'Aspirante',
                'Inactivo por Borrado Logico' => 'Baja Logica',
                default => 'Activo'
            };

            $qI = $this->db->prepare('SELECT id_infante FROM infante WHERE dni = ?');
            $qI->execute([$dni]);
            $idInf = $qI->fetchColumn();
            if (!$idInf) {
                $insI = $this->db->prepare(
                    'INSERT INTO infante 
                    (id_tutor, dni, nombre, apellido, fecha_nacimiento, fecha_alta, fecha_baja, motivo_baja, autorizados_retiro, observaciones_pedagogicas, estado, estado_expediente) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insI->execute([
                    $idTutor,
                    $dni,
                    $nombre,
                    $apellido,
                    $fechaNac,
                    $fechaAlta,
                    $fechaBaja,
                    $motivoBaja,
                    $retiro,
                    $obsPed,
                    $estado,
                    $estadoExpediente
                ]);
                $idInf = (int)$this->db->lastInsertId();

                if ($obsPed !== null) {
                    $insObs = $this->db->prepare('INSERT INTO observacion_pedagogica (id_infante, id_usuario, observacion, fecha_hora) VALUES (?, ?, ?, ?)');
                    $insObs->execute([$idInf, $this->directorId, $obsPed, '2026-11-23 00:00:00']);
                }
            } else {
                $idInf = (int)$idInf;
            }

            $this->idMap[$ref] = $idInf;
            $count++;
        }
        return $count;
    }

    private function seedMatriculas(): int
    {
        $count = 0;
        foreach ($this->dataset['matriculas'] as $row) {
            // [id_ref, id_infante, id_espacio, ciclo_lectivo, fecha_matriculacion, turno, estado_matricula, motivo_baja]
            [$ref, $infRef, $espRef, $ciclo, $fechaMat, $turno, $estadoMat, $motivoBaja] = $row;
            $idInfante = $this->idMap[$infRef] ?? null;
            $idEspacio = $this->idMap[$espRef] ?? null;
            if (!$idInfante || !$idEspacio) {
                throw new RuntimeException("Infante ($infRef) o Espacio ($espRef) no mapeado para matricula $ref");
            }

            $motivoBaja = ($motivoBaja === 'NULL' || trim($motivoBaja) === '') ? null : $motivoBaja;
            $estadoMatDb = match ($estadoMat) {
                'Activa' => 'Vigente',
                'Inactiva por Baja Logica' => 'Inactiva',
                'Licencia Temporal' => 'Suspendida',
                default => $estadoMat
            };

            $qM = $this->db->prepare('SELECT id_matricula FROM matricula WHERE id_infante = ? AND id_espacio = ? AND ciclo_lectivo = ?');
            $qM->execute([$idInfante, $idEspacio, (int)$ciclo]);
            $idMat = $qM->fetchColumn();
            if (!$idMat) {
                $insM = $this->db->prepare(
                    'INSERT INTO matricula (id_infante, id_espacio, ciclo_lectivo, fecha_alta, estado_matricula, motivo_baja) 
                    VALUES (?, ?, ?, ?, ?, ?)'
                );
                $insM->execute([$idInfante, $idEspacio, (int)$ciclo, $fechaMat, $estadoMatDb, $motivoBaja]);
                $idMat = (int)$this->db->lastInsertId();
            } else {
                $idMat = (int)$idMat;
            }

            $this->idMap[$ref] = $idMat;
            $count++;
        }
        return $count;
    }

    private function seedListaEspera(): int
    {
        $count = 0;
        foreach ($this->dataset['lista_espera_fifo'] as $row) {
            // [id_ref, id_infante, id_espacio, fecha_hora_solicitud, posicion_fila, fecha_hora_notificacion, fecha_hora_vencimiento, estado_solicitud]
            [$ref, $infRef, $espRef, $fechaHoraSol, $posFila, $notif, $venc, $estadoSol] = $row;
            $idInfante = $this->idMap[$infRef] ?? null;
            $idEspacio = $this->idMap[$espRef] ?? null;
            if (!$idInfante || !$idEspacio) {
                throw new RuntimeException("Infante ($infRef) o Espacio ($espRef) no mapeado para lista espera $ref");
            }

            $notif = ($notif === 'NULL' || trim($notif) === '') ? null : $notif;
            $venc = ($venc === 'NULL' || trim($venc) === '') ? null : $venc;
            $estadoSolDb = ($estadoSol === 'En Espera') ? 'En Cola FIFO' : $estadoSol;

            $qL = $this->db->prepare('SELECT id_espera FROM lista_espera WHERE id_infante = ? AND id_espacio_solicitado = ? AND estado_espera = ?');
            $qL->execute([$idInfante, $idEspacio, $estadoSolDb]);
            $idEsp = $qL->fetchColumn();
            if (!$idEsp) {
                $insL = $this->db->prepare(
                    'INSERT INTO lista_espera (id_infante, id_espacio_solicitado, fecha_hora_inscripcion, estado_espera, fecha_hora_notificacion, fecha_hora_vencimiento) 
                    VALUES (?, ?, ?, ?, ?, ?)'
                );
                $insL->execute([$idInfante, $idEspacio, $fechaHoraSol, $estadoSolDb, $notif, $venc]);
                $idEsp = (int)$this->db->lastInsertId();
            } else {
                $idEsp = (int)$idEsp;
            }

            $this->idMap[$ref] = $idEsp;
            $count++;
        }
        return $count;
    }

    private function seedSalud(): array
    {
        $fCount = 0;
        $aCount = 0;
        $vCount = 0;
        $aptCount = 0;
        $cCount = 0;

        // Fichas Médicas
        foreach ($this->dataset['fichas_medicas'] as $row) {
            // [id_ref, id_infante, grupo, rh, peso_kg, talla_cm, derivacion, fecha_actualizacion, obs_psicopedagogica_confidencial]
            [$ref, $infRef, $grupo, $rh, $peso, $talla, $deriv, $fechaAct, $obsPsico] = $row;
            $idInfante = $this->idMap[$infRef] ?? null;
            if (!$idInfante) {
                throw new RuntimeException("Infante ($infRef) no mapeado para ficha medica $ref");
            }

            $factorRh = str_contains($rh, '-') ? '-' : '+';
            $caps23 = ($deriv === 'CAPS N 23') ? 1 : 0;
            $escuela45 = ($deriv === 'Escuela Especial N 45') ? 'Articulacion interinstitucional de apoyo' : null;

            $qF = $this->db->prepare('SELECT id_ficha FROM ficha_medica WHERE id_infante = ?');
            $qF->execute([$idInfante]);
            $idFicha = $qF->fetchColumn();
            if (!$idFicha) {
                $insF = $this->db->prepare(
                    'INSERT INTO ficha_medica 
                    (id_infante, grupo_sanguineo, factor_rh, peso_kg, talla_cm, derivacion_caps23, seguimiento_escuela45, ultima_actualizacion, obs_psicopedagogica_confidencial, derivacion) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insF->execute([
                    $idInfante,
                    $grupo,
                    $factorRh,
                    (float)$peso,
                    (float)$talla,
                    $caps23,
                    $escuela45,
                    $fechaAct,
                    $obsPsico,
                    $deriv
                ]);
                $idFicha = (int)$this->db->lastInsertId();
            } else {
                $idFicha = (int)$idFicha;
            }

            $this->idMap[$ref] = $idFicha;
            $fCount++;
        }

        // Alergias
        foreach ($this->dataset['alergias_infante'] as $row) {
            // [id_ref, id_ficha, alergeno, gravedad, menu_sustituto_obligatorio, protocolo_emergencia, activa]
            [$ref, $fmRef, $alergeno, $gravedad, $menuSust, $proto, $activa] = $row;
            $idFicha = $this->idMap[$fmRef] ?? null;
            if (!$idFicha) {
                throw new RuntimeException("Ficha ($fmRef) no mapeada para alergia $ref");
            }

            $severidadDb = match (true) {
                str_starts_with($gravedad, 'Severa') => 'Severa Anafilaxia',
                default => $gravedad
            };

            $qA = $this->db->prepare('SELECT id_alergia FROM alergia_infante WHERE id_ficha = ? AND alergeno = ?');
            $qA->execute([$idFicha, $alergeno]);
            $idAle = $qA->fetchColumn();
            if (!$idAle) {
                $insA = $this->db->prepare(
                    'INSERT INTO alergia_infante (id_ficha, alergeno, severidad, menu_sustituto_indicado, activa, protocolo_emergencia, menu_sustituto_obligatorio, gravedad) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insA->execute([
                    $idFicha,
                    $alergeno,
                    $severidadDb,
                    $menuSust,
                    (int)$activa,
                    $proto,
                    $menuSust,
                    $gravedad
                ]);
            }
            $aCount++;
        }

        // Vacunas
        foreach ($this->dataset['vacunas_infante'] as $row) {
            // [id_ref, id_ficha, vacuna, dosis, estado, fecha_aplicacion, efector]
            [$ref, $fmRef, $vacuna, $dosis, $estado, $fechaApp, $efector] = $row;
            $idFicha = $this->idMap[$fmRef] ?? null;
            if (!$idFicha) {
                throw new RuntimeException("Ficha ($fmRef) no mapeada para vacuna $ref");
            }

            $fechaAppDb = ($fechaApp === 'NULL' || trim($fechaApp) === '') ? null : $fechaApp;
            if ($estado === 'Pendiente') {
                $fechaAppDb = null;
            }

            $qV = $this->db->prepare('SELECT id_vacuna FROM vacuna_infante WHERE id_ficha = ? AND nombre_vacuna = ? AND dosis = ?');
            $qV->execute([$idFicha, $vacuna, $dosis]);
            $idVac = $qV->fetchColumn();
            if (!$idVac) {
                $insV = $this->db->prepare(
                    'INSERT INTO vacuna_infante (id_ficha, nombre_vacuna, dosis, estado_vacunacion, fecha_aplicacion, centro_salud_efector, vacuna, efector, estado) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insV->execute([
                    $idFicha,
                    $vacuna,
                    $dosis,
                    $estado,
                    $fechaAppDb,
                    $efector,
                    $vacuna,
                    $efector,
                    $estado
                ]);
            }
            $vCount++;
        }

        // Aptos Físicos
        foreach ($this->dataset['certificados_apto_fisico'] as $row) {
            // [id_ref, id_ficha, fecha_emision, fecha_vencimiento, resultado, medico_firmante]
            [$ref, $fmRef, $emision, $venc, $resultado, $medico] = $row;
            $idFicha = $this->idMap[$fmRef] ?? null;
            if (!$idFicha) {
                throw new RuntimeException("Ficha ($fmRef) no mapeada para apto fisico $ref");
            }

            $prof = $medico;
            $mat = 'MP 0000';
            if (preg_match('/^(.*?)\s*\((MP\s*\d+)\)$/i', $medico, $m)) {
                $prof = trim($m[1]);
                $mat = trim($m[2]);
            }

            $qAp = $this->db->prepare('SELECT id_apto FROM apto_fisico WHERE id_ficha = ? AND fecha_emision = ?');
            $qAp->execute([$idFicha, $emision]);
            $idAp = $qAp->fetchColumn();
            if (!$idAp) {
                $insAp = $this->db->prepare(
                    'INSERT INTO apto_fisico (id_ficha, profesional_firmante, matricula_profesional, fecha_emision, fecha_vencimiento, observaciones, resultado, medico_firmante) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insAp->execute([
                    $idFicha,
                    $prof,
                    $mat,
                    $emision,
                    $venc,
                    $resultado,
                    $resultado,
                    $medico
                ]);
            }
            $aptCount++;
        }

        // Cardiogramas
        foreach ($this->dataset['estudios_cardiograma'] as $row) {
            // [id_ref, id_ficha, fecha_estudio, resultado, medico_cardiologo, indicaciones_cuidado]
            [$ref, $fmRef, $fechaEst, $resultado, $medico, $indicaciones] = $row;
            $idFicha = $this->idMap[$fmRef] ?? null;
            if (!$idFicha) {
                throw new RuntimeException("Ficha ($fmRef) no mapeada para cardiograma $ref");
            }

            $prof = $medico;
            $mat = 'MP 0000';
            if (preg_match('/^(.*?)\s*\((MP\s*\d+)\)$/i', $medico, $m)) {
                $prof = trim($m[1]);
                $mat = trim($m[2]);
            }

            $diagDb = ($resultado === 'Normal') ? 'Normal' : 'Requiere Seguimiento';

            $qC = $this->db->prepare('SELECT id_cardiograma FROM estudio_cardiograma WHERE id_ficha = ? AND fecha_estudio = ?');
            $qC->execute([$idFicha, $fechaEst]);
            $idC = $qC->fetchColumn();
            if (!$idC) {
                $insC = $this->db->prepare(
                    'INSERT INTO estudio_cardiograma (id_ficha, fecha_estudio, cardiologo_firmante, matricula_profesional, resultado_diagnostico, indicaciones_cuidado, resultado, medico_cardiologo) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insC->execute([
                    $idFicha,
                    $fechaEst,
                    $prof,
                    $mat,
                    $diagDb,
                    $indicaciones,
                    $resultado,
                    $medico
                ]);
            }
            $cCount++;
        }

        return [
            'fichas' => $fCount,
            'alergias' => $aCount,
            'vacunas' => $vCount,
            'aptos' => $aptCount,
            'cardio' => $cCount,
        ];
    }

    private function seedAsistenciaHoy(): int
    {
        $count = 0;
        foreach ($this->dataset['asistencia_hoy'] as $row) {
            // [id_ref, id_matricula, id_auxiliar, fecha, turno, hora_carga, condicion, observacion]
            [$ref, $matRef, $volRef, $fecha, $turno, $hora, $condicion, $obs] = $row;
            $idMatricula = $this->idMap[$matRef] ?? null;
            $idAuxiliar = $this->idMap['AUX_' . $volRef] ?? null;
            if (!$idMatricula || !$idAuxiliar) {
                throw new RuntimeException("Matricula ($matRef) o Auxiliar ($volRef) no mapeado para asistencia $ref");
            }

            // Buscar la asignación de custodia activa para esa fecha y auxiliar
            $qAsig = $this->db->prepare('SELECT id_asignacion FROM asignacion_sala_turno WHERE id_auxiliar = ? AND fecha_asignacion = ? AND turno = ? ORDER BY id_asignacion DESC LIMIT 1');
            $qAsig->execute([$idAuxiliar, $fecha, $turno]);
            $idAsig = $qAsig->fetchColumn();
            if (!$idAsig) {
                // Fallback a primera asignación del auxiliar
                $qAsig2 = $this->db->prepare('SELECT id_asignacion FROM asignacion_sala_turno WHERE id_auxiliar = ? ORDER BY id_asignacion DESC LIMIT 1');
                $qAsig2->execute([$idAuxiliar]);
                $idAsig = $qAsig2->fetchColumn();
            }
            if (!$idAsig) {
                throw new RuntimeException("No se encontró asignación de custodia para auxiliar $volRef");
            }

            $presentismoDb = match ($condicion) {
                'Presente' => 'Presente',
                'Ausente Justificado' => 'Justificado',
                default => 'Ausente'
            };

            $qAs = $this->db->prepare('SELECT id_asistencia FROM asistencia_infante WHERE id_matricula = ? AND fecha = ?');
            $qAs->execute([$idMatricula, $fecha]);
            $idAsist = $qAs->fetchColumn();
            if (!$idAsist) {
                $insAs = $this->db->prepare(
                    'INSERT INTO asistencia_infante (id_matricula, id_asignacion_custodia, fecha, estado_presentismo, hora_registro) 
                    VALUES (?, ?, ?, ?, ?)'
                );
                $insAs->execute([$idMatricula, (int)$idAsig, $fecha, $presentismoDb, $hora]);
                $idAsist = (int)$this->db->lastInsertId();
            } else {
                $idAsist = (int)$idAsist;
            }
            $this->idMap[$ref] = $idAsist;
            $this->idMap[$ref . '_asig'] = (int)$idAsig;
            $count++;
        }
        return $count;
    }

    private function seedPolizas(): int
    {
        $count = 0;
        foreach ($this->dataset['polizas_seguro_eby'] as $row) {
            // [id_ref, numero_poliza, tipo_cobertura, compania, fecha_inicio, fecha_vencimiento, estado]
            [$ref, $numPoliza, $cobertura, $cia, $inicio, $venc, $estado] = $row;
            $estadoDb = ($estado === 'Por Vencer') ? 'Proxima a Vencer' : $estado;

            $qP = $this->db->prepare('SELECT id_poliza FROM poliza_seguro WHERE numero_poliza = ?');
            $qP->execute([$numPoliza]);
            $idPol = $qP->fetchColumn();
            if (!$idPol) {
                $insP = $this->db->prepare(
                    'INSERT INTO poliza_seguro (numero_poliza, compania_aseguradora, tipo_cobertura, fecha_vigencia_desde, fecha_vencimiento, estado_poliza) 
                    VALUES (?, ?, ?, ?, ?, ?)'
                );
                $insP->execute([$numPoliza, $cia, $cobertura, $inicio, $venc, $estadoDb]);
                $idPol = (int)$this->db->lastInsertId();

                // Versión de póliza
                $qVer = $this->db->prepare('SELECT COUNT(*) FROM poliza_seguro_version WHERE id_poliza = ? AND version = 1');
                $qVer->execute([$idPol]);
                if ((int)$qVer->fetchColumn() === 0) {
                    $insVer = $this->db->prepare(
                        'INSERT INTO poliza_seguro_version (id_poliza, version, id_usuario, operacion, origen_anterior, anterior, posterior, capturado_en) 
                        VALUES (?, 1, ?, \'Actualizar\', \'Baseline\', \'{}\', ?, ?)'
                    );
                    $insVer->execute([
                        $idPol,
                        $this->directorId,
                        json_encode(['numero_poliza' => $numPoliza, 'estado_poliza' => $estadoDb]),
                        '2026-11-23 00:00:00'
                    ]);
                }
            }
            $this->idMap[$ref] = (int)$idPol;
            $count++;
        }
        return $count;
    }

    private function seedLiquidaciones(): int
    {
        $count = 0;
        foreach ($this->dataset['liquidaciones'] ?? [] as $row) {
            [$ref, $volRef, $desde, $hasta, $ajuste, $concepto, $jRefsRaw] = $row;
            $idVol = $this->idMap[$volRef] ?? null;
            if (!$idVol) continue;
            $q = $this->db->prepare('SELECT id_liquidacion FROM liquidacion WHERE id_voluntario = ? AND fecha_desde = ? AND fecha_hasta = ?');
            $q->execute([$idVol, $desde, $hasta]);
            $idLiq = $q->fetchColumn();
            if (!$idLiq) {
                $jRefs = array_filter(array_map('trim', explode(',', $jRefsRaw)));
                $totalHoras = 0.0;
                $jornadasRows = [];
                foreach ($jRefs as $jr) {
                    $idJ = $this->idMap[$jr] ?? null;
                    if (!$idJ) continue;
                    $qJ = $this->db->prepare('SELECT id_jornada, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada FROM jornada WHERE id_jornada = ?');
                    $qJ->execute([$idJ]);
                    $jRow = $qJ->fetch(PDO::FETCH_ASSOC);
                    if ($jRow && in_array($jRow['estado_jornada'], ['Cerrada', 'Regularizada'], true)) {
                        $totalHoras += (float)$jRow['horas_trabajadas'];
                        $jornadasRows[] = $jRow;
                    }
                }
                if ($totalHoras <= 0) continue;
                $ins = $this->db->prepare('INSERT INTO liquidacion (id_voluntario, fecha_desde, fecha_hasta, total_horas_liquidadas, tarifa_hora_congelada, ajuste_monto, ajuste_concepto, monto_total) VALUES (?, ?, ?, ?, 0, ?, ?, 0)');
                $ins->execute([$idVol, $desde, $hasta, $totalHoras, (float)$ajuste, $concepto]);
                $idLiq = (int)$this->db->lastInsertId();
                $insLj = $this->db->prepare('INSERT IGNORE INTO liquidacion_jornada (id_liquidacion, id_jornada, fecha, hora_entrada, hora_salida, horas_trabajadas, estado_jornada) VALUES (?, ?, ?, ?, ?, ?, ?)');
                foreach ($jornadasRows as $jr) {
                    $insLj->execute([$idLiq, (int)$jr['id_jornada'], $jr['fecha'], $jr['hora_entrada'], $jr['hora_salida'], $jr['horas_trabajadas'], $jr['estado_jornada']]);
                }
            }
            $count++;
        }
        return $count;
    }

    private function seedRetiros(): int
    {
        $count = 0;
        foreach ($this->dataset['retiros_anticipados'] ?? [] as $row) {
            [$ref, $asistRef, $asigRef, $regEn, $tipoEvento, $motivo] = $row;
            $idAsist = $this->idMap[$asistRef] ?? null;
            $idAsig = $this->idMap[$asistRef . '_asig'] ?? ($this->idMap[$asigRef] ?? null);
            if (!$idAsist || !$idAsig) continue;
            $q = $this->db->prepare('SELECT id_retiro FROM retiro_infante WHERE id_asistencia = ? AND activo = 1');
            $q->execute([$idAsist]);
            $idRet = $q->fetchColumn();
            if (!$idRet) {
                $ins = $this->db->prepare('INSERT INTO retiro_infante (id_asistencia, id_asignacion, id_usuario, registrado_en, activo) VALUES (?, ?, ?, ?, 1)');
                $ins->execute([$idAsist, $idAsig, $this->directorId, $regEn]);
                $idRet = (int)$this->db->lastInsertId();
                $insEv = $this->db->prepare('INSERT INTO retiro_evento (id_retiro, id_usuario, tipo, registrado_en, motivo) VALUES (?, ?, ?, ?, ?)');
                $insEv->execute([$idRet, $this->directorId, $tipoEvento, $regEn, $motivo]);
            }
            $count++;
        }
        return $count;
    }

    private function seedAvisos(): int
    {
        $count = 0;
        foreach ($this->dataset['avisos_inasistencia'] ?? [] as $row) {
            [$ref, $volRef, $fecha, $turno, $tipo, $motivo, $estado] = $row;
            $idAux = $this->idMap['AUX_' . $volRef] ?? null;
            if (!$idAux) continue;
            $q = $this->db->prepare('SELECT id_aviso FROM aviso_inasistencia WHERE id_auxiliar = ? AND fecha_ausencia = ? AND turno = ?');
            $q->execute([$idAux, $fecha, $turno]);
            if (!$q->fetchColumn()) {
                $ins = $this->db->prepare('INSERT INTO aviso_inasistencia (id_auxiliar, fecha_ausencia, turno, motivo, tipo_novedad, estado) VALUES (?, ?, ?, ?, ?, ?)');
                $ins->execute([$idAux, $fecha, $turno, $motivo, $tipo, $estado]);
            }
            $count++;
        }
        return $count;
    }

    private function seedReportes(): int
    {
        $count = 0;
        foreach ($this->dataset['reportes_memoria'] ?? [] as $row) {
            [$ref, $anio, $plantilla, $mes, $estado, $texto, $esReabierto, $motivoReapertura] = $row;
            $q = $this->db->prepare('SELECT id_memoria FROM memoria_anual_ia WHERE anio_ejercicio = ? AND tipo_plantilla = ? AND periodo_mes = ?');
            $q->execute([(int)$anio, $plantilla, (int)$mes]);
            $idMem = $q->fetchColumn();
            if (!$idMem) {
                $decl = ($estado === 'Aprobado Oficial') ? 1 : 0;
                $aprobPor = ($estado === 'Aprobado Oficial') ? $this->directorId : null;
                $fechaAprob = ($estado === 'Aprobado Oficial') ? '2025-12-15 10:00:00' : null;
                $ins = $this->db->prepare('INSERT INTO memoria_anual_ia (anio_ejercicio, tipo_plantilla, periodo_mes, prompt_metricas_anonimas, borrador_generado_ollama, texto_final_editado, estado_documento, declaracion_revision_humana, aprobado_por_directora, fecha_hora_aprobacion) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $ins->execute([(int)$anio, $plantilla, (int)$mes, 'Metricas anonimizadas de prueba', $texto, $texto, $estado, $decl, $aprobPor, $fechaAprob]);
                $idMem = (int)$this->db->lastInsertId();
                if ($esReabierto === '1') {
                    $snap = json_encode(['id_memoria' => $idMem, 'anio_ejercicio' => (int)$anio, 'tipo_plantilla' => $plantilla, 'periodo_mes' => (int)$mes, 'estado_documento' => 'Aprobado Oficial', 'texto_final_editado' => $texto], JSON_UNESCAPED_UNICODE);
                    $qVer = $this->db->prepare('SELECT COALESCE(MAX(version), 0) + 1 FROM annual_report_reopenings WHERE year = ?');
                    $qVer->execute([(int)$anio]);
                    $nextVer = (int)$qVer->fetchColumn();
                    $insR = $this->db->prepare('INSERT INTO annual_report_reopenings (report_id, year, version, report_json, reason, actor_id, reopened_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
                    $insR->execute([$idMem, (int)$anio, $nextVer, $snap, $motivoReapertura, $this->directorId, '2026-12-01 09:00:00']);
                }
            }
            $count++;
        }
        return $count;
    }

    private function seedIncidenciasSeguros(): int
    {
        $count = 0;
        foreach ($this->dataset['incidencias_seguros'] ?? [] as $row) {
            [$ref, $polRef, $evDate, $knDate, $kind, $title, $desc, $claimRef, $notifDate] = $row;
            $idPol = $this->idMap[$polRef] ?? null;
            if (!$idPol) continue;
            $knDate = ($knDate === 'NULL' || trim($knDate) === '') ? null : $knDate;
            $claimRef = ($claimRef === 'NULL' || trim($claimRef) === '') ? null : $claimRef;
            $notifDate = ($notifDate === 'NULL' || trim($notifDate) === '') ? null : $notifDate;
            $q = $this->db->prepare('SELECT id FROM insurance_incident WHERE policy_id = ? AND title = ?');
            $q->execute([$idPol, $title]);
            if (!$q->fetchColumn()) {
                $ins = $this->db->prepare('INSERT INTO insurance_incident (policy_id, actor_id, event_date, known_date, kind, title, description, claim_reference, notification_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $ins->execute([$idPol, $this->directorId, $evDate, $knDate, $kind, $title, $desc, $claimRef, $notifDate]);
            }
            $count++;
        }
        return $count;
    }

    private function seedAlertas(): int
    {
        $count = 0;
        foreach ($this->dataset['alertas_sistema'] ?? [] as $row) {
            [$ref, $tipo, $prioridad, $mensaje, $leida, $fechaCreacion] = $row;
            $q = $this->db->prepare('SELECT id_alerta FROM alerta_sistema WHERE mensaje = ?');
            $q->execute([$mensaje]);
            if (!$q->fetchColumn()) {
                $ins = $this->db->prepare('INSERT INTO alerta_sistema (tipo_alerta, prioridad, mensaje, leida, fecha_creacion) VALUES (?, ?, ?, ?, ?)');
                $ins->execute([$tipo, $prioridad, $mensaje, (int)$leida, $fechaCreacion]);
            }
            $count++;
        }
        return $count;
    }
}

// CLI Runner
if (php_sapi_name() === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    try {
        $datasetPath = dirname(__DIR__) . '/database/datos_prueba_sgiel.txt';
        $db = Database::getConexion();
        $seeder = new F1Ghibli40Seeder($db, $datasetPath);
        $summary = $seeder->run();
        echo json_encode(['status' => 'success', 'summary' => $summary], JSON_PRETTY_PRINT) . PHP_EOL;
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, json_encode(['status' => 'error', 'message' => $e->getMessage()]) . PHP_EOL);
        exit(1);
    }
}
