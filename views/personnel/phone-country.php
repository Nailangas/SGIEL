<?php
// $phoneRegion and $phoneHelpId belong to the enclosing form.
$phoneRegion = in_array($phoneRegion ?? '', ['AR', 'PY'], true) ? $phoneRegion : 'AR';
?>
<label>País para número nacional
    <select name="telefono_region" aria-describedby="<?= escape($phoneHelpId) ?>">
        <option value="AR" <?= $phoneRegion === 'AR' ? 'selected' : '' ?>>Argentina (+54)</option>
        <option value="PY" <?= $phoneRegion === 'PY' ? 'selected' : '' ?>>Paraguay (+595)</option>
    </select>
</label>
<small id="<?= escape($phoneHelpId) ?>">Elegí el país para números nacionales. Un número con + usa su propio país. En Argentina, el 0 y el 15 son prefijos nacionales; el 9 se usa para móviles internacionales. Paraguay usa sus propias reglas. Ejemplos nacionales: Argentina <?= escape(WhatsAppContact::example('AR')) ?>; Paraguay <?= escape(WhatsAppContact::example('PY')) ?>.</small>
