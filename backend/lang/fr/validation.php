<?php

declare(strict_types=1);

return [
    'required' => 'Le champ « :attribute » est obligatoire.',
    'string' => 'Le champ « :attribute » est invalide.',
    'uuid' => 'Le champ « :attribute » est invalide.',
    'array' => 'Le champ « :attribute » est invalide.',
    'list' => 'Le champ « :attribute » est invalide.',
    'integer' => 'Le champ « :attribute » doit être un nombre entier.',
    'numeric' => 'Le champ « :attribute » doit être un nombre.',
    'date' => 'Le champ « :attribute » doit être une date valide.',
    'date_format' => 'Le champ « :attribute » doit être une date valide.',
    'after' => 'Le champ « :attribute » doit être une date valide.',
    'before' => 'Le champ « :attribute » doit être une date valide.',
    'in' => 'Le champ « :attribute » est invalide.',
    'distinct' => 'Le champ « :attribute » est en double.',
    'required_with' => 'Le champ « :attribute » est obligatoire.',
    'required_without' => 'Le champ « :attribute » est obligatoire.',
    'prohibits' => 'Le champ « :attribute » ne peut pas être envoyé avec « :other ».',
    'required_if' => 'Le champ « :attribute » est obligatoire.',
    'between' => ['numeric' => 'Le champ « :attribute » est hors limites.'],
    'different' => 'Le champ « :attribute » doit être différent de « :other ».',
    'min' => ['string' => 'Le champ « :attribute » doit contenir au moins :min caractères.', 'numeric' => 'Le champ « :attribute » est trop petit.', 'array' => 'Le champ « :attribute » est trop petit.'],
    'max' => ['string' => 'Le champ « :attribute » est trop long.', 'numeric' => 'Le champ « :attribute » est trop grand.', 'array' => 'Le champ « :attribute » contient trop d’éléments.'],
    'regex' => 'Le champ « :attribute » est invalide.',
    'attributes' => [
        'phone' => 'numéro de téléphone',
        'password' => 'mot de passe',
        'current_password' => 'mot de passe actuel',
        'device_uuid' => "identifiant de l'appareil",
        'tenant_code' => "code de l'entreprise",
        'app_version' => "version de l'application",
    ],
];
