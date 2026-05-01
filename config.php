<?php
declare(strict_types=1);

return [
    'site_name' => 'HelpMe',
    'currency' => 'TND',

    // Database (MySQL / MariaDB via phpMyAdmin)
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'helpme_db',
    'db_user' => 'root',
    'db_pass' => '',
    'db_charset' => 'utf8mb4',

    // Mistral API
    'mistral_api_key' => 'OPUjG1POzes9YyvNCjP3ZpEiBk7UyH4T',
    'mistral_model' => 'mistral-small-latest',
    'mistral_api_url' => 'https://api.mistral.ai/v1/chat/completions',

    'timezone' => 'Africa/Tunis',
];
