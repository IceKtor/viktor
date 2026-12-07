<?php
require_once __DIR__ . '/includes/functions.php';
$active = '';
$page_title = 'Строительным компаниям и партнёрам — СЭРГЭ';
$page_desc = 'Варианты сотрудничества со строительной платформой СЭРГЭ.';
$crumbs = array(array('Главная', 'index.php'), array('Тарифы', 'tarify.php'), array('Партнёрам', 'partners.php'));
require __DIR__ . '/includes/header.php';
?>
<main class="stranica">
    <div class="vnutri">
        <h1 class="zag-stranicy">Строительным компаниям и партнёрам</h1>
        <div class="tarify poyavlenie">
            <section class="princip">
                <h2 class="h3">Строительным компаниям</h2>
                <p>Размещение и продвижение проектов в каталоге, заявки от клиентов с предварительным расчётом бюджета.</p>
            </section>
            <section class="princip">
                <h2 class="h3">Партнёрам</h2>
                <p>Сотрудничество с банками, страховыми компаниями и поставщиками материалов. Условия и комиссии обсуждаются отдельно.</p>
            </section>
        </div>
        <div class="knopki"><a class="knopka knopka--cher" href="company.php">Связаться с нами</a></div>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
