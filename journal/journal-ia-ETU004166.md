# Journal d'usage de l'IA individuel

**Nom et prénom :** RALALARISON Tiavina Kevin Mariano
**Numéro étudiant :** ETU004166
**Binôme avec :** MAMISON Sanda Ny Ony (ETU004353)

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | (11h55) | Devin, SWE-2 | Classe `Validation` et route `POST /devis` pour les règles de dates (R1) | Gardée | Aucune | 8 cas de dates via `curl` (30 février, `2027-2-5`, départ = arrivée, arrivée passée) | (à compléter) |
| 2 | (12h05) | Devin, SWE-2 | Méthode `erreursCapacite` : capacité et bungalow inexistant (R3) | Gardée | Aucune | 6 cas via `curl` (capacité, bungalow 99, enfants négatifs) | (à compléter) |
| 3 | (12h05) | Devin, SWE-2 | Méthode `erreursDureeAdulte` : durée maximale et adulte (R4) | Gardée | Aucune | 4 cas via `curl` (31 nuits, 0 adulte, cumul des refus) | (à compléter) |
| 4 | (13h29) | Devin, SWE-2 | Méthode `Tarif::saison` : coefficient de saison d'une nuit (R5) | Gardée | Aucune | 19 cas de bornes via script PHP, 0 erreur | (à compléter) |
| 5 | (14h12) | Devin, SWE-2 | Prix des nuits avec majoration week-end et séjour minimal (R6, R7) + correction du cumul des refus | Gardée | Aucune | 22 cas via script PHP + `curl` sur la route, 0 erreur | (à compléter) |
| 6 | (16h11) | Devin, SWE-2 | Classe `Annulation` : pénalités par paliers, suppression logique, route `POST /annuler/@id` (R13) | Gardée | Signature corrigée : paramètre de route `int` → `string` + cast (TypeError 500 repéré au premier test) | 7 cas via `curl` (paliers 0/30/70 %, 3 refus, ligne conservée en base) | `4404a50` |
| 7 | (16h30) | Devin, SWE-2 | Doublement des seuils d'annulation selon la saison de la nuit d'arrivée (R14) | Gardée | Aucune | Arrivée 14/07 vs 15/07 à 13 jours : 30 % vs 70 % ; seuils 28/14/4 jours vérifiés | `d9c7c7b` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
