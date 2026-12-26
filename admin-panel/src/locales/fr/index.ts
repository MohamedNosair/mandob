import type ar from '../ar'

const fr: typeof ar = {
  language: { switchTo: 'التبديل إلى العربية' },
  nav: { label: 'Navigation principale', custody: 'Dotation', sellers: 'Vendeurs', products: 'Produits', customers: 'Clients', areas: 'Zones' },
  common: {
    save: 'Enregistrer', saving: 'Enregistrement…', cancel: 'Annuler', close: 'Fermer', retry: 'Réessayer', loading: 'Chargement…', noMatch: 'Aucun résultat. Essayez un autre mot.',
    pages: 'Pages', previous: 'Précédent', next: 'Suivant', pageOf: 'Page {page} sur {count}',
  },
  password: { show: 'Afficher le mot de passe', hide: 'Masquer le mot de passe' },
  errors: {
    network: 'Serveur injoignable. Vérifiez votre connexion et réessayez.',
    tooManyAttempts: 'Trop de tentatives. Attendez une minute et réessayez.',
    sessionExpired: 'Votre session a expiré. Reconnectez-vous pour continuer.',
    forbidden: "Votre compte n'est pas autorisé à faire cela.",
    gone: 'Introuvable. Actualisez la page et réessayez.',
    unexpected: 'Un problème est survenu. Réessayez dans un instant.',
    number: 'Saisissez un nombre valide, par exemple 12 ou 12,5.',
  },
  login: {
    title: 'Administration Mandoob', hint: "Connectez-vous avec un compte administrateur. Les vendeurs utilisent uniquement l'application mobile.",
    phone: 'Numéro de téléphone', password: 'Mot de passe', tenantCode: "Code de l'entreprise", submit: 'Se connecter',
  },
  account: {
    title: 'Mon compte', open: 'Mon compte : {name}', changePassword: 'Changer le mot de passe', currentPassword: 'Mot de passe actuel', newPassword: 'Nouveau mot de passe', savePassword: 'Enregistrer',
    passwordChanged: 'Mot de passe changé. Vos autres sessions ont été déconnectées.', logOut: 'Se déconnecter',
  },
  custody: {
    title: 'Dotation des vendeurs', day: 'Jour', waiting: 'En attente', handed: 'Remises', hand: 'Remettre',
    syncedOnly: 'Les ventes affichées sont celles reçues à la dernière synchronisation du vendeur.',
    noSellers: "Aucun vendeur actif. Ajoutez d'abord un vendeur.", emptyDay: 'Aucune dotation ce jour-là.', noProducts: "Aucun produit actif. Ajoutez d'abord un produit.",
    product: 'Produit', assigned: 'Reçu', sold: 'Vendu', left: 'Reste',
    handTo: 'Dotation de {name}', handHint: "Saisissez la quantité de chaque produit remis et laissez les autres vides. Comptez aussi la marchandise qu'il a déjà avec lui.",
    notes: 'Notes (facultatif)', chosen: 'Aucun produit choisi | {n} produit | {n} produits',
    review: 'Vérifier', confirm: 'Remettre la dotation', confirmHint: "Vérifiez bien les quantités. Le vendeur la recevra à la prochaine synchronisation.",
    settled: 'Clôturée', details: 'Détails', manage: 'Modifier ou clôturer', unsettled: 'Dotation du {date} non clôturée', returned: 'Rendu', short: 'Écart',
    changes: 'Modifications', correct: 'Modifier les quantités', correctFor: 'Modifier la dotation de {name}', correctHint: "Saisissez la quantité totale correcte, pas seulement l'ajout.",
    changed: 'Aucune modification | {n} modification | {n} modifications', correctConfirm: "La modification sera enregistrée à votre nom avec l'heure. Le vendeur la recevra à la prochaine synchronisation.", saveChanges: 'Enregistrer', fromTo: 'de {from} à {to}',
    settle: 'Clôturer', settleFor: 'Clôture de la dotation de {name}', syncFirst: "Demandez d'abord au vendeur de synchroniser, pour compter toutes ses factures.", neverSeen: "Connecté sur aucun téléphone pour l'instant.",
    goods: 'Marchandise rendue', shouldReturn: 'À rendre : {quantity}', missing: 'Manque {quantity}', extra: '{quantity} en trop',
    cashDue: 'Espèces à remettre', cashExpected: 'Espèces attendues', cashReceived: 'Espèces reçues', cashShort: 'Manque en caisse', cashOver: 'Excédent en caisse',
    settleConfirm: 'La dotation sera fermée et retirée du téléphone du vendeur. Cette action est définitive.',
  },
  sellers: {
    title: 'Vendeurs', add: 'Ajouter un vendeur', edit: 'Modifier', empty: 'Aucun vendeur. Ajoutez le premier.', gone: 'Ce vendeur est introuvable ou désactivé.',
    name: 'Nom', phone: 'Numéro de téléphone', phoneHint: "Il sert à se connecter à l'application.", password: 'Mot de passe', passwordHint: 'Au moins 6 caractères. Communiquez-le vous-même au vendeur.',
    device: 'Téléphone', lastSeen: 'Dernière connexion : {time}', noDevice: "Ne s'est encore connecté sur aucun téléphone.", revoked: 'Révoqué',
    stopped: 'Désactivé', stop: 'Désactiver', start: 'Réactiver',
    stopTitle: 'Désactiver {name} ?', stopHint: 'Ce compte ne pourra plus se connecter ni télécharger de données. Les factures encore sur son téléphone seront envoyées, et tout son travail est conservé.',
    startTitle: 'Réactiver {name} ?', startHint: 'Ce compte pourra se connecter et travailler comme avant.',
    reset: 'Changer le mot de passe', resetTitle: 'Nouveau mot de passe pour {name}', resetHint: 'Tous ses téléphones seront déconnectés. Il faudra se reconnecter avec internet et le nouveau mot de passe. Le travail non envoyé reste sur le téléphone.', newPassword: 'Nouveau mot de passe',
    revoke: 'Révoquer', revokeTitle: 'Révoquer le téléphone {device} ?', revokeHint: "À faire si le téléphone est perdu ou volé. Les factures et encaissements non envoyés seront perdus, et c'est définitif.",
  },
  products: {
    title: 'Produits et prix', add: 'Ajouter un produit', search: 'Nom ou code du produit', empty: 'Aucun produit. Ajoutez le premier.',
    name: 'Nom du produit', sku: 'Code', price: 'Prix', priceNote: 'Le vendeur reçoit le nouveau prix à la prochaine synchronisation. Les anciennes factures gardent le leur.',
    isActive: 'En vente', isActiveHint: 'Arrêté, il reste visible pour un vendeur qui en a encore.', stopped: 'Arrêté',
  },
  customers: {
    title: 'Clients', add: 'Ajouter un client', search: 'Nom, téléphone ou adresse', empty: 'Aucun client. Ajoutez le premier.',
    name: 'Nom du client', area: 'Zone', chooseArea: 'Choisir une zone', allAreas: 'Toutes les zones', phone: 'Téléphone (facultatif)', address: 'Adresse (facultatif)',
    onlyReview: 'Seulement à vérifier', needsReview: 'À vérifier', reviewHint: 'Un vendeur a ajouté ce client en tournée. Vérifiez ses informations puis enregistrez.',
    isActive: 'Client actif', isActiveHint: "Arrêté, il n'apparaît plus dans les nouvelles factures. Sa dette est conservée.", stopped: 'Arrêté',
  },
  areas: { title: 'Zones', hint: 'Chaque client appartient à une zone.', add: 'Ajouter une zone', name: 'Nom de la zone', empty: 'Aucune zone. Ajoutez la première.' },
}

export default fr
