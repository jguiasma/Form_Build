<?php

$allowedSlugs = array_filter(
    array_map('trim', explode(',', env('FORM_TYPES', 'public')))
);

return [
    'allowed_slugs' => $allowedSlugs,

    'types' => [
        'public' => [
            'label' => 'Public',
            'description' => 'Anyone with the link can open and submit the form.',
        ],

        'login_only' => [
            'label' => 'Login Only',
            'description' => 'The user must log in before filling and submitting the form.',
        ],

        'require_biometrics_and_signup' => [
            'label' => 'Login + Face ID',
            'description' => 'The user must create an account or log in, then pass biometric verification.',
        ],
    ],
];
