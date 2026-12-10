<?php get_header(); ?>

<section class="singular container">
    <div class="singular-content">
        <h1 class="singular-content__title title-xl">
            <?= get_the_title(); ?>
        </h1>
        <?php the_content(); ?>
    </div>
</section>

<?php get_footer(); ?>