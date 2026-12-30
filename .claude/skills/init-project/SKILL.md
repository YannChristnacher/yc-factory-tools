---
name: init-project
description: Transforme une copie du starter en nouveau projet (nom, identité visuelle, documentation).
argument-hint: <nom du projet> [description]
disable-model-invocation: true
---

# Initialiser un projet

Demande : $ARGUMENTS

À lancer une seule fois, dans une copie du starter. Ce skill change l'identité du projet, pas ses fonctionnalités : celles-ci passent par `/feature`.

Règles et commandes : `docs/archi.md`.

## Règles permanentes

- Ne pas inventer une réponse manquante : garder la valeur du starter et la lister à la fin.
- Dans `.env`, ne modifier que les lignes citées ici. Ne jamais afficher ni commiter son contenu.
- Garder le module d'exemple (`_Example`) : les consignes de l'IA s'y réfèrent, et ses pages répondent 404 en production.
- Ne jamais pusher, changer de dépôt distant ni réécrire l'historique Git.

## 1. Vérifier

1. Le `name` de `composer.json` est `yc-factory/starter`. Sinon, le projet est déjà initialisé : s'arrêter et demander.
2. Regarder `git remote -v`. Si le dépôt distant semble être celui du starter lui-même, s'arrêter et faire confirmer qu'il s'agit bien d'une copie.
3. `git status` est propre. Sinon, demander quoi faire des modifications.
4. Les conteneurs tournent (`make ps`). Sinon, proposer `make install`.

## 2. Questionner

Demander en une fois ce que la demande ne dit pas déjà, avec une recommandation :

- **Nom affiché** et description en une phrase.
- **Nom technique** pour `composer.json`, sous la forme `organisation/projet`.
- **Adresse d'expédition** des emails.
- **Logo** : chemin d'un fichier SVG, ou garder celui du starter.
- **Couleurs** : une couleur claire pour les fonds et une foncée pour le texte et les boutons, à reprendre du logo s'il est fourni.
- **Ports** : ceux par défaut, ou d'autres si un second projet doit tourner en même temps.

**VALIDATION** : présenter la liste des changements et attendre l'accord.

## 3. Appliquer

Travailler sur une branche `chore/init-project`.

### Nom

- `.env.example` et `.env` : `APP_NAME` (entre guillemets s'il contient un espace), `MAIL_FROM_ADDRESS`.
- `composer.json` : `name`, `description`. Puis `make composer c="update --lock"`, sinon Composer signale un fichier de verrouillage périmé. Aucune version ne doit changer dans `composer.lock`.

### Identité visuelle

- `public/imgs/logo.svg` : le nouveau logo, au même emplacement.
- `public/favicon.svg`, `public/favicon.ico`, `public/apple-touch-icon.png` : à dériver du logo si un outil installé le permet. Sinon, le signaler à la fin.
- `resources/css/app.css` : les onze nuances de `brand`, et le commentaire qui cite les couleurs du logo. L'interface utilise surtout 50 à 200 pour les fonds et les bordures, 600 et 700 pour le texte et les boutons. Vérifier par le calcul un contraste d'au moins 4,5 entre 600 et 100, 700 et 100, et entre le blanc et 700.
- `resources/js/app.ts` : la couleur de `progress`, égale à `brand-700`.
- `docs/archi.md` : la règle sur le bleu pâle du logo, si les couleurs changent.

### Ports, si demandé

- `.env` seulement : `APP_PORT`, `APP_URL`, `FORWARD_VITE_PORT`, `FORWARD_DB_PORT`, `FORWARD_REDIS_PORT`, `FORWARD_MAILPIT_PORT`. Vérifier que `INERTIA_SSR_HOT_URL` utilise `FORWARD_VITE_PORT`, comme dans `.env.example`.

### Documentation

- `README.md` : le nom, la description et « Ce qui est inclus ». Retirer la section « Démarrer un nouveau projet » et ce qui présente le dépôt comme un starter, en gardant l'explication des ports et la création du premier admin en production.
- `docs/features/` : selon la réponse. En cas de suppression, garder le dossier avec un `.gitkeep` et vérifier qu'aucun document n'y renvoie.
- Supprimer ce skill (`.claude/skills/init-project`) et ses mentions dans `CLAUDE.md` et `README.md`.

## 4. Terminer

1. Lancer `make up`, puis `make restart s=node` pour prendre en compte le nouveau nom.
2. Lancer `make check` et le build (`make npm c="run build"`).
3. Chercher les restes : `git grep -niE "yc.factory|starter"`. Justifier ceux qui restent.
4. Commiter : `chore: initialize the project`.
5. Résumer : ce qui a changé, ce qui garde la valeur du starter, et ce qu'il faut regarder à la main (page de connexion, menu, onglet du navigateur).
6. Proposer la suite avec `/feature` : remplacer la page d'accueil, adapter les rôles, puis la première fonctionnalité métier.
