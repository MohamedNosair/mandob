<?php

declare(strict_types=1);

return [
    'line_total' => "Le total d'une ligne est incorrect.",
    'total' => 'Le total de la facture ne correspond pas à la somme des produits.',
    'paid_cash' => 'Une facture au comptant doit être payée en totalité.',
    'paid_deferred' => 'Une facture différée ne peut pas comporter de montant payé.',
    'installments_sum' => "L'acompte et les échéances ne correspondent pas au total.",
    'installments_not_allowed' => 'Les échéances sont réservées aux factures échelonnées.',
    'device_number' => "Le numéro de facture n'appartient pas à ce téléphone.",
    'already_used' => 'Ce numéro de facture est déjà utilisé.',
    'customer' => 'Client introuvable.',
    'area' => 'Zone introuvable.',
    'product' => 'Un produit est introuvable.',
    'assignment' => 'Dotation introuvable ou attribuée à un autre vendeur.',
    'active_collector' => 'Choisissez un vendeur actif.',
    'nothing_to_move' => 'Ce vendeur n\'a aucune facture à encaisser.',
    'changed' => "La facture vient d'être modifiée. Rouvrez-la pour voir la dernière version.",
    'nothing_changed' => "Rien n'a changé dans la facture.",
    'too_large' => 'Le total de la facture dépasse la limite.',
    'beyond_custody' => "La quantité dépasse ce que le vendeur détient de :name. Corrigez d'abord la dotation.",
];
