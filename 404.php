<?php

get_header();
?>

<section class="error-404 container">
    <h1 class="error-404__title title-xl"><?= esc_html__('Page not found', 'fishka'); ?></h1>
    <p class="error-404__text">
        <?= esc_html__('The page you are looking for does not exist or has been moved.', 'fishka'); ?>
    </p>
    <a class="error-404__link btn btn--green" href="<?= esc_url(home_url('/')); ?>">
        <?= esc_html__('Back to home', 'fishka'); ?>
    </a>
</section>

<?php
get_footer();
