<?php
// TGM
require get_template_directory() . '/functions/tgm/class-tgm-plugin-activation.php';
require get_template_directory() . '/functions/tgm/tgm-configuration.php';

// Helpers
require get_template_directory() . '/functions/helpers/env.php';
require get_template_directory() . '/functions/helpers/utils.php';
require get_template_directory() . '/functions/helpers/wp.php';
require get_template_directory() . '/functions/helpers/transliterate.php';

// Core
require get_template_directory() . '/functions/core/setup.php';
require get_template_directory() . '/functions/core/menu.php';
require get_template_directory() . '/functions/core/cleanups.php';
require get_template_directory() . '/functions/core/admin.php';
require get_template_directory() . '/functions/core/blocks.php';
require get_template_directory() . '/functions/assets.php';

// Events CPT + schedule API (theme-packaged)
require get_template_directory() . '/functions/events/bootstrap.php';

// Table booking + Telegram bot (theme-packaged)
require get_template_directory() . '/functions/booking/bootstrap.php';

