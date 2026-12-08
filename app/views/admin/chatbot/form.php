<div class="panel-cabecera">
    <div>
        <h1 class="panel-titulo"><?= Html::e($titulo) ?></h1>
        <p class="panel-subtitulo">Los campos con * son obligatorios.</p>
    </div>
</div>

<?php if (!empty($errores)): ?>
    <div class="alert alert-danger py-2"><ul class="mb-0">
        <?php foreach ($errores as $error): ?><li><?= Html::e($error) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<form class="panel-tarjeta" method="POST" action="<?= BASE_URL . Html::e($accion) ?>" style="max-width: 720px;">
    <input type="hidden" name="csrf" value="<?= Html::e($csrf) ?>">

    <div class="mb-3">
        <label class="form-label" for="pregunta">Pregunta *</label>
        <input type="text" class="form-control" id="pregunta" name="pregunta" maxlength="255" required value="<?= Html::e($faq['pregunta']) ?>">
        <div class="form-text">Cómo la preguntaría un visitante. Ejemplo: ¿Hacen remodelaciones?</div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="respuesta">Respuesta *</label>
        <textarea class="form-control" id="respuesta" name="respuesta" rows="5" maxlength="1500" required><?= Html::e($faq['respuesta']) ?></textarea>
    </div>
    <div class="mb-3">
        <label class="form-label" for="palabras_clave">Palabras clave *</label>
        <input type="text" class="form-control" id="palabras_clave" name="palabras_clave" maxlength="255" required value="<?= Html::e($faq['palabras_clave']) ?>">
        <div class="form-text">
            Separadas por coma. Pueden ser frases cortas (ej. <em>remodelacion, remodelar, ampliacion, cuanto cuesta</em>).
            Escribe las distintas formas en que la gente lo diría; no importan acentos ni mayúsculas.
        </div>
    </div>
    <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1" <?= !empty($faq['activo']) ? 'checked' : '' ?>>
        <label class="form-check-label" for="activo">Activa (el bot puede usar esta respuesta)</label>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-panel">Guardar</button>
        <a class="btn btn-panel-sec" href="<?= BASE_URL ?>/admin/chatbot">Cancelar</a>
    </div>
</form>
