<?php
add_action('tgmpa_register', 'nextG_register_required_plugins');

function nextG_register_required_plugins()
{

    $plugins = array(

        array(
            'name'      => 'WebP Converter for Media',
            'slug'      => 'webp-converter-for-media',
            'required'  => false,
        ),
        array(
            'name'      => 'Autoptimize',
            'slug'      => 'autoptimize',
            'required'  => false,
        ),
        array(
            'name'      => 'Password Protected',
            'slug'      => 'password-protected',
            'required'  => false,
        ),
        array(
            'name'      => 'Regenerate Thumbnails',
            'slug'      => 'regenerate-thumbnails',
            'required'  => false,
        ),
        array(
            'name'      => 'Yoast Duplicate Post',
            'slug'      => 'duplicate-post',
            'required'  => false,
        ),
    );

    $config = array(
        'id'           => 'nextG',                 // Unique ID for hashing notices for multiple instances of TGMPA.
        'default_path' => '',                      // Default absolute path to bundled plugins.
        'menu'         => 'tgmpa-install-plugins', // Menu slug.
        'parent_slug'  => 'plugins.php',            // Parent menu slug.
        'capability'   => 'edit_theme_options',    // Capability needed to view plugin install page, should be a capability associated with the parent menu used.
        'has_notices'  => true,                    // Show admin notices or not.
        'dismissable'  => true,                    // If false, a user cannot dismiss the nag message.
        'dismiss_msg'  => '',                      // If 'dismissable' is false, this message will be output at top of nag.
        'is_automatic' => false,                   // Automatically activate plugins after installation or not.
        'message'      => '',                      // Message to output right before the plugins table.
    );

    tgmpa($plugins, $config);
}
