<?php $esAdmin = ($usuarioActual['rol'] ?? '') === 'admin'; ?>
<div class="panel-cabecera">
    <div>
        <h1 class="panel-titulo">Chatbot</h1>
        <p class="panel-subtitulo">Preguntas y respuestas del asistente virtual que aparece en el sitio.</p>
    </div>
    <a class="btn btn-panel" href="<?= BASE_URL ?>/admin/chatbot/crear"><i class="bi bi-plus-lg"></i> Nueva pregunta</a>
</div>

<ul class="nav pestanas mb-3">
    <li class="nav-item"><a class="nav-link <?= $vista === 'faq' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/chatbot">Preguntas frecuentes</a></li>
    <li class="nav-item">
        <a class="nav-link <?= $vista === 'sin-respuesta' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/chatbot?vista=sin-respuesta">
            Sin respuesta<?php if ($totalSinResp > 0): ?> (<?= (int) $totalSinResp ?>)<?php endif; ?>
        </a>
    </li>
</ul>

<?php if ($vista === 'faq'): ?>
<div class="panel-tarjeta">
    <?php if (empty($faqs)): ?>
        <p class="text-muted mb-0">Aún no hay preguntas. Crea la primera con «Nueva pregunta».</p>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table panel-tabla align-middle mb-0">
            <thead><tr><th>Pregunta</th><th>Palabras clave</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($faqs as $f): ?>
                <tr class="<?= (int) $f['activo'] === 0 ? 'fila-inactiva' : '' ?>">
                    <td>
                        <a class="enlace-fila" href="<?= BASE_URL ?>/admin/chatbot/editar/<?= (int) $f['id_faq'] ?>"><?= Html::e($f['pregunta']) ?></a>
                        <div class="texto-chico"><?= Html::e(mb_strimwidth($f['respuesta'], 0, 90, '…')) ?></div>
                    </td>
                    <td class="texto-chico"><?= Html::e(str_replace(',', ', ', (string) $f['palabras_clave'])) ?></td>
                    <td>
                        <?php if ((int) $f['activo'] === 1): ?><span class="estado estado-ok">Activa</span>
                        <?php else: ?><span class="estado estado-pendiente">Oculta</span><?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <a class="btn-icono" title="Editar" href="<?= BASE_URL ?>/admin/chatbot/editar/<?= (int) $f['id_faq'] ?>"><i class="bi bi-pencil"></i></a>
                        <form class="d-inline" method="POST" action="<?= BASE_URL ?>/admin/chatbot/alternar/<?= (int) $f['id_faq'] ?>">
                            <input type="hidden" name="csrf" value="<?= Html::e($csrf) ?>">
                            <button class="btn-icono" type="submit" title="<?= (int) $f['activo'] === 1 ? 'Ocultar' : 'Activar' ?>">
                                <i class="bi <?= (int) $f['activo'] === 1 ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
                            </button>
                        </form>
                        <?php if ($esAdmin): ?>
                        <form class="d-inline" method="POST" action="<?= BASE_URL ?>/admin/chatbot/eliminar/<?= (int) $f['id_faq'] ?>"
                              onsubmit="return confirm('¿Eliminar esta pregunta?')">
                            <input type="hidden" name="csrf" value="<?= Html::e($csrf) ?>">
                            <button class="btn-icono peligro" title="Eliminar" type="submit"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php else: ?>
<div class="panel-tarjeta">
    <p class="texto-chico">Lo que los visitantes escribieron y el bot no supo responder, de más a menos repetido. Conviértelas en preguntas frecuentes para que el bot aprenda.</p>
    <?php if (empty($sinRespuesta)): ?>
        <p class="text-muted mb-0">No hay preguntas sin respuesta. </p>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table panel-tabla align-middle mb-0">
            <thead><tr><th>Pregunta del visitante</th><th class="text-center">Veces</th><th>Última vez</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($sinRespuesta as $c): ?>
                <tr>
                    <td><?= Html::e($c['pregunta']) ?></td>
                    <td class="text-center"><?= (int) $c['veces'] ?></td>
                    <td class="text-nowrap texto-chico"><?= Html::e(Html::fechaHora($c['ultima'])) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-panel-sec btn-sm" href="<?= BASE_URL ?>/admin/chatbot/crear?pregunta=<?= rawurlencode($c['pregunta']) ?>">
                            <i class="bi bi-plus-lg"></i> Crear respuesta
                        </a>
                        <form class="d-inline" method="POST" action="<?= BASE_URL ?>/admin/chatbot/descartar">
                            <input type="hidden" name="csrf" value="<?= Html::e($csrf) ?>">
                            <input type="hidden" name="pregunta" value="<?= Html::e($c['pregunta']) ?>">
                            <button class="btn-icono" title="Descartar" type="submit"><i class="bi bi-x-lg"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($esAdmin): ?>
        <form class="mt-3" method="POST" action="<?= BASE_URL ?>/admin/chatbot/vaciar" onsubmit="return confirm('¿Vaciar toda la lista?')">
            <input type="hidden" name="csrf" value="<?= Html::e($csrf) ?>">
            <button class="btn btn-peligro btn-sm" type="submit"><i class="bi bi-trash"></i> Vaciar lista</button>
        </form>
    <?php endif; ?>
    <?php endif; ?>
</div>
<?php endif; ?>
