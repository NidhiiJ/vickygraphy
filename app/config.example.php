<?php
/**
 * Copy this file to "vickygraphy-config.php" in the folder ABOVE public_html
 * and fill it in. It must never be committed or placed inside public_html.
 */
return [
    'db_host' => '127.0.0.1',
    'db_name' => '',
    'db_user' => '',
    'db_pass' => '',

    // A long random string, typed once at /admin/?p=setup to create the first
    // login. Setup closes itself as soon as one login exists.
    'setup_key' => '',
];
