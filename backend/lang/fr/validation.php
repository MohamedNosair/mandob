<?php

declare(strict_types=1);

return [
    'required' => 'Le champ « :attribute » est obligatoire.',
    'string' => 'Le champ « :attribute » est invalide.',
    'uuid' => 'Le champ « :attribute » est invalide.',
    'max' => ['string' => 'Le champ « :attribute » est trop long.'],
    'regex' => 'Le champ « :attribute » est invalide.',
    'attributes' => [
        'phone' => 'numéro de téléphone',
        'password' => 'mot de passe',
        'device_uuid' => "identifiant de l'appareil",
        'tenant_code' => "code de l'entreprise",
        'app_version' => "version de l'application",
    ],
];
