import './bootstrap';

import Alpine from 'alpinejs';
import Swup from 'swup';
import { maskFrenchDate, syncDatePicker, applyPickedDate } from './date-mask';

window.Alpine = Alpine;
window.maskFrenchDate = maskFrenchDate;
window.syncDatePicker = syncDatePicker;
window.applyPickedDate = applyPickedDate;

Alpine.start();

// Navigation sans rechargement complet de la page (la sidebar ne doit pas se
// recharger en changeant d'écran) : seul le conteneur #swup est remplacé.
// Pas de cache ici car les écrans affichent des données sensibles au temps
// (soldes, campagnes en cours) qui doivent toujours venir du serveur.
const swup = new Swup({ containers: ['#swup'], cache: false });
// Exposé pour les pages ayant besoin de naviguer par JS (ex. un filtre qui se
// soumet automatiquement) sans provoquer un rechargement complet : un submit
// de <form> natif n'est pas intercepté par Swup (qui ne gère que les clics
// sur des liens), contrairement à swup.navigate(url).
window.swup = swup;

// Soumission d'un formulaire de filtre (GET) sans rechargement complet :
// reconstruit l'URL depuis les champs renseignés (en omettant les champs
// vides, pour ne jamais envoyer un filtre "vide" comme "supplier_id=") puis
// navigue via Swup plutôt qu'un form.submit() natif (non intercepté par Swup).
window.swupSubmitForm = function (form) {
    const params = new URLSearchParams();

    new FormData(form).forEach((value, key) => {
        if (value !== '') {
            params.append(key, value);
        }
    });

    const query = params.toString();
    const url = form.action.split('?')[0] + (query ? `?${query}` : '');

    window.swup.navigate(url);
};

swup.hooks.on('visit:start', () => {
    const container = document.getElementById('swup');
    if (container) {
        Alpine.destroyTree(container);
    }
});

swup.hooks.on('content:replace', () => {
    const container = document.getElementById('swup');
    if (container) {
        Alpine.initTree(container);
    }

    updateActiveSidebarLinks();
});

// La sidebar reste hors du conteneur #swup (pour ne jamais se recharger), donc
// son surlignage du lien actif, calculé côté serveur au premier chargement,
// ne serait plus mis à jour après une navigation Swup : on le recalcule ici
// côté client à partir de l'URL courante.
function updateActiveSidebarLinks() {
    const path = window.location.pathname;

    document.querySelectorAll('[data-sidebar-link]').forEach((link) => {
        const prefixes = (link.dataset.match || '').split(',').filter(Boolean);
        const isActive = prefixes.some((prefix) => path === prefix || path.startsWith(`${prefix}/`));

        link.className = isActive ? link.dataset.activeClass : link.dataset.inactiveClass;
    });
}
