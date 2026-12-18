# Notes du binôme

**Binôme :** Tiavina Kevin Mariano RALAIARISON (A) et Sanda Ny Ony MAMISON (B)
**Groupe / classe :** B/P18 et A/P18

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Tiavina | Sanda |
| 2 | Tiavina | Sanda |
| 3 | Tiavina | Sanda |

## Architecture choisie

- `Base` : ouvre la connexion SQLite.
- `Calcul` : calcule les prix, remises, taxes et acomptes.
- `Controleur` : traite les demandes et affiche les pages.
- `Dates` : vérifie et manipule les dates et les nuits.
- `Remise` : calcule les remises de durée et de fidélité.
- `Reservation` : vérifie la disponibilité et enregistre les réservations.
- `Taxe` : calcule la taxe de séjour.

- `Validation` : contrôles de la demande — `erreursDates` (R1), `erreursCapacite` (R3), `erreursDureeAdulte` (R4).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Départ et arrivée le même jour | Accepté : aucune nuit en commun | Tester deux séjours qui se suivent |
| 2 | R2 | Une nuit en commun | Refusé | Tester deux séjours qui se chevauchent |
| 3 | R5, R9 | Une nuit en haute saison | Pas de remise fidélité | Tester un séjour du 14 au 16 juillet |
| 4 | R11 | Séjour de plus de 7 nuits | Taxe limitée aux 7 premières nuits | Vérifier 2 adultes : 28 000 Ar maximum |
| 5 | R12 | Arrivée dans 6 jours | Acompte égal au net | Comparer avec une arrivée dans 7 jours |
| 6 | R15 | Deux demandes pour les mêmes dates | La deuxième réservation est refusée | Tester avec deux connexions SQLite |
| 7 | R2 | Réservation annulée sur les dates | Elle ne bloque plus le bungalow | Annuler puis refaire la même demande |
| 1 | §2.4 | Numéro de bungalow inexistant | Refus « bungalow inexistant » avant tout autre contrôle de la demande | `curl` avec `id_bungalow=99` |
| 2 | R3 | `enfants` négatif envoyé via `curl` (le champ HTML l'empêche) | Refus « nombre d'enfants négatif : demande absurde » | `curl` avec `enfants=-3` |
| 3 | R3 | Arrondi de `enfants/2` : 1 enfant = 1 place | `intdiv(enfants + 1, 2)` au lieu d'une division réelle | Vanille 2/4 accepté, 2/5 refusé |
| 4 | R4 | 31 nuits de séjour | Refus « 30 nuits au maximum » | `curl` avec arrivee=2027-02-01 et depart=2027-03-04 |
| 5 | R4 | 0 adulte avec plusieurs enfants | Refus « au moins un adulte » s'affiche avec les refus de capacité | `curl` avec adultes=0 et enfants=2 |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 jours ou plus | 0 % | 28 jours ou plus : 0 % |
| 7 à 13 jours | 30 % | 14 à 27 jours : 30 % |
| 2 à 6 jours | 70 % | 4 à 13 jours : 70 % |
| 0 à 1 jour ou arrivée dépassée | 100 % | 0 à 3 jours ou arrivée dépassée : 100 % |

## Réponses aux questions

1. Deux séjours se chevauchent si l'arrivée du premier est avant le départ du second, et son départ après l'arrivée du second.
2. Un client part le matin et le suivant arrive le même jour : ils ne partagent pas la nuit.
3. Non cumulable veut dire qu'on garde seulement la remise la plus forte. Non applicable veut dire que la remise fidélité est interdite si une nuit est en haute saison.
4. La taxe est de 2 000 Ar par adulte pour les 7 premières nuits : 2 × 2 000 × 7 = 28 000 Ar.
5. Les seuils sont doublés si la nuit d'arrivée est en haute saison. À 13 jours, le 14 juillet donne 30 %, mais le 15 juillet donne 70 %.
6. La suppression ferait perdre l'historique du séjour et les informations d'annulation, comme la pénalité et le remboursement.
7. Sans verrou, deux clients peuvent vérifier en même temps que le bungalow est libre, puis tous deux insérer. `BEGIN IMMEDIATE` verrouille la base avant la vérification : la deuxième demande attend et voit ensuite la première réservation.

## Bogue le plus instructif

Une réservation annulée bloquait encore les dates.
La vérification comptait toutes les réservations, même annulées.
J'ai ajouté le filtre sur le statut `CONFIRMEE`.
