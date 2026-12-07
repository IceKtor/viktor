<?php
// Быстрое обновление одного объекта из карточки клиента или заявки.
function adm_object_progress($object, $stages, $context, $contextId) {
    $id = (int)$object['id'];
    $url = 'object.php?id=' . $id;
    $currentStage = '';
    foreach ($stages as $stage) {
        if ((int)$stage['id'] === (int)$object['current_stage_id']) {
            $currentStage = $stage['title'];
            break;
        }
    }
    ?>
    <div class="adm-obj">
        <p><a class="ssylka" href="<?= h($url) ?>"><b><?= h($object['code']) ?></b> · <?= h($object['title']) ?></a>
            — <?= h(object_statuses()[$object['status']]) ?>, <?= (int)$object['progress'] ?>%</p>
        <?php if ($object['status'] !== 'done'): ?>
        <form class="adm-form" method="post" action="<?= h($url) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="do" value="quick_progress">
            <input type="hidden" name="context" value="<?= h($context) ?>">
            <input type="hidden" name="context_id" value="<?= (int)$contextId ?>">
            <div class="adm-grid">
                <div class="pole">
                    <label for="stage-<?= $id ?>">Этап</label>
                    <select id="stage-<?= $id ?>" name="stage_id">
                        <option value="">Не менять этап</option>
                        <?php foreach ($stages as $stage): ?>
                        <option value="<?= (int)$stage['id'] ?>"><?= h($stage['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($currentStage !== ''): ?><p class="melko">Сейчас: <?= h($currentStage) ?></p><?php endif; ?>
                </div>
                <div class="pole">
                    <label for="progress-<?= $id ?>">Готовность, %</label>
                    <input type="number" id="progress-<?= $id ?>" name="progress" min="0" max="100" step="1" placeholder="<?= (int)$object['progress'] ?>">
                    <p class="melko">Если поле пустое, процент пересчитается только при смене этапа.</p>
                </div>
            </div>
            <div class="adm-actions">
                <button class="knopka knopka--derevo" type="submit">Обновить ход работ</button>
                <a class="knopka knopka--ramka" href="<?= h($url) ?>#updates">Добавить новость или фото</a>
            </div>
        </form>
        <?php else: ?>
        <p><a class="ssylka" href="<?= h($url) ?>#updates">Новости и фото</a></p>
        <?php endif; ?>
    </div>
    <?php
}
