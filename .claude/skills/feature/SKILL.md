---
name: feature
description: Crée ou reprend une feature en TDD, du cadrage à la livraison, avec un fichier mémoire dans docs/features.
argument-hint: <nom-de-la-feature> [description]
disable-model-invocation: true
---

# Feature en TDD

Demande : $ARGUMENTS

Le premier mot est le nom de la feature, à convertir en kebab-case (`export-factures`). S'il manque ou s'il ressemble à une phrase, proposer un nom et le faire confirmer.

- Branche : `feat/<nom>`
- Fichier mémoire : `docs/features/<nom>.md`
- Règles de code, de test et commandes : `docs/archi.md`, à lire avant de commencer

## Règles permanentes

- Le fichier mémoire doit suffire à reprendre le travail dans une nouvelle session : le mettre à jour au fil de l'eau, pas à la fin.
- S'arrêter et attendre l'accord de l'utilisateur aux deux points marqués **VALIDATION**. Entre les deux, et après le second, avancer sans interrompre, sauf blocage.
- Ne jamais pusher ni créer de pull request : l'utilisateur relit et pushe.
- Ne commiter que les fichiers de la feature. Ne jamais embarquer, écraser ou mettre de côté des modifications déjà présentes sans accord.

## 0. Démarrer ou reprendre

Regarder `git status`, la branche courante, et si la branche ou le fichier mémoire existe déjà.

- **Le fichier mémoire existe** (au besoin, sur la branche de la feature) : se placer sur la branche, lire le fichier et reprendre selon son statut. En développement, reprendre à la première tâche non faite, après avoir comparé le tableau aux commits et au code.
- **Sinon** : commencer au cadrage.

S'il y a des modifications non commitées sans rapport avec la feature, demander quoi en faire avant de changer de branche.

## 1. Cadrage

1. Créer la branche depuis la branche principale (main) à jour. Si la mise à jour est impossible (pas de dépôt distant, divergence), le signaler.
2. Lire le code concerné avant de poser des questions : ne pas demander ce que le projet dit déjà.
3. Challenger la demande : besoin réel, cas limites, droits, erreurs, données existantes, impact sur les autres modules, version plus simple possible. Poser les questions par petits groupes, avec une recommandation pour chacune.
4. Quand le périmètre est clair, créer le fichier mémoire à partir du modèle ci-dessous, avec les critères d'acceptation. Chaque critère est numéroté, vérifiable, et décrit un comportement, pas une solution technique. Inclure les cas d'erreur et de droits.

**VALIDATION** : présenter le périmètre, les exclusions et les critères. Après accord, commiter le fichier mémoire.

## 2. Plan

Réfléchir à la réalisation sans écrire de code.

1. Découper en petites tâches ordonnées, chacune livrable avec ses tests dans un commit où tout passe.
2. Pour chaque tâche, indiquer les fichiers touchés, ce qu'il faut y faire, les tests prévus et les critères couverts.
3. Vérifier que chaque critère est couvert par au moins une tâche.
4. Compléter le fichier mémoire et passer son statut à `plan`.

**VALIDATION** : présenter le plan. Après accord, passer le statut à `développement` et commiter.

## 3. Développement

Pour chaque tâche, dans l'ordre :

1. **Rouge** : écrire les tests, les lancer et vérifier qu'ils échouent pour la bonne raison, c'est-à-dire parce que le comportement manque, pas à cause d'une faute dans le test.
2. **Vert** : écrire le minimum de code pour les faire passer.
3. **Refactor** : nettoyer selon `docs/archi.md`, puis relancer les tests.
4. Lancer les vérifications du côté touché (back, front ou les deux).
5. Cocher la tâche dans le fichier mémoire et commiter le tout : un commit par tâche.

Type de test :

| Ce qui est testé                                 | Test                                     |
| ------------------------------------------------ | ---------------------------------------- |
| Route : succès, validation, droits               | Pest Feature                             |
| Règle métier isolée                              | Pest Unit                                |
| Service front                                    | Vitest                                   |
| Migration, configuration, affichage sans logique | Pas de test dédié : le dire dans le plan |

En cas de problème :

- **Un test échoue** : corriger le code. Ne modifier le test que s'il contredit un critère d'acceptation, et le noter dans « Décisions et écarts ». Ne jamais supprimer, ignorer ou affaiblir un test pour le faire passer.
- **Trois tentatives sans succès sur le même problème** : s'arrêter, expliquer ce qui a été essayé et proposer des options.
- **Le plan se révèle inexact** : si l'écart est mineur, adapter et le noter. S'il change le périmètre, un critère ou l'architecture, s'arrêter et demander.

## 4. Livraison

1. Lancer toutes les vérifications back et front de `docs/archi.md`, ainsi que le build.
2. Reprendre chaque critère et indiquer le test, ou la vérification manuelle, qui le prouve. Un critère non prouvé est signalé comme tel.
3. Relire le diff complet par rapport à la branche principale : code mort, oublis, écarts avec `docs/archi.md`.
4. Mettre à jour la documentation touchée par la feature :
    - `docs/modele-donnees.md` : table, relation ou règle de suppression ;
    - `docs/modules.md` : module, service important ou dépendance entre modules ;
    - `docs/requete.md` et `docs/datatables.md` : fonctionnement commun décrit dans ces documents ;
    - `docs/archi.md` : seulement pour une nouvelle règle, valable au-delà de la feature ;
    - `README.md` : installation, commande ou fonctionnalité listée.
5. Compléter la section « Livraison », passer le statut à `livré` et commiter.
6. Résumer à l'utilisateur : ce qui a été fait, les points d'attention pour la relecture, les difficultés et écarts au plan, le résultat des vérifications, et ce qu'il doit tester à la main.

## Modèle du fichier mémoire

```markdown
# <Nom de la feature>

Statut : cadrage | plan | développement | livré

## Contexte et objectif

## Périmètre

### Inclus

### Exclu

## Critères d'acceptation

- **CA1** : étant donné …, quand …, alors …

## Plan

| #   | Tâche | Critères | Fait |
| --- | ----- | -------- | ---- |
| 1   | …     | CA1      | [ ]  |

### Tâche 1 : …

- Fichiers : `chemin` (ce qu'il faut y faire)
- Tests : …

## Décisions et écarts

## Livraison
```
