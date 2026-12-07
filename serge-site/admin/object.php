<?php
// объект строительства: карточка + лента новостей, которую видит клиент
require_once __DIR__ . '/../includes/admin_ui.php';
$id = get_int('id');
$o = $id ? db_row('SELECT * FROM objects WHERE id = ?', array($id)) : null;
if ($id && !$o) { http_response_code(404); adm_head('Объект не найден', 'objects'); echo '<p><a href="objects.php">← К объектам</a></p>'; adm_foot(); exit; }
$stages = array_values(array_filter(repo_stages(), function ($stage) { return isset($stage['id']); }));
$stageOpts = array('' => '— не выбран —'); foreach ($stages as $s) $stageOpts[$s['id']] = $s['title'];
$clients = db_all("SELECT id, name, phone FROM users WHERE role = 'client' ORDER BY name");
$clientOpts = array('' => '— выберите клиента —'); foreach ($clients as $c) $clientOpts[$c['id']] = $c['name'] . ($c['phone'] ? ' · ' . fmt_phone($c['phone']) : '');
$houseOpts = array('' => '— не указан —'); foreach (repo_houses(true) as $hh) $houseOpts[$hh['id']] = $hh['name'];
$nextCode = 'СЭРГЭ-' . sprintf('%03d', (int)db_val('SELECT COALESCE(MAX(id), 0) + 1 FROM objects'));

// объект «по заявке»: клиент и проект берутся из заявки
$fromLead = get_int('lead') ? db_row('SELECT * FROM leads WHERE id = ?', array(get_int('lead'))) : null;
$leadHouse = ($fromLead && strpos($fromLead['source'], 'house:') === 0 && isset($houseOpts[substr($fromLead['source'], 6)])) ? substr($fromLead['source'], 6) : '';
$def = array('code' => $nextCode, 'user_id' => $fromLead && $fromLead['user_id'] ? $fromLead['user_id'] : (get_int('user_id') ?: ''), 'house_id' => $leadHouse, 'title' => $leadHouse ? 'Дом «' . $houseOpts[$leadHouse] . '»' : '', 'address' => '', 'contract_no' => '', 'status' => 'design', 'current_stage_id' => '', 'progress' => '', 'started_at' => '', 'planned_end' => '');
$v = $o ? $o : $def; $err = array();

// клиенту уходит письмо (если у него подтверждённая почта)
function obj_notify($objId, $line) {
    $r = db_row('SELECT u.name, u.email, u.email_verified_at, o.title FROM objects o JOIN users u ON u.id = o.user_id WHERE o.id = ?', array($objId));
    if ($r && $r['email'] && $r['email_verified_at'] && MAIL_ENABLED) notify_object($r['email'], $r['name'], $r['title'], $line);
}
// сданный объект остаётся на 100 %; письмо отправляется, только если $notify
function obj_move($objId, $sid, $stages, $notify = true) {
    $title = ''; foreach ($stages as $s) if ((int)$s['id'] === (int)$sid) $title = $s['title'];
    $prog = obj_progress($sid, $stages);
    db_exec("UPDATE objects SET current_stage_id = ?, progress = IF(status = 'done', 100, ?), status = IF(status = 'design', 'building', status) WHERE id = ?", array($sid, $prog, $objId));
    if ($notify && db_val("SELECT status FROM objects WHERE id = ?", array($objId)) !== 'done') obj_notify($objId, 'Начат этап «' . $title . '», готовность ' . $prog . '%.');
}
function obj_progress($stageId, $stages) { $n = count($stages); foreach ($stages as $i => $s) if ((int)$s['id'] === (int)$stageId) return (int)floor($i / max(1, $n) * 100); return 0; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adm_post_guard();
    $do = post('do');
    if ($do === 'save') {
        foreach (array_keys($def) as $k) $v[$k] = post($k, '');
        if ($v['code'] === '' || mb_strlen($v['code']) > 30) $err['code'] = 'Укажите код объекта (до 30 символов)';
        elseif (db_val('SELECT id FROM objects WHERE code = ? AND id <> ?', array($v['code'], $id))) $err['code'] = 'Такой код уже есть';
        if (!$v['user_id'] || !db_val("SELECT id FROM users WHERE id = ? AND role = 'client'", array((int)$v['user_id']))) $err['user_id'] = 'Выберите клиента';
        if ($v['title'] === '') $err['title'] = 'Укажите название';
        if (!isset(object_statuses()[$v['status']])) $v['status'] = 'design';
        if ($v['house_id'] !== '' && !isset($houseOpts[$v['house_id']])) $err['house_id'] = 'Такого проекта нет';
        if ($v['current_stage_id'] !== '' && !isset($stageOpts[$v['current_stage_id']])) $err['current_stage_id'] = 'Такого этапа нет';
        if ($v['progress'] !== '' && (!ctype_digit($v['progress']) || (int)$v['progress'] > 100)) $err['progress'] = 'Число от 0 до 100';
        foreach (array('started_at', 'planned_end') as $dk) if ($v[$dk] !== '' && !(preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v[$dk], $dm) && checkdate((int)$dm[2], (int)$dm[3], (int)$dm[1]))) $err[$dk] = 'Дата в формате ГГГГ-ММ-ДД';
        if (!isset($err['started_at']) && !isset($err['planned_end']) && $v['started_at'] !== '' && $v['planned_end'] !== '' && $v['planned_end'] < $v['started_at']) $err['planned_end'] = 'Сдача раньше начала работ';
        if (!$err) {
            $stage = $v['current_stage_id'] !== '' ? (int)$v['current_stage_id'] : null;
            $stageMoved = $o && $stage && (int)$o['current_stage_id'] !== $stage;
            // этап сменили, а готовность не трогали: считаем по этапу, а не оставляем старую
            if ($stageMoved && (string)$v['progress'] === (string)$o['progress']) $v['progress'] = '';
            $prog = $v['progress'] !== '' ? (int)$v['progress'] : ($v['status'] === 'done' ? 100 : ($stage ? obj_progress($stage, $stages) : 0));
            if ($v['status'] === 'done') $prog = 100;
            $par = array($v['code'], (int)$v['user_id'], $v['house_id'] !== '' ? $v['house_id'] : null, $v['title'], $v['address'] ?: null, $v['contract_no'] ?: null, $v['status'], $stage, $prog, $v['started_at'] ?: null, $v['planned_end'] ?: null);
            if ($o) { $par[] = $id; db_exec('UPDATE objects SET code=?, user_id=?, house_id=?, title=?, address=?, contract_no=?, status=?, current_stage_id=?, progress=?, started_at=?, planned_end=? WHERE id=?', $par); audit('object_edit', 'object', $id); if ($o['status'] !== 'done' && $v['status'] === 'done') obj_notify($id, 'Ваш дом сдан. Поздравляем!'); elseif ($stageMoved && $v['status'] !== 'done') obj_notify($id, 'Начат этап «' . $stageOpts[$stage] . '», готовность ' . $prog . '%.'); adm_back('object.php?id=' . $id, 'ok', 'Сохранено' . ($stageMoved ? '. Клиент увидит новый этап в кабинете' : '')); }
            $nid = db_insert('INSERT INTO objects (code, user_id, house_id, title, address, contract_no, status, current_stage_id, progress, started_at, planned_end, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?, NOW())', $par);
            audit('object_create', 'object', $nid); adm_back('object.php?id=' . $nid, 'ok', 'Объект создан. Клиент видит его в личном кабинете.');
        }
    } elseif ($o && $do === 'update_add') {
        $text = post('text'); $sid = post('stage_id') !== '' ? post_int('stage_id') : null;
        if ($text === '' || mb_strlen($text) > 2000) adm_back('object.php?id=' . $id, 'err', 'Напишите текст новости до 2000 символов');
        list($photo, $perr) = upload_image('photo', 'objects');
        if ($sid && !isset($stageOpts[$sid])) $sid = null;
        if ($perr) adm_back('object.php?id=' . $id, 'err', $perr);
        db_insert('INSERT INTO object_updates (object_id, stage_id, text, photo, is_visible, created_at) VALUES (?, ?, ?, ?, 1, NOW())', array($id, $sid, $text, $photo));
        $moveStage = post('set_stage') && $sid && $o['status'] !== 'done' && (int)$o['current_stage_id'] !== $sid;
        if ($moveStage) obj_move($id, $sid, $stages, false);
        if (post('notify')) obj_notify($id, $text);
        audit('object_update', 'object', $id);
        adm_back('object.php?id=' . $id, 'ok', 'Новость добавлена' . ($moveStage ? ', этап объекта обновлён' : ''));
    } elseif ($o && $do === 'quick_progress') {
        $ret = 'object.php?id=' . $id;
        $contextId = post_int('context_id');
        if (post('context') === 'client' && $contextId === (int)$o['user_id']) {
            $ret = 'client.php?id=' . $contextId . '#construction';
        } elseif (post('context') === 'lead' && db_val('SELECT id FROM leads WHERE id = ? AND user_id = ?', array($contextId, $o['user_id']))) {
            $ret = 'lead.php?id=' . $contextId . '#construction';
        }
        $stageInput = post('stage_id');
        $progressInput = post('progress');
        if ($stageInput !== '' && (!ctype_digit($stageInput) || !isset($stageOpts[(int)$stageInput]))) {
            adm_back($ret, 'err', 'Выберите этап из списка');
        }
        if ($progressInput !== '' && (!ctype_digit($progressInput) || (int)$progressInput > 100)) {
            adm_back($ret, 'err', 'Укажите готовность целым числом от 0 до 100');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $current = db_row('SELECT user_id, status, current_stage_id, progress FROM objects WHERE id = ? FOR UPDATE', array($id));
            if (!$current || (int)$current['user_id'] !== (int)$o['user_id'] || $current['status'] === 'done') {
                $pdo->rollBack();
                adm_back($ret, 'err', 'Объект изменился или уже сдан. Обновите страницу.');
            }
            $stage = $stageInput === '' ? $current['current_stage_id'] : (int)$stageInput;
            $stageMoved = (int)$stage !== (int)$current['current_stage_id'];
            $progress = $progressInput === ''
                ? ($stageMoved ? obj_progress($stage, $stages) : (int)$current['progress'])
                : (int)$progressInput;
            if (!$stageMoved && $progress === (int)$current['progress']) {
                $pdo->rollBack();
                adm_back($ret, 'info', 'Этап и готовность уже актуальны');
            }
            $status = $current['status'] === 'design' && $stageMoved ? 'building' : $current['status'];
            db_exec('UPDATE objects SET current_stage_id = ?, progress = ?, status = ? WHERE id = ?', array($stage, $progress, $status, $id));
            $line = $stageMoved ? 'Текущий этап: «' . $stageOpts[$stage] . '». ' : '';
            $line .= 'Готовность: ' . $progress . '%.';
            db_insert('INSERT INTO object_updates (object_id, stage_id, text, photo, is_visible, created_at) VALUES (?, ?, ?, NULL, 1, NOW())', array($id, $stage, $line));
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        audit('object_progress', 'object', $id, $line);
        if ($stageMoved) obj_notify($id, $line);
        adm_back($ret, 'ok', 'Ход работ обновлён. Клиент увидит изменения в кабинете.');
    } elseif ($o && $do === 'update_toggle') {
        $uid = post_int('uid');
        $changed = db_exec('UPDATE object_updates SET is_visible = 1 - is_visible WHERE id = ? AND object_id = ?', array($uid, $id));
        if (!$changed) adm_back('object.php?id=' . $id . '#updates', 'err', 'Новость не найдена');
        $visible = db_val('SELECT is_visible FROM object_updates WHERE id = ? AND object_id = ?', array($uid, $id));
        adm_back('object.php?id=' . $id . '#updates', 'ok', $visible ? 'Новость снова видна клиенту' : 'Новость скрыта от клиента');
    } elseif ($o && $do === 'update_delete') {
        db_exec('DELETE FROM object_updates WHERE id = ? AND object_id = ?', array(post_int('uid'), $id)); adm_back('object.php?id=' . $id, 'ok', 'Новость удалена');
    } elseif ($o && $do === 'delete') {
        db_exec('DELETE FROM objects WHERE id = ?', array($id)); audit('object_delete', 'object', $id, $o['code']); adm_back('objects.php', 'ok', 'Объект удалён');
    }
}
adm_head($o ? 'Объект ' . $o['code'] : 'Новый объект', 'objects');
?>
<p><a href="objects.php">← К объектам</a><?= $o ? ' · <a href="client.php?id=' . (int)$o['user_id'] . '">клиент</a>' : '' ?></p>
<section class="adm-card">
    <h2>Карточка объекта</h2>
    <form class="adm-form" method="post">
        <?= csrf_field() ?><input type="hidden" name="do" value="save">
        <div class="adm-grid">
            <?= fld('code', 'Код объекта', $v['code'], array('req' => 1, 'err' => $err)) ?>
            <?= fld('user_id', 'Клиент', $v['user_id'], array('type' => 'select', 'opts' => $clientOpts, 'err' => $err)) ?>
            <?= fld('house_id', 'Проект дома', $v['house_id'], array('type' => 'select', 'opts' => $houseOpts, 'err' => $err)) ?>
            <?= fld('title', 'Название для клиента', $v['title'], array('req' => 1, 'err' => $err, 'hint' => 'Например: «Дом СЭРГЭ 120, пос. Хатассы»')) ?>
            <?= fld('address', 'Адрес участка', $v['address']) ?>
            <?= fld('contract_no', 'Номер договора', $v['contract_no']) ?>
            <?= fld('status', 'Статус', $v['status'], array('type' => 'select', 'opts' => object_statuses())) ?>
            <?= fld('current_stage_id', 'Текущий этап', $v['current_stage_id'], array('type' => 'select', 'opts' => $stageOpts, 'err' => $err)) ?>
            <?= fld('progress', 'Готовность, %', $v['progress'], array('type' => 'number', 'min' => 0, 'max' => 100, 'err' => $err, 'hint' => 'Пусто — посчитается по этапу')) ?>
            <?= fld('started_at', 'Начало работ', $v['started_at'], array('type' => 'date', 'err' => $err)) ?>
            <?= fld('planned_end', 'Плановая сдача', $v['planned_end'], array('type' => 'date', 'err' => $err)) ?>
        </div>
        <div class="adm-actions"><button class="knopka knopka--cher" type="submit"><?= $o ? 'Сохранить' : 'Создать объект' ?></button></div>
    </form>
</section>
<?php if ($o): $ups = db_all('SELECT u.*, s.title AS st FROM object_updates u LEFT JOIN stages s ON s.id = u.stage_id WHERE u.object_id = ? ORDER BY u.created_at DESC, u.id DESC', array($id)); ?>
<section class="adm-card" id="updates">
    <h2>Новости объекта (видны клиенту)</h2>
    <form class="adm-form" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?><input type="hidden" name="do" value="update_add">
        <?= fld('text', 'Что произошло', '', array('type' => 'textarea', 'rows' => 3, 'req' => 1, 'maxlength' => 2000, 'placeholder' => 'Например: Залиты сваи под первый этаж')) ?>
        <div class="adm-grid">
            <?= fld('stage_id', 'Этап', $o['current_stage_id'], array('type' => 'select', 'opts' => $stageOpts)) ?>
            <div class="pole"><label for="photo">Фото (JPG, PNG, WebP до 5 МБ)</label><input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp"></div>
        </div>
        <?php if ($o['status'] !== 'done'): ?><?= chk('set_stage', 'Сделать выбранный этап текущим и пересчитать готовность', 0) ?><?php endif; ?>
        <?php if (MAIL_ENABLED): ?><?= chk('notify', 'Отправить клиенту письмом', 0) ?><?php endif; ?>
        <div class="adm-actions"><button class="knopka knopka--derevo" type="submit">Опубликовать</button></div>
    </form>
    <?php if ($ups): ?>
    <ul class="adm-records">
        <?php foreach ($ups as $up): ?>
        <li class="adm-record">
            <div class="adm-record__meta">
                <span class="melko-t"><?= h(dt_ru($up['created_at'])) ?></span>
                <?php if ($up['st']): ?><span class="melko-t"><?= h($up['st']) ?></span><?php endif; ?>
                <?php if (!$up['is_visible']): ?><span class="st">Скрыта</span><?php endif; ?>
            </div>
            <p><?= nl2br(h($up['text'])) ?></p>
            <div class="adm-actions">
                <?php if ($up['photo']): ?><a class="ssylka" href="../<?= h($up['photo']) ?>" target="_blank" rel="noopener">Открыть фото</a><?php endif; ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="do" value="update_toggle">
                    <input type="hidden" name="uid" value="<?= (int)$up['id'] ?>">
                    <button class="knopka knopka--ramka" type="submit"><?= $up['is_visible'] ? 'Скрыть' : 'Показать' ?></button>
                </form>
                <form method="post" data-confirm="Удалить новость?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="do" value="update_delete">
                    <input type="hidden" name="uid" value="<?= (int)$up['id'] ?>">
                    <button class="knopka knopka--ramka adm-danger" type="submit">Удалить</button>
                </form>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>
<form method="post" data-confirm="Удалить объект вместе с новостями?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><button class="knopka knopka--ramka adm-danger" type="submit">Удалить объект</button></form>
<?php endif; adm_foot();
