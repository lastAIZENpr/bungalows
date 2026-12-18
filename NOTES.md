# Notes du binôme

**Binôme :** RALALARISON Tiavina Kevin Mariano (A) et MAMISON Sanda Ny Ony (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

- `Validation` : contrôles de la demande — `erreursDates` (R1), `erreursCapacite` (R3), `erreursDureeAdulte` (R4).
- `Tarif` : tarification des nuits — `saison` (R5 : coefficient 100/120/150 par nuit, comparaison en (mois, jour)), `prixNuit` (R6 : saison × week-end, arrondi entier), `detailNuits`, `sousTotal`, `nuitsMinimales` et `erreurSejourMinimal` (R7 : 5/3/1 nuits).
- `Annulation` : annulation d'une réservation — calcul du taux (R13/R14 : paliers doublés selon la haute saison de la nuit d'arrivée) et de la pénalité, remboursement et reste dû, refus des annulations invalides et mise à jour logique.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | §2.4 | Numéro de bungalow inexistant | Refus « bungalow inexistant » avant tout autre contrôle de la demande | `curl` avec `id_bungalow=99` |
| 2 | R3 | `enfants` négatif envoyé via `curl` (le champ HTML l'empêche) | Refus « nombre d'enfants négatif : demande absurde » | `curl` avec `enfants=-3` |
| 3 | R3 | Arrondi de `enfants/2` : 1 enfant = 1 place | `intdiv(enfants + 1, 2)` au lieu d'une division réelle | Vanille 2/4 accepté, 2/5 refusé |
| 4 | R4 | 31 nuits de séjour | Refus « 30 nuits au maximum » | `curl` avec arrivee=2027-02-01 et depart=2027-03-04 |
| 5 | R4 | 0 adulte avec plusieurs enfants | Refus « au moins un adulte » s'affiche avec les refus de capacité | `curl` avec adultes=0 et enfants=2 |
| 6 | R5 | Haute saison 15/12 → 05/01 qui enjambe le 1er janvier | Comparaison en entier (mois×100 + jour), deux plages reliées par « ou » jamais « et » | Script PHP : 01/01 et 05/01 → 150, 06/01 → 100, 14/12 → 100, 15/12 → 150 |
| 7 | R6 | Majoration week-end multiplicative (pas additive) avec la saison | `base × saison × we / 10000` en entiers, `intdiv(… + 5000, 10000)` | Vanille ven 16/07 : 324 000 = 180 000 × 150 × 120 / 10 000 |
| 8 | R7 | Fenêtre « 24/12 → 01/01 » qui enjambe l'année ; une nuit du 02/01 n'y est plus | `mj >= 1224 || mj <= 101` ; scan de toutes les nuits | 31/12→03/01 : min 5 ; 02→04/01 : min 3 (haute saison, hors fenêtre) |
| 9 | §2.4 | Cumul capacité + durée + adulte | `array_merge` des deux listes au lieu d'une sortie anticipée | `curl` 0 adulte, 10 enfants, 31 nuits : les 3 refus affichés |
| 10 | R13 | Reste dû quand la pénalité dépasse le montant versé | `max(0, pénalité − versé)` affiché sans colonne de stockage | Annulation simulée à 5 jours : pénalité 70 %, reste dû affiché, réservation conservée `ANNULEE` |
| 11 | R14 | Seule la nuit d'arrivée décide du doublement des seuils | Tester `Tarif::saison(arrivee)` plutôt que toutes les nuits du séjour | Arrivée 14/07 vs 15/07, annulation 13 jours avant : 30 % vs 70 % |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus (28 ou plus) | 0 % | 0 % |
| 7 à 13 (14 à 27) | 30 % | 30 % |
| 2 à 6 (4 à 13) | 70 % | 70 % |
| 0 ou 1 (0 à 3), ou arrivée dépassée | 100 % | 100 % |

`pénalité = arrondi(net × taux / 100)` ; `remboursement = max(0, versé − pénalité)` ; `reste dû = max(0, pénalité − versé)` (affiché, non stocké).
En R14, les seuils 14/7/2 sont doublés uniquement si la nuit d'arrivée est en haute saison.

## Réponses aux questions

1. 
2. 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
