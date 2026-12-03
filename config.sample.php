<?php
// Copy this file to config.php and edit it. Values in config.php override these defaults.
// Business details (phone, address, payment, shipping prices…) are edited in the admin panel, not here.
return [
    // SQLite database file. Best kept outside the public web root on production hosts.
    'db_path'   => __DIR__ . '/data/karnik.sqlite',

    // Public address of the site, without trailing slash, e.g. 'https://karnik.ir'.
    // Used for payment callbacks and the sitemap. Auto-detected when empty.
    'base_url'  => '',

    // If set, creating the first admin password at /admin requires this key.
    'setup_key' => '',

    // Load sample products on first run so the store is not empty. Delete them from the admin panel later.
    'demo_data' => true,

    'debug'     => false,
];
