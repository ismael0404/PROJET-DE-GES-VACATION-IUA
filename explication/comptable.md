# 📋 Documentation Fonctionnelle — Module Comptable

## Institut Universitaire d'Abidjan — Système de Gestion des Vacations

---

## 1. Introduction et Rôle du Comptable

### 1.1 Objectif du module

Le module Comptable est le **pôle financier** du système de gestion des vacations. Il centralise toutes les opérations liées à la rémunération des enseignants vacataires : calcul des salaires, génération des paiements mensuels, validation des décaissements, émission des fiches de paie et des reçus, suivi budgétaire et génération de rapports financiers.

### 1.2 Rôle du Comptable

Le comptable est responsable de la **gestion financière** du système. Ses missions incluent :

- **Calculer** les salaires mensuels (heures normales + supplémentaires)
- **Simuler** les paiements avant validation définitive
- **Générer** les paiements mensuels automatiques par enseignant
- **Valider** et effectuer les décaissements
- **Gérer** le processus d'encaissement (disponibilité et confirmation)
- **Émettre** les fiches de paie et les reçus
- **Suivre** le budget mensuel (prévisions, dépenses, alertes)
- **Générer** les rapports financiers détaillés
- **Communiquer** avec l'administration et les enseignants

### 1.3 Interactions avec les autres acteurs

| Acteur | Nature de l'interaction |
|---|---|
| **Admin** | L'admin valide les vacations, le comptable prend le relais pour le paiement. Communication via messagerie |
| **Enseignant** | Le comptable génère ses paiements, notifie la disponibilité de l'argent, émet les fiches de paie et reçus |
| **Système** | Le système fournit les vacations validées, alerte en cas de dépassement budgétaire |

---

## 2. Tableau de Bord Financier

### 2.1 Vue d'ensemble (`comptable/dashboard.php`)

Le dashboard du comptable est orienté **finance et budget**. Il offre une vision en temps réel de la situation financière.

### 2.2 Gestion du Budget Mensuel

#### Définition du budget

Le comptable peut définir un budget mensuel via un formulaire intégré :
- **Montant prévu** : Enveloppe budgétaire pour le mois (en FCFA)
- Le budget est stocké dans la table `budgets` (mois, année, montant_prevu, montant_depense)

#### Barre de progression budgétaire

Le dashboard affiche une barre de progression visuelle :

| Seuil | Couleur | Signification |
|---|---|---|
| 0-75% | 🟢 Vert (success) | Budget sain |
| 75-90% | 🟡 Orange (warning) | Budget en tension |
| > 90% | 🔴 Rouge (danger) | Budget critique |

#### Informations affichées

- Budget alloué (montant prévu)
- Dépenses réelles (paiements payés du mois)
- Budget restant
- Pourcentage consommé

#### Alerte de dépassement

Quand les dépenses dépassent le budget prévu, une **alerte rouge** s'affiche :
```
⚠️ Alerte Budget Dépassé !
Les dépenses de ce mois (X FCFA) dépassent le budget alloué (Y FCFA).
```

### 2.3 Prévision Financière

Le système calcule automatiquement une **prévision** basée sur la moyenne des 3 derniers mois de paiements effectués. Cette estimation aide le comptable à anticiper les dépenses futures.

### 2.4 Statistiques globales

| Indicateur | Description |
|---|---|
| **Total Historique** | Cumul de tous les paiements effectués (statut = 'paye') |
| **Engagements** | Total des paiements en attente (statut = 'en_attente') |
| **Vacations à générer** | Nombre de vacations validées en attente de génération de paie |

### 2.5 Actions requises

Le dashboard affiche les actions nécessitant une intervention :
- **Vacations validées** en attente de génération de paie (avec lien vers le calcul des salaires)
- Boutons d'accès rapide vers les décaissements et les rapports

### 2.6 Classement Top 5 Enseignants (Coût)

Un tableau affiche les 5 enseignants les plus coûteux avec :
- Nom et prénom
- Volume horaire total
- Coût total cumulé (avec médailles 🥇🥈🥉)

---

## 3. Calcul et Simulation des Salaires

### 3.1 Outil de calcul (`comptable/calcul_salaires.php`)

C'est l'outil principal du comptable pour préparer les paiements mensuels.

### 3.2 Filtrage par période

- Sélection du **mois** (Janvier à Décembre)
- Sélection de l'**année**
- Deux modes : **Afficher** (mode normal) et **Simuler** (mode simulation)

### 3.3 Mode Simulation

Le mode simulation permet au comptable de :
- Visualiser les montants à payer **sans enregistrer** en base
- Vérifier les calculs avant validation
- Un bandeau bleu informe : "Ce tableau montre les paiements calculés [...] mais **aucun paiement n'est enregistré en base de données**"

### 3.4 Logique de calcul

Pour chaque enseignant actif ayant des vacations validées dans le mois sélectionné :

```
Heures normales = SUM(duree_heures) des vacations validées du mois
Heures sup = SUM(heures) des heures supplémentaires validées du mois
Taux sup = taux_horaire × 1.25 (majoration 25%)
Montant = (heures_normales × taux_horaire) + (heures_sup × taux_sup)
```

### 3.5 Récapitulatif affiché

Le tableau récapitulatif affiche par enseignant :

| Colonne | Description |
|---|---|
| Enseignant | Nom et prénom |
| H. Normales | Heures normales validées |
| H. Sup | Heures supplémentaires (avec badge 🔥) |
| Taux (Norm/Sup) | Taux horaire normal et majoré |
| Montant à payer | Calcul total |
| Statut paiement | Simulé / Déjà généré / À générer |

### 3.6 Résumé des totaux

Trois cartes statistiques résument :
- **Heures normales** totales
- **Heures supplémentaires** totales (majorées 25%)
- **Enveloppe globale estimée** (montant total en FCFA)

### 3.7 Génération des paiements

Le bouton "**Générer les fiches de paie**" crée définitivement les paiements :

**Processus** :
1. Pour chaque enseignant ayant des heures et pas de paiement existant :
   - Création d'un enregistrement dans `paiements` avec référence unique
   - Statut initial : `en_attente`
   - Mise à jour du `workflow_statut` des vacations → `paye`
2. Notification automatique de chaque enseignant
3. Vérification budgétaire : si l'enveloppe dépasse le budget → alerte aux admins
4. Log d'activité enregistré

---

## 4. Gestion des Paiements

### 4.1 Vue des paiements (`comptable/paiements.php`)

Cette page est le **centre de contrôle** des décaissements.

### 4.2 Actions disponibles

#### Filtrage rapide (chips)
- **Tous** : Afficher tous les paiements
- **En attente** : Paiements à traiter
- **Payés** : Paiements effectués
- **Annulés** : Paiements annulés

### 4.3 Workflow de paiement en 3 étapes

Le système IUA Vacations implémente un workflow de paiement en trois étapes :

```
ÉTAPE 1 : VALIDATION
┌───────────────────┐
│   En attente       │ → Le comptable valide le paiement
│   (en_attente)     │    OU l'annule
└──────┬────────────┘
       │ ✅ Valider
       ↓
ÉTAPE 2 : DISPONIBILITÉ
┌───────────────────┐
│   Payé             │ → Le comptable rend l'argent disponible
│   Non encaissé     │    (choisit le mode : caisse, banque, mobile money)
└──────┬────────────┘
       │ Rendre dispo.
       ↓
ÉTAPE 3 : ENCAISSEMENT
┌───────────────────┐
│   Disponible       │ → Le comptable confirme l'encaissement
│   (en_attente)     │    par l'enseignant
└──────┬────────────┘
       │ Confirmer
       ↓
┌───────────────────┐
│   Encaissé ✅      │ → Reçu disponible
│   (encaisse)       │
└───────────────────┘
```

### 4.4 Détail des actions par étape

#### Étape 1 : Validation du paiement
- **Valider** (✓) : Passe le statut de `en_attente` à `paye`, enregistre la date, met à jour les vacations associées en `workflow_statut = 'paye'`, notifie l'enseignant
- **Annuler** (✗) : Passe le statut à `annule`

#### Étape 2 : Rendre disponible pour encaissement
- Le comptable choisit le **mode de paiement** :
  - 💵 Caisse de l'école (Espèces)
  - 🏦 Banque (Virement/Chèque)
  - 📱 Mobile Money
- Le `statut_encaissement` passe de `non_encaisse` à `en_attente`
- L'enseignant est notifié que son argent est disponible

#### Étape 3 : Confirmation d'encaissement
- Le comptable confirme que l'enseignant a reçu son argent
- Le `statut_encaissement` passe à `encaisse`
- L'enseignant est notifié et peut télécharger son reçu

### 4.5 Génération de paiements mensuels

Le comptable peut générer automatiquement les paiements pour un mois donné :

**Processus via modale** :
1. Sélection du mois et de l'année
2. Le système récupère toutes les vacations validées (`validation_statut = 'validee'`, `workflow_statut = 'valide_admin'`)
3. Groupement par enseignant
4. Calcul : `montant = (heures_normales × taux) + (heures_sup × taux × 1.5)`
5. Création des paiements avec référence unique (format: `PAY-YYYY-MM-NNN`)
6. Notification à chaque enseignant concerné
7. Log d'activité

### 4.6 Paiement manuel

Le comptable peut aussi créer un paiement manuellement via une modale avec :
- Sélection de l'enseignant (avec taux horaire auto-rempli)
- Saisie du mois, année, total heures, taux horaire
- Calcul automatique du montant total (JavaScript en temps réel)

---

## 5. Fiches de Paie

### 5.1 Gestion des fiches (`comptable/fiche_paie.php`)

Les fiches de paie ne sont disponibles que pour les paiements avec statut **payé**.

### 5.2 Filtrage

- Par mois (sélection dans une liste)
- Par année (sélection dans une liste)
- Bouton de réinitialisation des filtres

### 5.3 Informations de la fiche de paie

| Information | Description |
|---|---|
| Enseignant | Nom et prénom |
| Période | Mois + Année |
| H. Normales | Volume + taux horaire |
| H. Supplémentaires | Volume + taux majoré |
| Montant Total | Somme totale en FCFA |
| Encaissement | Statut (Non encaissé / Disponible / Encaissé) |

### 5.4 Génération PDF

Le lien "Fiche de paie" ouvre la page `generer_pdf.php` qui génère un document formaté pour l'impression avec :
- En-tête IUA avec logo
- Informations de l'enseignant
- Détail des heures et montants
- Signatures

---

## 6. Reçus d'Encaissement

### 6.1 Génération de reçus (`comptable/recu.php`)

Le reçu n'est disponible qu'une fois le paiement **encaissé** (`statut_encaissement = 'encaisse'`).

### 6.2 Contenu du reçu

Le reçu est formaté pour impression professionnelle avec :

- **En-tête** : Logo IUA + "Reçu de Paiement" avec bordure verte
- **Numéro de référence** : Ex: PAY-2026-001
- **Montant reçu** : Affiché en grand dans un encadré vert
- **Tableau de détails** :
  - Date d'encaissement
  - Bénéficiaire
  - Période de vacation
  - Mode de paiement
- **Zones de signature** : Bénéficiaire + Caisse/Banque
- **Bouton imprimer** : `window.print()` (masqué à l'impression)

### 6.3 Accès au reçu

Le reçu est accessible :
- Par le comptable : depuis la page paiements ou fiches de paie
- Par l'enseignant : depuis sa page paiements (contrôle d'accès vérifié)
- Par l'admin : accès complet

---

## 7. Historique Financier

### 7.1 Historique (`comptable/historique.php`)

Vue chronologique complète de toutes les transactions financières avec :
- Filtres par période
- Détails de chaque paiement
- Export possible

---

## 8. Rapports Financiers

### 8.1 Rapports (`comptable/rapports.php`)

Le comptable peut générer des rapports financiers détaillés :

- **Rapport mensuel** : Synthèse des paiements par mois
- **Rapport par enseignant** : Historique financier individuel
- **Rapport de budget** : Comparaison prévisions vs réalité
- **Statistiques** : Graphiques d'évolution des dépenses

---

## 9. Messagerie

### 9.1 Communication (`comptable/messagerie.php`)

Le comptable peut communiquer via la messagerie interne avec :
- Les administrateurs (pour les validations, questions budgétaires)
- Les enseignants (pour les questions de paiement)

---

## 10. Notifications

### 10.1 Notifications automatiques (`comptable/notifications.php`)

Le comptable reçoit des notifications pour :

| Événement | Type | Description |
|---|---|---|
| Paiements en attente | `info` | "X paiements sont en attente de traitement" |
| Alerte budget | `warning` | "Le budget du mois est dépassé" |
| Message reçu | `info` | Nouveau message d'un admin ou enseignant |

---

## 11. Logique Métier du Comptable

### 11.1 Formule de calcul de salaire

```
Salaire mensuel = Σ (heures_normales × taux_horaire) + Σ (heures_sup × taux_sup)

Où :
- heures_normales = min(durée_vacation, 8) pour chaque vacation
- heures_sup = max(durée_vacation - 8, 0) pour chaque vacation
- taux_horaire = taux défini pour l'enseignant (table enseignants)
- taux_sup = taux_horaire × 1.25 (en calcul salaires) ou × 1.5 (en API paiements)
```

### 11.2 Référencement des paiements

Les références de paiement suivent le format :
- Format calcul_salaires : `PAY-YYYY-NNN` (ex: PAY-2026-001)
- Format API paiements : `PAY-YYYY-MM-NNN` (ex: PAY-2026-01-001)

### 11.3 Double validation comptable

Le système implémente une double validation :
1. **Validation admin** : L'admin valide les vacations (heures effectuées)
2. **Validation comptable** : Le comptable valide le paiement (décaissement)

Champ `validated_by_comptable` dans la table `paiements` pour tracer qui a validé le paiement côté comptable.

### 11.4 Workflow budgétaire

```
Comptable définit le budget mensuel
    ↓
Paiements générés → dépenses calculées automatiquement
    ↓
Barre de progression mise à jour en temps réel
    ↓
Si dépenses > budget → alerte rouge + notification aux admins
    ↓
Budget restant = budget_prévu - dépenses_réelles
```

---

## 12. Workflow Complet du Comptable

```
┌─────────────────────────────────────────────────────────────┐
│              WORKFLOW COMPTABLE COMPLET                       │
├─────────────────────────────────────────────────────────────┤
│                                                               │
│  1. PLANIFICATION BUDGÉTAIRE                                  │
│     ├── Définir le budget mensuel                             │
│     ├── Consulter les prévisions financières                  │
│     └── Vérifier les engagements en cours                     │
│                                                               │
│  2. CALCUL DES SALAIRES                                       │
│     ├── Sélectionner le mois et l'année                       │
│     ├── Simuler les paiements (mode simulation)               │
│     ├── Vérifier les montants calculés                        │
│     ├── Générer les paiements définitifs                      │
│     └── Vérifier l'impact budgétaire                          │
│                                                               │
│  3. VALIDATION DES PAIEMENTS                                  │
│     ├── Examiner les paiements en attente                     │
│     ├── Valider ou annuler chaque paiement                    │
│     └── Notifications automatiques aux enseignants            │
│                                                               │
│  4. GESTION DES ENCAISSEMENTS                                 │
│     ├── Rendre les paiements disponibles                      │
│     ├── Choisir le mode (caisse, banque, mobile money)        │
│     ├── Confirmer l'encaissement par l'enseignant             │
│     └── Notifications à chaque étape                          │
│                                                               │
│  5. DOCUMENTATION FINANCIÈRE                                  │
│     ├── Générer les fiches de paie                            │
│     ├── Émettre les reçus d'encaissement                      │
│     ├── Consulter l'historique financier                      │
│     └── Générer les rapports                                  │
│                                                               │
│  6. COMMUNICATION                                             │
│     ├── Répondre aux questions des enseignants                │
│     ├── Coordonner avec l'administration                      │
│     └── Lire les notifications                                │
│                                                               │
└─────────────────────────────────────────────────────────────┘
```

---

*Document généré pour le mémoire de soutenance — Institut Universitaire d'Abidjan (IUA) — Système de Gestion des Vacations v3.0*
