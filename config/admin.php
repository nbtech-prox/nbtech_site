<?php

return [
    'name' => env('ADMIN_NAME', 'Admin NBTech'),
    'email' => env('ADMIN_EMAIL', 'nuno.batista@nbtech.pt'),
    'password' => env('ADMIN_PASSWORD'),
    'force_reset_password' => (bool) env('ADMIN_FORCE_RESET_PASSWORD', false),
];
