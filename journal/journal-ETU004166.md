
# Journal de bord individuel

**Nom et prénom :** RALALARISON Tiavina Kevin Mariano
**Numéro étudiant :** ETU004166
**Binôme avec :** MAMISON Sanda Ny Ony (ETU004353)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée         | Hash du commit  | Jeu d'essai vérifié                                                                                       | Remarque                                                               |
| --- | ------------- | ------ | ------------------------- | --------------- | ----------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------- |
| 1   | 18/12 (11h55) | 1      | Validation des dates (R1) | `32c26d2` | 30 février, `2027-2-5`, départ = arrivée, arrivée passée : refus ; arrivée le jour même : accepté | Format strict `AAAA-MM-JJ` via `Dates::lire`, testé avec `curl` |
| 2   | 18/12 (12h05) | 1      | Capacité et bungalow inexistant (R3) | `e4591a4` | Ylang 2/1 et Vanille 2/5 : refus capacité ; bungalow 99 : refus ; enfants négatifs : refus | `intdiv(enfants+1,2)` pour l'arrondi supérieur |
| 3   | 18/12 (12h05) | 1      | Durée maximale et adulte (R4) | `84ce1e6` | 31 nuits : refus ; 0 adulte : refus ; cumul des refus avec capacité | Utilisation de `Dates::nuits` pour compter les nuits |
| 4   | 18/12 (13h21) | 2      | Saison de chaque nuit (R5) | `01bef76` | 19 cas de bornes (14/07, 15/07, 15/09, 16/09, 05/01, 06/01, 15/12…) : tous conformes | Comparaison en (mois, jour) : la haute saison 15/12→05/01 enjambe l'année |
| 5   | 18/12 (14h12) | 2      | Prix d'une nuit et majoration week-end (R6) | `823951c` | Prix unitaires de l'énoncé (180 000 / 216 000 / 324 000) + sous-totaux des cas A, B, D, E, F, H : tous conformes | `intdiv(base×saison×we+5000, 10000)`, aucun float |
| 6   | 18/12 (14h12) | 2      | Séjour minimal (R7) et cumul des refus de validation (§2.4) | `b3d7e32` | 24→27/12 : refus 5 min ; 14→16/07 : refus 3 min ; 20→23/12 : accepté ; cumul capacité+durée+adulte affiché | Fenêtre 24/12→01/01 inter-années ; scan de toutes les nuits |
| 7   | 18/12 (16h11) | 3      | Annulation : pénalités par paliers (R13) | `4404a50` | Rakoto : 14j→0 % remb. 137 000 ; 7j→30 % pen. 136 800 remb. 200 ; 5j→70 % pen. 319 200 reste dû 182 200 ; 3 refus (inconnue, déjà annulée, séjour terminé) | Suppression logique : ligne conservée, `reste dû` affiché mais non stocké ; paramètre route `string` casté en `int` |
| 8   | 18/12 (16h30) | 3      | Seuils d'annulation doublés en haute saison (R14) | `d9c7c7b` | Vanille HS : 28j→0 % ; 13j et 4j→70 % pen. 1 020 600 ; 3j→100 % pen. 1 458 000 ; 14/07 vs 15/07 → 30 % vs 70 % | Facteur de seuil `haute ? 2 : 1` ; seule la nuit d'arrivée compte (`Tarif::saison`) |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
| ------ | --------- | ------------------------- | -------------------- |
| 1      |           |                           |                      |
| 2      |           |                           |                      |
| 3      |           |                           |                      |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
| ------ | -------------- | ---- |
| 1      | `niveau-1`   | `f344f6d` |
| 2      | `niveau-2`   | `e5dc0b3` |
| 3      | `niveau-3`   | `d9c7c7b` |
