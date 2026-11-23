<?php
$pageHeading = 'Registrar Personal Voluntario (CU-07)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>
<div style="margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
    <a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary"><i class="fa-solid fa-arrow-left mr-1"></i> Volver al padrón de personal</a>
    <span class="badge" style="background: rgba(74, 35, 90, 0.08); color: var(--accent); font-weight: 700; padding: 0.4rem 0.8rem; border-radius: 9999px;">
        <i class="fa-solid fa-leaf mr-1"></i> Formulario de Alta Institucional
    </span>
</div>

<?php if ($error !== ''): ?>
    <p class="alert alert-danger" role="alert"><i class="fa-solid fa-triangle-exclamation mr-1"></i> <?= escape($error) ?></p>
<?php endif; ?>

<div class="card" style="max-width: 860px; margin: 0 auto 2.5rem; background: var(--surface); padding: 1.75rem 2rem; border-radius: var(--radius-lg); border: 1px solid var(--border); box-shadow: var(--shadow);">
    <div style="border-bottom: 2px solid var(--border-light); padding-bottom: 1rem; margin-bottom: 1.5rem;">
        <h2 style="margin: 0; color: var(--primary); font-size: 1.35rem; display: flex; align-items: center; gap: 0.5rem; font-weight: 800;">
            <i class="fa-solid fa-user-plus"></i> Alta de Nuevo Personal Voluntario
        </h2>
        <p style="margin: 0.35rem 0 0; color: var(--text-muted); font-size: 0.88rem;">
            Ingresá los datos filiatorios y operativos del colaborador. El PIN asignado es confidencial para fichaje en terminal táctil.
        </p>
    </div>

    <form method="post" action="<?= escape(BASE_PATH) ?>/personal/alta" autocomplete="off" id="form-personal-alta">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.15rem 1.5rem;">
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text);">DNI
                <input type="text" id="alta_dni" name="dni" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" title="El DNI debe contener exactamente 8 dígitos." placeholder="8 dígitos numéricos" required style="margin-top: 0.35rem;">
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text);">Nombre
                <input id="alta_nombre" name="nombre" maxlength="80" placeholder="Nombre de pila" required style="margin-top: 0.35rem;">
            </label>
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text);">Apellido
                <input id="alta_apellido" name="apellido" maxlength="80" placeholder="Apellido familiar" required style="margin-top: 0.35rem;">
            </label>
            
            <!-- Teléfono WhatsApp con selector de código de país -->
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text);">Teléfono WhatsApp
                <div style="display: flex; gap: 0.4rem; margin-top: 0.35rem;">
                    <select id="alta_pais_prefijo" style="width: 105px; flex-shrink: 0; padding: 0.5rem 0.4rem; border-radius: var(--radius); border: 1.5px solid var(--border); background: var(--surface); color: var(--text); font-size: 0.88rem;" aria-label="Prefijo de país">
                        <option value="+54 9" selected>🇦🇷 +54 9</option>
                        <option value="+54">🇦🇷 +54</option>
                        <option value="+595">🇵🇾 +595</option>
                        <option value="+598">🇺🇾 +598</option>
                        <option value="+55">🇧🇷 +55</option>
                        <option value="+56">🇨🇱 +56</option>
                    </select>
                    <input type="tel" id="alta_telefono_whatsapp" name="telefono_whatsapp" maxlength="25" placeholder="+54 9 11 2345-6789" required style="margin: 0; flex: 1;">
                </div>
            </label>

            <!-- Función operativa -->
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text);">Función operativa
                <select id="alta_funcion_operativa" name="funcion_operativa" style="margin-top: 0.35rem;">
                    <?php foreach (PersonalVoluntario::ROLES as $role): ?>
                        <option value="<?= escape($role) ?>" <?= $role === 'Auxiliar de Sala' ? 'selected' : '' ?>><?= escape($role) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <!-- Tarifa horaria con botón de valor vigente -->
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text);">Valor por hora ($)
                <div style="display: flex; gap: 0.4rem; margin-top: 0.35rem;">
                    <input id="alta_valor_hora" name="valor_hora" inputmode="decimal" placeholder="0.00" required style="margin: 0; flex: 1;">
                    <button type="button" id="btn-tarifa-vigente" class="btn btn-secondary" style="white-space: nowrap; font-size: 0.82rem; padding: 0.45rem 0.65rem; border-radius: var(--radius); font-weight: 700;" title="Aplicar valor por hora vigente en el sistema">
                        <i class="fa-solid fa-bolt mr-1 text-amber-500"></i> $5.000 (Vigente)
                    </button>
                </div>
            </label>

            <!-- PIN de fichaje -->
            <label style="font-weight: 700; font-size: 0.9rem; color: var(--text);">PIN de fichaje (4 dígitos)
                <input type="password" id="alta_pin" name="pin" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" autocomplete="new-password" placeholder="••••" required style="margin-top: 0.35rem;">
            </label>
        </div>

        <!-- Panel expandible de cuenta web institucional cuando el rol lo requiere -->
        <div id="web-account-expandable-panel" style="background: linear-gradient(135deg, rgba(74, 35, 90, 0.05) 0%, rgba(30, 77, 43, 0.05) 100%); border: 1.5px dashed var(--accent); border-radius: var(--radius); padding: 1.15rem 1.35rem; margin: 1.5rem 0; display: block;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;">
                <span style="font-weight: 800; color: var(--accent); font-size: 0.95rem; display: flex; align-items: center; gap: 0.45rem;">
                    <i class="fa-solid fa-user-shield"></i> Acceso Web Institucional para <span id="web-role-label">Auxiliar de Sala</span>
                </span>
                <span class="badge" style="background: rgba(74, 35, 90, 0.12); color: var(--accent); font-size: 0.75rem; padding: 0.2rem 0.5rem; border-radius: 9999px;">
                    CU-56 Integrado
                </span>
            </div>
            <p style="margin: 0 0 0.75rem; font-size: 0.85rem; color: var(--text); line-height: 1.45;">
                Las personas en funciones pedagógicas o de dirección requieren usuario del sistema para cargar disponibilidad, asistencia o reportes. Por norma de seguridad de la Fundación, tras el alta podés vincular y emitir la contraseña temporal con 1 clic desde <strong>Reset Cuenta Web</strong> en su ficha.
            </p>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.75rem; font-size: 0.82rem; color: var(--text-muted); background: var(--surface); padding: 0.65rem 0.85rem; border-radius: 8px; border: 1px solid var(--border);">
                <div>
                    <strong>Usuario web sugerido:</strong> <span id="suggested-username" style="font-family: monospace; color: var(--primary);">colaborador</span>
                </div>
                <div>
                    <strong>Estado inicial:</strong> <span style="color: var(--success); font-weight: 700;"><i class="fa-solid fa-circle-check"></i> Activo en padrón</span>
                </div>
            </div>
        </div>

        <div style="background: var(--surface-alt); padding: 0.85rem 1.15rem; border-radius: var(--radius); margin: 1.5rem 0; border: 1px solid var(--border);">
            <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0; line-height: 1.45;">
                <i class="fa-solid fa-circle-info mr-1" style="color: var(--primary);"></i>
                El personal se registra en estado <strong>activo</strong> sin crear cuenta web de inmediato. El PIN no se vuelve a mostrar por seguridad. La tarifa por hora ingresada rige a partir de este registro y no modifica liquidaciones anteriores.
            </p>
        </div>

        <div style="display: flex; gap: 0.75rem; align-items: center; justify-content: flex-end; flex-wrap: wrap;">
            <a href="<?= escape(BASE_PATH) ?>/personal" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left mr-1"></i> Regresar
            </a>
            <button type="submit" class="btn btn-accent" style="background-color: var(--accent); color: #ffffff; font-weight: 700; padding: 0.6rem 1.25rem;">
                <i class="fa-solid fa-user-plus mr-1"></i> Registrar Personal
            </button>
        </div>
    </form>
</div>

<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
    var prefixSelect = document.getElementById('alta_pais_prefijo');
    var phoneInput = document.getElementById('alta_telefono_whatsapp');
    var btnTarifa = document.getElementById('btn-tarifa-vigente');
    var inputTarifa = document.getElementById('alta_valor_hora');
    var rolSelect = document.getElementById('alta_funcion_operativa');
    var webPanel = document.getElementById('web-account-expandable-panel');
    var webRoleLabel = document.getElementById('web-role-label');
    var nombreInput = document.getElementById('alta_nombre');
    var apellidoInput = document.getElementById('alta_apellido');
    var suggestedUsername = document.getElementById('suggested-username');

    // Manejo de prefijo telefónico
    if (prefixSelect && phoneInput) {
        prefixSelect.addEventListener('change', function() {
            var val = phoneInput.value.trim();
            var prefix = prefixSelect.value;
            if (val === '' || val.startsWith('+')) {
                var stripped = val.replace(/^\+\d+(\s*\d+)?\s*/, '');
                phoneInput.value = prefix + (stripped ? ' ' + stripped : ' ');
            } else {
                phoneInput.value = prefix + ' ' + val;
            }
            phoneInput.focus();
        });

        phoneInput.addEventListener('focus', function() {
            if (phoneInput.value.trim() === '') {
                phoneInput.value = prefixSelect.value + ' ';
            }
        });
    }

    // Botón de tarifa vigente
    if (btnTarifa && inputTarifa) {
        btnTarifa.addEventListener('click', function() {
            inputTarifa.value = '5000.00';
            inputTarifa.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }

    // Sugerencia de usuario web institucional
    function updateSuggestedUsername() {
        if (!suggestedUsername) return;
        var nom = (nombreInput ? nombreInput.value.trim().toLowerCase() : '');
        var ape = (apellidoInput ? apellidoInput.value.trim().toLowerCase() : '');
        if (nom || ape) {
            var cleanNom = nom.replace(/[^a-z0-9]/g, '');
            var cleanApe = ape.replace(/[^a-z0-9]/g, '');
            suggestedUsername.textContent = (cleanNom ? cleanNom[0] : '') + cleanApe || 'colaborador';
        } else {
            suggestedUsername.textContent = 'colaborador';
        }
    }

    if (nombreInput) nombreInput.addEventListener('input', updateSuggestedUsername);
    if (apellidoInput) apellidoInput.addEventListener('input', updateSuggestedUsername);

    // Ajuste de panel web según función
    if (rolSelect && webPanel) {
        var webRoles = ['Directora', 'Auxiliar de Sala', 'Gabinete Profesional'];
        rolSelect.addEventListener('change', function() {
            var r = rolSelect.value;
            if (webRoleLabel) webRoleLabel.textContent = r;
            if (webRoles.indexOf(r) !== -1) {
                webPanel.style.display = 'block';
            } else {
                webPanel.style.display = 'none';
            }
        });
    }
});
</script>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
