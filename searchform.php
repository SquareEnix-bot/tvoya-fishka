<form role="search" method="get" class="search-form" action="<?= esc_url(home_url('/')); ?>">
    <label for="search-input" class="visually-hidden"><?= esc_html__('Search fishka', 'fishka'); ?></label>
    <input type="search" class="search-form__input" id="search-input"
           placeholder="<?= esc_attr__('Search..', 'fishka'); ?>"
           required value="<?= esc_attr(get_search_query()); ?>" name="s"/>
    <button type="submit" class="search-form__submit" aria-label="<?= esc_attr__('Search', 'fishka'); ?>">
        <svg width="15" height="15">
            <use xlink:href="<?= getSvgSpriteUrl() ?>#search"/>
        </svg>
    </button>
</form>
