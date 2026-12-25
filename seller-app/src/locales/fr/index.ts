import type ar from '../ar'

const fr: typeof ar = {
  app: { name: 'Mandoob' },
  language: { switchTo: 'التبديل إلى العربية' },
  nav: { label: 'Navigation principale', home: 'Accueil', newInvoice: 'Nouvelle', invoices: 'Factures', sync: 'Synchro' },
  connection: { online: 'En ligne', offline: 'Hors ligne' },
  login: {
    title: 'Bienvenue',
    hint: "Connectez-vous avec le numéro et le mot de passe fournis par l'administration. Internet n'est nécessaire que cette fois.",
    phone: 'Numéro de téléphone',
    password: 'Mot de passe',
    tenantCode: "Code de l'entreprise",
    showPassword: 'Afficher le mot de passe',
    hidePassword: 'Masquer le mot de passe',
    submit: 'Se connecter',
    submitting: 'Connexion…',
  },
  errors: {
    network: 'Serveur injoignable. Vérifiez votre connexion et réessayez.',
    tooManyAttempts: 'Trop de tentatives. Attendez une minute et réessayez.',
    unexpected: 'Un problème est survenu. Réessayez dans un instant.',
  },
  home: {
    today: 'Ventes du jour',
    invoiceCount: 'Aucune facture | {n} facture | {n} factures',
    newInvoice: 'Nouvelle facture',
    offlineReady: "L'application est prête à fonctionner hors ligne",
    preparing: "Préparation du mode hors ligne. Gardez la connexion active.",
  },
  payment: { cash: 'Comptant', installments: 'Échelonné', deferred: 'Différé' },
  invoices: { empty: 'Aucune facture sur ce téléphone.', unknownCustomer: 'Client n° {id}' },
  syncStatus: { pending: 'En attente', syncing: 'Envoi en cours', synced: 'Envoyée', failed: 'À vérifier' },
  sync: {
    allSaved: "Rien en attente d'envoi.",
    waiting: "Enregistrés sur le téléphone, en attente d'envoi",
    invoices: 'Factures',
    payments: 'Encaissements',
    photos: 'Photos',
  },
  placeholder: { comingSoon: 'Cet écran est en cours de réalisation.' },
  update: { available: "Une nouvelle version est disponible.", apply: 'Mettre à jour', later: 'Plus tard' },
}

export default fr
