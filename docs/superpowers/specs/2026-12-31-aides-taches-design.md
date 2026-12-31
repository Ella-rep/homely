# Aides de tâches ménage

**Intention** : retrouver la recette ou l'astuce au moment de faire la tâche.

## Approches
- A. Aide par foyer et par tâche catalogue (**retenue**) : saisie une fois, visible dans toutes les pièces concernées.
- B. Aide par tâche de chaque pièce : ressaisie, perdue à la suppression.
- C. Catalogue en lecture seule : non modifiable.

## Règles
- `Task.defaultHelp` : recette de base commune (migration). `TaskHelp(foyer, task)` la remplace pour un foyer.
- Saisie identique à la base : pas de copie. Saisie vide : pas d'aide pour le foyer. « Revenir à la recette de base » supprime la copie.
- Icône ampoule à gauche, seulement si une aide existe. Modification via le crayon, depuis la page de la pièce.
- Pastille ▲ / ✓ supprimée ; bouton « À faire » (pointillés) ; « Fait » (vert plein) si la tâche a déjà été validée et est à jour.
- WC : eau chaude, pas bouillante (choc thermique).

## Hors périmètre
Tâches ponctuelles, édition depuis Paramètres, API.
