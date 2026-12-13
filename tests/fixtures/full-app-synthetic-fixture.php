<?php
declare(strict_types=1);

/** Only call with a live owned factory capability. */
function createFullAppSyntheticFixture(NativeMysqlFactory $owner): array {
        $db = $owner->connection();
        $identity = $db->query('SELECT @@port AS port, DATABASE() AS db, VERSION() AS version')->fetch(PDO::FETCH_ASSOC);
        $port = (int)$identity['port'];
        if ($port < 1024 || $port > 65535 || $port === 3306 || $identity['db'] !== 'seed_fixture' || $identity['version'] !== '8.4.3') {
            throw new RuntimeException('fixture_identity');
        }
        echo 'IDENTITY port='.$port.' schema=seed_fixture version=8.4.3'."\n";

        $account = 'sgiel_fixture';
        $dbPassword = bin2hex(random_bytes(24));
        $loginPassword = bin2hex(random_bytes(24));
        $hash = password_hash($loginPassword, PASSWORD_DEFAULT);
        if ($hash === false) throw new RuntimeException('password_hash');
        // Identifiers are fixed and the random hexadecimal password is quoted by PDO.
        $db->exec("CREATE USER 'sgiel_fixture'@'127.0.0.1' IDENTIFIED BY ".$db->quote($dbPassword));
        $db->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON seed_fixture.* TO 'sgiel_fixture'@'127.0.0.1'");
        $db->prepare('INSERT INTO rol (nombre_rol, descripcion) VALUES (?, ?)')->execute(['SuperAdmin', 'Synthetic fixture role']);
        $roleId = (int)$db->lastInsertId();
        $insertUser = $db->prepare('INSERT INTO usuario (id_rol, username, email, password_hash, activo, debe_cambiar_password) VALUES (?, ?, ?, ?, 1, 0)');
        $insertUser->execute([$roleId, 'fixture_login', 'fixture@example.invalid', $hash]);
        $adminId = (int)$db->lastInsertId();
        $insertUser->execute([$roleId, 'fixture_director', 'director@example.invalid', $hash]);
        $directorId = (int)$db->lastInsertId();
        $insertPerson = $db->prepare('INSERT INTO personal_voluntario (id_usuario, dni, nombre, apellido, telefono_whatsapp, funcion_operativa, pin_fichaje, activo) VALUES (?, ?, ?, ?, ?, ?, ?, 1)');
        $insertPerson->execute([$directorId, '90000001', 'Fixture', 'Director', '0000000000', 'Directora', $hash]);
        $directorPersonId = (int)$db->lastInsertId();
        $db->prepare('INSERT INTO rol (nombre_rol, descripcion) VALUES (?, ?)')->execute(['Personal Pedagogico', 'Synthetic fixture role']);
        $insertUser->execute([(int)$db->lastInsertId(), 'fixture_auxiliar', 'auxiliar@example.invalid', $hash]);
        $auxiliaryId = (int)$db->lastInsertId();
        $insertPerson->execute([$auxiliaryId, '90000002', 'Fixture', 'Auxiliar', '0000000000', 'Auxiliar de Sala', $hash]);
        $auxiliaryPersonId = (int)$db->lastInsertId();
        // The registration model creates this operational relation for auxiliary personnel.
        $db->prepare('INSERT INTO auxiliar_sala (id_voluntario) VALUES (?)')->execute([$auxiliaryPersonId]);
        $auxiliarySalaId = (int)$db->lastInsertId();

        // Synthetic rows live only in the owned disposable schema. The UI DNI starts with 8.
        $db->prepare('INSERT INTO tutor_responsable (dni,nombre,apellido,parentesco,telefono_whatsapp,domicilio_barrio,email) VALUES (?,?,?,?,?,?,?)')->execute(['70000001','Fixture','Tutor','Tutor','0000000000','Barrio Sintetico','fixture-tutor@example.invalid']);
        $tutorId = (int)$db->lastInsertId();
        // Match the PHP application's date for date-sensitive synthetic custody and enrollment.
        $fixtureDate = date('Y-m-d');
        $infant = $db->prepare('INSERT INTO infante (id_tutor,dni,nombre,apellido,fecha_nacimiento,estado_expediente,estado,fecha_alta) VALUES (?,?,?,?,?,?,?,?)');
        $infant->execute([$tutorId,'70000002','Fixture','Activo','2020-01-01','Activo','Matriculado',$fixtureDate]);
        $activeInfantId = (int)$db->lastInsertId();
        $infant->execute([$tutorId,'70000003','Fixture','Aspirante','2020-01-01','Aspirante','Aspirante',$fixtureDate]);
        $aspirantInfantId = (int)$db->lastInsertId();
        $db->prepare('INSERT INTO espacio_formativo (nombre_espacio,tipo_espacio,turno,cupo_maximo,cupo_disponible) VALUES (?,?,?,?,?)')->execute(['Sala Sintetica','Salita Maternal','Manana',10,9]);
        $spaceId = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO matricula (id_infante,id_espacio,ciclo_lectivo,fecha_alta,estado_matricula) VALUES (?,?,?,?,'Vigente')")->execute([$activeInfantId,$spaceId,(int)substr($fixtureDate,0,4),$fixtureDate]);
        $enrollmentId = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO asignacion_sala_turno (id_auxiliar,id_espacio,fecha_asignacion,turno,estado_cobertura,asignado_por_directora) VALUES (?,?,?,'Manana','Activa',?)")->execute([$auxiliarySalaId,$spaceId,$fixtureDate,$directorId]);
        $assignmentId = (int)$db->lastInsertId();
        // Synthetic approved state is fixture data only; no approval or reopening operation is run.
        $serverYear = (int)date('Y');
        $db->prepare("INSERT INTO memoria_anual_ia (anio_ejercicio,prompt_metricas_anonimas,borrador_generado_ollama,texto_final_editado,estado_documento,declaracion_revision_humana,aprobado_por_directora,fecha_hora_aprobacion) VALUES (?,?,?,?,'Aprobado Oficial',1,?,CURRENT_TIMESTAMP())")->execute([$serverYear,'Contenido sintetico','Borrador sintetico','Informe sintetico de prueba',$directorId]);
        $annualReportId = (int)$db->lastInsertId();
        $reportQuery = $db->prepare('SELECT * FROM memoria_anual_ia WHERE id_memoria=?');
        $reportQuery->execute([$annualReportId]);
        $report = $reportQuery->fetch(PDO::FETCH_ASSOC);
        if (!$report) throw new RuntimeException('annual_fixture_missing');
        $db->prepare('INSERT INTO annual_report_reopenings (report_id,year,version,report_json,reason,actor_id,reopened_at) VALUES (?,?,1,?,?,?,CURRENT_TIMESTAMP())')->execute([$annualReportId,$serverYear,json_encode($report, JSON_THROW_ON_ERROR),'Fixture sintetico',$directorId]);
        $annualHistoryId = (int)$db->lastInsertId();
        $fixtureIds = ['ANNUAL_REPORT'=>$annualReportId,'ANNUAL_HISTORY'=>$annualHistoryId,'TUTOR'=>$tutorId,'ACTIVE_INFANT'=>$activeInfantId,'ASPIRANT_INFANT'=>$aspirantInfantId,'SPACE'=>$spaceId,'ENROLLMENT'=>$enrollmentId,'PERSONNEL'=>$directorPersonId,'LOGIN_ADMIN'=>$adminId,'LOGIN_DIRECTOR'=>$directorId,'LOGIN_AUX'=>$auxiliaryId,'AUXILIARY'=>$auxiliarySalaId,'ASSIGNMENT'=>$assignmentId];

        // Match config/Database.php's SGIEL_DB_HOST, PORT, NAME, USER and PASSWORD DSN semantics.
        $app = new PDO('mysql:host=127.0.0.1;port='.$port.';dbname=seed_fixture;charset=utf8mb4', $account, $dbPassword, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $appIdentity = $app->query('SELECT @@port AS port, DATABASE() AS db, VERSION() AS version, CURRENT_USER() AS account')->fetch();
        if ((int)$appIdentity['port'] !== $port || $appIdentity['db'] !== 'seed_fixture' || $appIdentity['version'] !== '8.4.3' || $appIdentity['account'] !== 'sgiel_fixture@127.0.0.1') {
            throw new RuntimeException('app_identity');
        }
        $query = $app->prepare('SELECT u.password_hash, u.activo, r.nombre_rol FROM usuario u JOIN rol r ON r.id_rol=u.id_rol WHERE u.username=?');
        $query->execute(['fixture_login']);
        $row = $query->fetch();
        if (!$row || (int)$row['activo'] !== 1 || $row['nombre_rol'] !== 'SuperAdmin' || !password_verify($loginPassword, $row['password_hash']) || $query->fetch() !== false) {
            throw new RuntimeException('fixture_login');
        }
        $count = (int)$app->query('SELECT COUNT(*) FROM rol')->fetchColumn();
        if ($count !== 2) throw new RuntimeException('fixture_roles');
        $director = $app->prepare("SELECT COUNT(*) FROM usuario u JOIN personal_voluntario p ON p.id_usuario=u.id_usuario WHERE u.username=? AND u.activo=1 AND p.activo=1 AND p.funcion_operativa='Directora'");
        $director->execute(['fixture_director']);
        if ((int)$director->fetchColumn() !== 1) throw new RuntimeException('fixture_director');
        echo "APP_ACCOUNT nonroot ok\nLOGIN password_verify ok\nROLE_COUNT $count\n";
        $app = null;
        return compact('db', 'port', 'dbPassword', 'loginPassword', 'directorId', 'fixtureIds');
}
