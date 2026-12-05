<?php

return [
    'mail_enabled' => (bool) env('SHOP_MAIL_ENABLED', false),
    'require_email_verification' => (bool) env('SHOP_REQUIRE_EMAIL_VERIFICATION', false),
    'currency' => 'USD',
    'owner_email' => env('SHOP_OWNER_EMAIL'),
    'owner_name' => env('SHOP_OWNER_NAME', 'Administrador de tienda'),
    'owner_password' => env('SHOP_OWNER_PASSWORD'),
];
