<?php
require_once dirname(__DIR__) . '/_shared.php';

$eyebrow = fishka_block_attr($attributes, 'eyebrow', 'Вперше у клубі?');
$title = fishka_block_attr($attributes, 'title', 'Все простіше, ніж здається');
$text = fishka_block_attr($attributes, 'text', 'Не треба мати свою компанію чи знати правила. Якщо для конкретної події потрібен запис — ми прямо це вкажемо.');

$steps = $attributes['steps'] ?? [
    ['number' => '01', 'title' => 'Обираєш формат', 'text' => 'Подію з розкладу або просто відкриту ігротеку.', 'accent' => false],
    ['number' => '02', 'title' => 'Записуєшся', 'text' => 'Тільки якщо для цієї події потрібна реєстрація.', 'accent' => false],
    ['number' => '03', 'title' => 'Приходиш', 'text' => 'Самостійно або з компанією — обидва варіанти нормальні.', 'accent' => true],
    ['number' => '04', 'title' => 'Граємо', 'text' => 'Допоможемо підібрати гру та розібратися з правилами.', 'accent' => false],
];

$wrapper = fishka_block_wrapper_attributes($attributes, 'home-newcomers');
?>
<section <?= $wrapper; ?>>
    <div class="container">
        <div class="section-heading">
            <div>
                <p class="eyebrow"><?= esc_html($eyebrow); ?></p>
                <h2><?= esc_html($title); ?></h2>
            </div>
            <p class="section-heading__text"><?= esc_html($text); ?></p>
        </div>
        <ol class="steps-grid">
            <?php foreach ($steps as $step) : ?>
                <li class="step-card<?= !empty($step['accent']) ? ' step-card--accent' : ''; ?>">
                    <span class="step-card__number"><?= esc_html($step['number']); ?></span>
                    <h3><?= esc_html($step['title']); ?></h3>
                    <p><?= esc_html($step['text']); ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
