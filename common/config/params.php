<?php
return [
    'adminEmail'                    => 'no-reply@brickatlas.shop',
    'supportEmail'                  => 'no-reply@brickatlas.shop',
    'senderEmail'                   => 'no-reply@brickatlas.shop',
    // health/check alerts and PHP error mails go here; empty = off. Set in params-local.php.
    'alerts.email'                  => '',
    'alerts.mailErrors'             => true,
    // Contact form notifications; empty = alerts.email. Messages are stored either way.
    'contact.notifyEmail'           => '',
    'senderName'                    => 'BricksAtlas',
    'user.passwordResetTokenExpire' => 3600,
    'user.verificationTokenExpire'  => 86400,
    'user.passwordMinLength'        => 12,
    'brickset.username'             => '',
    'brickset.password'             => '',
    'brickset.apiKey'               => '',
    // brickset/push from another machine: same 32+ character token on both sides; empty = off.
    'brickset.pushToken'            => '',
    'brickset.pushUrl'              => 'https://brickatlas.shop',
    'rebrickable.apiKey'            => '',
    'aliexpress.apiBaseUrl'         => 'https://api-sg.aliexpress.com/sync',
    'aliexpress.appKey'             => '',
    'aliexpress.appSecret'          => '',
    'aliexpress.trackingId'         => '',
    'aliexpress.targetCurrency'     => 'USD',
    'aliexpress.targetLanguage'     => 'EN',
    'aliexpress.shipToCountry'      => 'US',
    'frontend.baseUrl'              => '',
    'backend.baseUrl'               => '',
    'schema.organization.name'      => '',
    'schema.organization.url'       => '',
    'schema.organization.logo'      => '',
];
