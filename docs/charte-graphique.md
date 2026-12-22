# Charte graphique — Portail de circularisation fournisseurs

> Statut : **proposition de base** (violet), à ajuster ensemble. Toute valeur ci-dessous
> peut être modifiée sans casser la structure : il suffit de changer les valeurs hex dans
> `tailwind.config.js` (`theme.extend.colors.brand` et `.status`), le reste du site suit.

## 1. Principe

Deux palettes séparées :

- **`brand`** (violet) : identité du produit — logo, liens, boutons principaux, en-têtes,
  éléments de navigation, focus/accent.
- **`status`** : couleurs **sémantiques**, indépendantes du violet, pour les statuts métier
  (§5). Elles ne changent pas même si `brand` change de teinte, pour que l'œil associe
  toujours une couleur au même sens (succès, écart, attente...).

Les deux sont déclarées comme tokens Tailwind dans `tailwind.config.js` — ne pas coder de
valeurs hex en dur dans les vues Blade, toujours passer par `brand-*` / `status-*`.

## 2. Palette principale — violet (`brand`)

| Token         | Hex       | Usage                                                        |
|---------------|-----------|---------------------------------------------------------------|
| `brand-50`    | `#f5f3ff` | Fonds très clairs, zones de survol légères                   |
| `brand-100`   | `#ede9fe` | Fonds de badges/cartes discrets                               |
| `brand-200`   | `#ddd6fe` | Bordures claires, séparateurs sur fond clair                  |
| `brand-300`   | `#c4b5fd` | États désactivés sur fond clair, icônes secondaires            |
| `brand-400`   | `#a78bfa` | Accents secondaires, liens visités                             |
| `brand-500`   | `#8b5cf6` | Accent moyen (graphiques, puces)                               |
| `brand-600`   | `#7c3aed` | **Couleur principale** : boutons primaires, liens, logo        |
| `brand-700`   | `#6d28d9` | Hover/active des éléments `brand-600`                          |
| `brand-800`   | `#5b21b6` | Texte sur fond clair nécessitant plus de contraste, en-têtes   |
| `brand-900`   | `#4c1d95` | Fond sombre (sidebar, footer), texte sur fond `brand-100`      |
| `brand-950`   | `#2e1065` | Fond très sombre (mode contrasté), survol de `brand-900`       |

Couleur de référence (point de départ, modifiable) : **`#7c3aed`** (violet).

## 3. Neutres

Réutiliser l'échelle `slate` de Tailwind pour tout ce qui est texte, fonds, bordures hors
accent :

- Texte principal : `slate-800` (clair) / `slate-100` (sombre)
- Texte secondaire : `slate-500`
- Fonds de page : `slate-50` (clair) / `slate-900` (sombre)
- Bordures : `slate-200` (clair) / `slate-700` (sombre)

## 4. Typographie

- Police : **Figtree** (déjà en place via `resources/css/app.css` et Google Fonts dans
  `layouts/guest.blade.php` / `app.blade.php`). Ne pas changer sans validation.
- Titres (`h1`–`h3`) : `font-semibold`, couleur `slate-900` ou `brand-800`.
- Corps de texte : `font-normal`, `text-slate-700`.
- Montants (soldes, écarts) : `font-mono` ou `tabular-nums` pour l'alignement des chiffres —
  important vu le nombre de tableaux de montants dans l'app.

## 5. Couleurs sémantiques des statuts (`status`)

Indépendantes du violet, pour rester lisibles même si la couleur de marque change.

| Statut métier                                   | Token            | Hex       | Sens                        |
|--------------------------------------------------|------------------|-----------|------------------------------|
| `NON_ENVOYE`                                     | `status-neutral` | `#64748b` | Pas encore démarré            |
| `ENVOYE`, `OUVERT`, `RECU`                       | `status-info`    | `#0284c7` | En cours de traitement        |
| `BROUILLON`                                      | `status-draft`   | `#d97706` | Saisie en cours, non validée  |
| `RECIPROQUE`, `ECART_EXPLIQUE`, `VALIDE`         | `status-success` | `#16a34a` | OK, rapproché / validé        |
| `ECART_A_JUSTIFIER`, `ECART_NON_EXPLIQUE`        | `status-warning` | `#ea580c` | Écart à traiter               |
| `REBOND_EMAIL`                                   | `status-danger`  | `#dc2626` | Erreur bloquante (email invalide) |
| `RELANCE`                                        | `status-relance` | `#7c3aed` | Action de suivi (violet marque) |

Règle d'usage : un badge de statut = fond `status-*-100`-like (10% d'opacité) + texte
`status-*` plein, jamais de texte blanc sur couleur vive pour rester accessible (contraste
AA minimum).

## 6. Composants clés à habiller en priorité

1. **Boutons primaires** (`primary-button.blade.php`) → fond `brand-600`, hover `brand-700`.
2. **Navigation / en-tête** (`layouts/navigation.blade.php`) → fond blanc ou `brand-900` selon
   le choix retenu (à valider : navigation claire avec logo violet, ou bandeau violet foncé).
3. **Badges de statut** dans les tableaux de campagnes et de rapprochement → palette `status`.
4. **Portail fournisseur public** (page par token) : doit rester sobre et rassurant (pas de
   jargon interne visible) — violet en accent uniquement (bouton de validation, liens),
   fond neutre clair.
5. **Tableau de rapprochement** : colonne écart colorée selon `status-success` / `status-warning`.

## 7. Prochaines étapes

- [ ] Valider la teinte de violet exacte (`#7c3aed` ou autre) avec l'utilisateur.
- [ ] Décider du style de navigation (claire vs bandeau violet foncé).
- [ ] Intégrer ces tokens dans `tailwind.config.js` (fait en parallèle de ce fichier).
- [ ] Mettre à jour les composants Breeze existants (`primary-button`, `secondary-button`,
      `danger-button`) pour utiliser `brand-*` au lieu des couleurs Tailwind par défaut
      (`indigo-*` actuellement).
