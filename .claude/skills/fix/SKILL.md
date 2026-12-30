---
name: fix
description: Corrige un bug en partant d'un test qui le reproduit, sans fichier mémoire ni plan à valider.
argument-hint: <description du bug>
disable-model-invocation: true
---

# Corriger un bug

Demande : $ARGUMENTS

Si la description est vide, demander ce qui se passe, ce qui était attendu et comment le reproduire.

Règles de code, de test et commandes : `docs/archi.md`.

## Règles permanentes

- Pas de correction sans cause comprise : ne pas masquer un symptôme (`try/catch`, valeur par défaut, condition de plus) sans savoir d'où il vient.
- Corriger ce bug seulement. Signaler les autres problèmes trouvés, sans les corriger.
- Ne jamais supprimer, ignorer ou affaiblir un test pour le faire passer.
- Ne jamais pusher ni créer de pull request : l'utilisateur relit et pushe.
- Ne jamais embarquer, écraser ou mettre de côté des modifications déjà présentes sans accord.

## 1. Comprendre

1. Regarder `git status` et la branche courante. S'il y a des modifications non commitées sans rapport avec le bug, demander quoi en faire.
2. Lire le code concerné, puis les fichiers de `docs/features/` qui en parlent : le comportement signalé y est peut-être voulu.
3. Vérifier qu'il s'agit bien d'un bug. S'arrêter et demander si :
    - le comportement correspond à un critère d'acceptation ou à une décision notée : le changer est une évolution, à faire avec `/feature` ;
    - la correction demande une nouvelle fonctionnalité ou un changement d'architecture : proposer aussi `/feature` ;
    - le comportement attendu n'est pas clair.

## 2. Reproduire

1. Choisir la branche. Si le bug vient d'une branche `feat/…` ou `fix/…` en cours, y rester. Sinon, créer `fix/<nom-court>` depuis la branche principale (main) à jour. Si la mise à jour est impossible (pas de dépôt distant, divergence), le signaler.
2. Écrire un test qui décrit le comportement attendu, à côté des tests existants du même sujet.
3. Le lancer et vérifier qu'il échoue à cause du bug, pas d'une faute dans le test.

Si le bug n'est pas testable automatiquement (affichage, configuration), le dire et noter les étapes manuelles qui le montrent. S'il est impossible à reproduire, s'arrêter et expliquer ce qui a été essayé : ne pas corriger au hasard.

## 3. Corriger

1. Trouver la cause, puis chercher si la même erreur existe ailleurs. La corriger aussi si c'est exactement le même bug.
2. Écrire la correction la plus petite qui traite la cause, à l'endroit prévu par `docs/archi.md`.
3. Relancer le test, puis toutes les vérifications back et front.

Après trois tentatives sans succès, s'arrêter, expliquer ce qui a été essayé et proposer des options.

## 4. Livrer

1. Relire le diff complet : rien d'étranger au bug.
2. Si la correction contredit un document de `docs/` ou change une décision d'un fichier de `docs/features/`, le mettre à jour.
3. Commiter le test et la correction ensemble : `fix: <ce qui marche maintenant>`, en anglais.
4. Résumer à l'utilisateur : la cause, la correction, le test ajouté, le résultat des vérifications, ce qu'il doit tester à la main et les autres problèmes repérés.
