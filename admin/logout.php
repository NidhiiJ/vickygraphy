<?php
require __DIR__ . '/_layout.php';

// Only the button in the menu logs out, so that a link from elsewhere cannot
if (!form_ok()) redirect('/admin/');
log_out();
redirect('/admin/login');
