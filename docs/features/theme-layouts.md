# Thème et layouts

Statut : livré

## Contexte et objectif

L'application utilise les couleurs par défaut de Nuxt UI et un layout unique, avec menu latéral, appliqué à toutes les pages. Le titre et le fil d'Ariane sont affichés par chaque page.

L'objectif est de donner à l'application un style minimaliste, clair et épuré, tiré des couleurs du logo, et de proposer deux layouts : un pour l'authentification, un pour l'application.

Couleurs du logo :

| Couleur      | Valeur    | Usage                                                       |
| ------------ | --------- | ----------------------------------------------------------- |
| Bleu ardoise | `#394053` | Couleur principale : boutons, liens, item actif, titres     |
| Bleu pâle    | `#BFD7EA` | Fonds et survols, jamais du texte : trop clair sur du blanc |

## Périmètre

### Inclus

- Une palette tirée du logo, appliquée à toute l'application par la configuration du thème.
- Un thème clair uniquement, quel que soit le réglage du système.
- Un layout d'authentification : fond uni, card centrale avec le logo, le titre et le sous-titre éventuel ; ni menu, ni fil d'Ariane.
- Un layout d'application : menu latéral existant, puis en-tête avec le fil d'Ariane, le titre et le sous-titre éventuel, lus avec `usePageMeta()`.
- Le choix automatique du layout selon l'URL.
- Une page de démonstration `/auth/example` dans le module d'exemple.
- L'adaptation des pages « Accueil » et « Tâches », qui n'affichent plus elles-mêmes leur titre ni leur fil d'Ariane.
- Les règles correspondantes dans `docs/archi.md`.

### Exclu

- La connexion, la déconnexion, l'inscription et le mot de passe oublié.
- Le thème sombre et le choix du thème par l'utilisateur.
- La modification du logo, du favicon et de la police.
- Les pages d'erreur (404, 500…).
- Le contenu du menu et son fonctionnement.

## Critères d'acceptation

### Style

- **CA1** : étant donné une page quelconque, quand elle est affichée, alors les boutons principaux, les liens et l'item actif du menu utilisent le bleu ardoise du logo, et les fonds teintés une nuance de son bleu pâle.
- **CA2** : étant donné un texte ou un bouton principal, quand il est affiché, alors son contraste avec le fond est d'au moins 4,5:1.
- **CA3** : étant donné un système réglé en thème sombre, ou un choix sombre déjà enregistré dans le navigateur, quand une page est affichée, alors elle reste en thème clair.

### Choix du layout

- **CA4** : étant donné une URL dont un segment du chemin est exactement `auth` (`/auth/login`), quand la page est affichée, alors elle utilise le layout d'authentification.
- **CA5** : étant donné toute autre URL, y compris `/authors` ou `/example/tasks?from=/auth/login`, quand la page est affichée, alors elle utilise le layout d'application.
- **CA6** : étant donné une navigation entre une page d'authentification et une page de l'application, dans un sens ou dans l'autre, quand la page change, alors le layout change aussi, sans rechargement complet.

### Layout d'authentification

- **CA7** : étant donné une page d'authentification, quand elle est affichée, alors une card centrée sur un fond uni contient le logo, le titre, le sous-titre s'il existe, puis le contenu de la page ; le menu et le fil d'Ariane sont absents.
- **CA8** : étant donné un écran de mobile ou un contenu plus haut que l'écran, quand la page est affichée, alors la card reste entièrement accessible, sans défilement horizontal.

### Layout d'application

- **CA9** : étant donné une page de l'application, quand elle est affichée, alors le layout montre le menu, le fil d'Ariane, le titre et le contenu ; le titre n'apparaît qu'une fois et constitue le seul `h1`.
- **CA10** : étant donné une page sans sous-titre, quand elle est affichée, alors aucun espace vide ne le remplace ; avec un sous-titre, il est affiché sous le titre.
- **CA11** : étant donné un fil d'Ariane réduit à la page courante (« Accueil »), quand la page est affichée, alors le fil n'est pas affiché, car il répéterait le titre.
- **CA12** : étant donné les pages existantes, quand elles sont affichées sur ordinateur ou sur mobile, alors le menu (réduction, panneau mobile) et les actions sur les tâches fonctionnent comme avant.

### Page de démonstration

- **CA13** : étant donné un visiteur non connecté, quand il ouvre `/auth/example` hors production, alors la page s'affiche ; en production, elle répond 404.

## Plan

| #   | Tâche                                        | Critères       | Fait |
| --- | -------------------------------------------- | -------------- | ---- |
| 1   | Thème du logo, clair uniquement              | CA1, CA2, CA3  | [x]  |
| 2   | En-tête dans le layout de l'application      | CA9 à CA12     | [x]  |
| 3   | Layout d'authentification et choix du layout | CA4 à CA8      | [x]  |
| 4   | Page de démonstration                        | CA6, CA7, CA13 | [x]  |
| 5   | Documentation et vérification finale         | tous           | [x]  |

### Tâche 1 : thème du logo, clair uniquement

- Fichiers :
    - `resources/css/app.css` (palette `brand` entre les deux couleurs du logo, ardoise en couleur principale, fonds légèrement bleutés)
    - `vite.config.ts` (`primary: 'brand'` et `colorMode: false`, pour ignorer le système et un choix déjà enregistré)
    - `resources/js/app.ts` (barre de progression), `resources/views/app.blade.php` (retrait de la classe `dark`)
- Tests : pas de test dédié (configuration). Contrastes calculés et rendu vérifié dans Chromium.

### Tâche 2 : en-tête dans le layout de l'application

- Fichiers :
    - `core/Services/page.service.ts` (indiquer si le fil d'Ariane mérite d'être affiché)
    - `core/Components/AppHeader` (fil d'Ariane, `h1`, sous-titre), placé dans `core/Layouts/AppLayout.vue`
    - `Welcome.vue` et `_example/Pages/Index.vue` (retrait du titre et du fil d'Ariane)
- Tests : `page.service.test.ts` (fil masqué avec zéro ou une entrée, affiché à partir de deux, suivi de la navigation).

### Tâche 3 : layout d'authentification et choix du layout

- Fichiers :
    - `core/Layouts/RootLayout.vue` (`UApp` et `Head`, communs aux deux layouts)
    - `core/Layouts/AuthLayout.vue` (fond uni, card centrée)
    - `core/Services/layout.service.ts` (reconnaître un segment `auth`), utilisé par `app.ts`
- Tests : `layout.service.test.ts` (`/auth/login`, `/admin/auth/login`, `/authors`, `/example/tasks?from=/auth/login`, `/`).

### Tâche 4 : page de démonstration

- Fichiers : `AuthExampleController`, `routes/web/example.php`, `routes/breadcrumbs/example.php`, `_example/Pages/AuthExample.vue` (faux formulaire inactif)
- Tests : `AuthExampleTest` (affichage sans connexion avec titre et sous-titre, 404 en production).

### Tâche 5 : documentation et vérification finale

- Fichiers : `docs/archi.md` (couleurs, choix du layout, titre affiché par le layout)
- Tests : toutes les vérifications, le build, puis Chromium sur ordinateur et mobile. CA10 est vérifié avec un sous-titre temporaire, non commité.

## Décisions et écarts

- Layout déduit de l'URL, à la demande de l'utilisateur : une page n'a rien à déclarer.
- Un segment entier est comparé, et non une simple sous-chaîne, pour ne pas confondre `/authors` avec `/auth`.
- `main` n'a pas de dépôt distant : la branche part de la version locale.
- Couleurs d'état (succès, info, alerte, erreur) foncées en plus du plan : celles de Nuxt UI ne respectaient pas CA2 (2,02:1 pour « Terminée », 3,81:1 pour « Supprimer »).
- « Accueil » affichait le nom de l'application en `h1`. Le layout y affiche désormais « Accueil », et la page « Bienvenue sur … ».
- La card des tâches est alignée à gauche, sous le titre, et non plus centrée.

## Livraison

Vérifications : Pint, PHPStan, Pest (69 tests), `vp check`, `vue-tsc`, Vitest (24 tests) et build passent.

| Critère  | Preuve                                                                                                                |
| -------- | --------------------------------------------------------------------------------------------------------------------- |
| CA1      | Chromium : bouton et item actif en `rgb(57, 64, 83)`, captures des deux layouts                                       |
| CA2      | Chromium : contraste mesuré sur les textes de `/auth/example` et des tâches dans leurs trois états, 6,07:1 au minimum |
| CA3      | Chromium : système sombre et choix sombre enregistré                                                                  |
| CA4, CA5 | `layout.service.test.ts`                                                                                              |
| CA6      | Chromium : aller et retour sans rechargement                                                                          |
| CA7      | `AuthExampleTest` et Chromium                                                                                         |
| CA8      | Chromium en 360 × 640, avec une card de plus de 1 500 px                                                              |
| CA9      | Chromium : un seul `h1`, titre de l'onglet, fil d'Ariane                                                              |
| CA10     | Chromium : sans sous-titre, puis avec un sous-titre ajouté à la réponse du serveur par le script de test              |
| CA11     | `page.service.test.ts` et Chromium                                                                                    |
| CA12     | Chromium : réduction du menu, panneau mobile, ajout, changement d'état et suppression d'une tâche                     |
| CA13     | `AuthExampleTest`                                                                                                     |

Limites connues :

- La mesure de contraste ne couvre ni les textes indicatifs des champs, ni les éléments désactivés, ni les couleurs « alerte », qu'aucune page n'utilise.
- Les vérifications dans Chromium ont été faites avec un script temporaire, non commité.
