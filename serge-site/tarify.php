<?php
require_once __DIR__ . '/includes/functions.php';
$active = '';
$page_title = 'Тарифы и услуги — СЭРГЭ';
$page_desc = 'Бесплатный расчёт строительства, кабинет клиента и услуги специалистов в Якутии.';
$crumbs = array(array('Главная', 'index.php'), array('Тарифы', 'tarify.php'));
require __DIR__ . '/includes/header.php';
?>
<main class="stranica">
    <div class="vnutri">
        <h1 class="zag-stranicy">Тарифы и услуги</h1>
        <div class="tarify poyavlenie">
            <section class="princip">
                <h2 class="h3">Бесплатно для всех</h2>
                <ul class="tarif__spisok">
                    <li>Каталог проектов и журнал</li>
                    <li>Калькулятор предварительной стоимости</li>
                    <li>Заявка на расчёт и первичная консультация</li>
                </ul>
            </section>
            <section class="princip">
                <h2 class="h3">Включено по договору строительства</h2>
                <ul class="tarif__spisok">
                    <li>Статус заявки и объекта в личном кабинете</li>
                    <li>Текущий этап, готовность и фотоотчёты со стройки</li>
                    <li>Связь с менеджером по вашему объекту</li>
                </ul>
            </section>
        </div>

        <h2 class="h2--malenkij cab-zag">Услуги специалистов</h2>
        <div class="tarify tarify--services poyavlenie">
            <section class="princip">
                <h3>Независимая проверка сметы</h3>
                <p>Письменный разбор объёмов, расценок и пропущенных работ. Фиксированная цена после просмотра документов.</p>
            </section>
            <section class="princip">
                <h3>Независимый технадзор</h3>
                <p>Разовый выезд инженера или серия проверок по этапам. После выезда вы получите отчёт с фотографиями и замечаниями.</p>
            </section>
            <section class="princip">
                <h3>Изыскания и проект фундамента</h3>
                <p>Геология участка и проект фундамента для конкретного дома с учётом условий вечной мерзлоты. Состав работ согласуем до начала проектирования.</p>
            </section>
        </div>
        <p class="seryj">Каждую услугу можно обсудить отдельно. Менеджер уточнит задачу, состав работ, срок и стоимость.</p>
        <?php if (ACCOUNTS_ENABLED): ?>
        <div class="knopki"><a class="knopka knopka--cher" href="zayavka.php?topic=service">Оставить заявку на услугу</a><a class="knopka knopka--ramka" href="calculator.php">Рассчитать стоимость дома</a></div>
        <?php else: ?>
        <div class="knopki"><a class="knopka knopka--cher" href="company.php">Контакты</a><a class="knopka knopka--ramka" href="calculator.php">Рассчитать стоимость дома</a></div>
        <?php endif; ?>
        <p class="melko tarif__note"><a class="ssylka" href="partners.php">Строительным компаниям и партнёрам</a></p>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
