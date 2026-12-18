# Notes du binôme

**Binôme :** RALALARISON Tiavina Kevin Mariano (A) et MAMISON Sanda Ny Ony (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

- `Validation` : contrôles de la demande — `erreursDates` (R1), `erreursCapacite` (R3), `erreursDureeAdulte` (R4).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | §2.4 | Numéro de bungalow inexistant | Refus « bungalow inexistant » avant tout autre contrôle de la demande | `curl` avec `id_bungalow=99` |
| 2 | R3 | `enfants` négatif envoyé via `curl` (le champ HTML l'empêche) | Refus « nombre d'enfants négatif : demande absurde » | `curl` avec `enfants=-3` |
| 3 | R3 | Arrondi de `enfants/2` : 1 enfant = 1 place | `intdiv(enfants + 1, 2)` au lieu d'une division réelle | Vanille 2/4 accepté, 2/5 refusé |
| 4 | R4 | 31 nuits de séjour | Refus « 30 nuits au maximum » | `curl` avec arrivee=2027-02-01 et depart=2027-03-04 |
| 5 | R4 | 0 adulte avec plusieurs enfants | Refus « au moins un adulte » s'affiche avec les refus de capacité | `curl` avec adultes=0 et enfants=2 |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. 
2. 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
