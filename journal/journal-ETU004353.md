# Journal de bord individuel

**Nom et prénom :** MAMISON Sanda Ny Ony
**Numéro étudiant :** ETU4353
**Binôme avec :** RALAIARISON Tiavina Kevin Mariano(ETU4166)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 12h05 | 1 | Disponibilite(R2) | `4c0cf95` | 1 date arrive avant une date arrive et 1 date depart entre les dates arrivee et depart, 1 date arrivee entre date arrivee et depart, 1 date arrivee apres date depart | faute dans la fonction, corrige |
| 2 | 18/12 12h25 | 2 | Remise(R8) | `8ccc0fd` | test de -7j, +7j, +14j | La fonction retourne encore des string vu qu'il n'y a pas encore de fonction de calcul |
| 3 | | | | | | |
| 4 | 18/12 13h05 | 2 | Remise fidelity(R9) | `e9488a8` | test des 3 mails dans la base | ca retourne des strings |
| 5 | 18/12 13h30 | 2 | Remise fidelity(R9) | `184d99a` | | oubli de la verification de statut |
| 6 | 18/12 14h10 | 2 | Remise fidelity(R9)| `a265e45` | test de reservation en date de haute saison | |
| 7 | 18/12 14h18 | 2 | Remise accumule(R10) | `45920e1` | faly@exemple.mg, B3/ séjour éligible à 15 %/ remise 15% (pas de cumul avec 8 %) | |
| 8 | 18/12 14h33 | 2 | Calcul des arrondis(R10) | `2561048` | Calcul sur calculatrice | |
| 9 | 18/12 14h42 | 2 | Taxe de sejour(R11) | `de988b4` | Verification sur les donnees existantes puis entrer de nouvelles donnees | Les donnees dans la base prend deja en compte les taxes |
| 2 | 18/12 13h17 | 1 | Dsiponibilite(R2) | `7cbb30b` | date entre les dates de fermeture | |
| 3 | | | | | | |
| 2 | | | | | | |
| 3 | 18/12 12h50 | 1 | Disponibilite(R2) | `c049107` | | Oubli de la verification de statut de reservation |
| 10 | 18/12 15h15 | 2 | Acompte(R12) | `cc2c9bb` | test de -7j, +7j, +14j | |
| 11 | 18/12 15h52 | 2 | Affichage du prix(R13) | `4b90193` | | |
| 13 | 18/12 16h50 | 3 | Transaction | `a0c7fd5` | | |
| 14 | 18/12 16h55 | 3 | Refactorisation | `188d3cc` | | | |
## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `f344f6d` |
| 2 | `niveau-2` | `e5dc0b3` |
| 3 | `niveau-3` | |
