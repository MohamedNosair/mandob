<?php

declare(strict_types=1);

return [
    'required' => 'لازم تكتب :attribute.',
    'string' => ':attribute مش صحيح.',
    'uuid' => ':attribute مش صحيح.',
    'array' => ':attribute مش صحيح.',
    'list' => ':attribute مش صحيح.',
    'integer' => ':attribute لازم يكون رقم صحيح.',
    'numeric' => ':attribute لازم يكون رقم.',
    'date' => ':attribute مش تاريخ صحيح.',
    'date_format' => ':attribute مش تاريخ صحيح.',
    'after' => ':attribute مش تاريخ صحيح.',
    'before' => ':attribute مش تاريخ صحيح.',
    'in' => ':attribute مش من الاختيارات المتاحة.',
    'distinct' => ':attribute متكرر.',
    'required_with' => 'لازم تكتب :attribute.',
    'required_without' => 'لازم تكتب :attribute.',
    'prohibits' => 'مينفعش يتبعت مع :other.',
    'required_if' => 'لازم تكتب :attribute.',
    'between' => ['numeric' => ':attribute بره الحدود المسموحة.'],
    'different' => ':attribute لازم يكون مختلف عن :other.',
    'min' => ['string' => ':attribute لازم يكون :min حروف أو أرقام على الأقل.', 'numeric' => ':attribute أقل من المسموح.', 'array' => ':attribute أقل من المسموح.'],
    'max' => ['string' => ':attribute أطول من المسموح.', 'numeric' => ':attribute أكبر من المسموح.', 'array' => ':attribute أكتر من المسموح.'],
    'regex' => ':attribute مش صحيح.',
    'attributes' => [
        'phone' => 'رقم التليفون',
        'password' => 'الباسورد',
        'current_password' => 'الباسورد الحالي',
        'device_uuid' => 'رقم الجهاز',
        'tenant_code' => 'كود الشركة',
        'app_version' => 'نسخة التطبيق',
    ],
];
