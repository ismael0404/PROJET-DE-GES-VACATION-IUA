# 📐 Diagrammes de Cas d'Utilisation — IUA Vacations

## Institut Universitaire d'Abidjan — Système de Gestion des Vacations

---

## 1. Diagramme de Cas d'Utilisation Global

```mermaid
graph TB
    subgraph "Système IUA Vacations"
        direction TB

        UC_AUTH["S'authentifier"]
        UC_MSG["Utiliser la messagerie"]
        UC_NOTIF["Consulter les notifications"]
        UC_DASH["Consulter le tableau de bord"]

        UC_ENS["Gérer les enseignants"]
        UC_COURS["Gérer les cours"]
        UC_EDT["Gérer les emplois du temps"]
        UC_COMPTES["Gérer les comptes utilisateurs"]
        UC_VALID["Traiter les vacations"]
        UC_HSUP_A["Traiter les heures supplémentaires"]
        UC_PAY_A["Superviser les paiements"]
        UC_LOGS["Consulter le journal d'activité"]
        UC_RAPPORT_A["Générer des rapports"]

        UC_ACTIV["Activer son compte"]
        UC_PLANNING["Consulter son planning"]
        UC_DECL["Déclarer une vacation terminée"]
        UC_HSUP_E["Soumettre des heures supplémentaires"]
        UC_SUIVI["Suivre ses paiements"]
        UC_PROFIL["Gérer son profil"]
        UC_DEMANDE["Soumettre une demande"]

        UC_CALC["Calculer les salaires"]
        UC_GEN_PAY["Générer les paiements mensuels"]
        UC_VALID_PAY["Valider les décaissements"]
        UC_ENCAISS["Gérer les encaissements"]
        UC_FICHE["Émettre les fiches de paie"]
        UC_BUDGET["Gérer le budget mensuel"]
        UC_RAPPORT_C["Générer des rapports financiers"]
    end

    Admin((Administrateur))
    Enseignant((Enseignant Vacataire))
    Comptable((Comptable))

    Admin --> UC_AUTH
    Admin --> UC_DASH
    Admin --> UC_MSG
    Admin --> UC_NOTIF
    Admin --> UC_ENS
    Admin --> UC_COURS
    Admin --> UC_EDT
    Admin --> UC_COMPTES
    Admin --> UC_VALID
    Admin --> UC_HSUP_A
    Admin --> UC_PAY_A
    Admin --> UC_LOGS
    Admin --> UC_RAPPORT_A

    Enseignant --> UC_AUTH
    Enseignant --> UC_ACTIV
    Enseignant --> UC_DASH
    Enseignant --> UC_MSG
    Enseignant --> UC_NOTIF
    Enseignant --> UC_PLANNING
    Enseignant --> UC_DECL
    Enseignant --> UC_HSUP_E
    Enseignant --> UC_SUIVI
    Enseignant --> UC_PROFIL
    Enseignant --> UC_DEMANDE

    Comptable --> UC_AUTH
    Comptable --> UC_DASH
    Comptable --> UC_MSG
    Comptable --> UC_NOTIF
    Comptable --> UC_CALC
    Comptable --> UC_GEN_PAY
    Comptable --> UC_VALID_PAY
    Comptable --> UC_ENCAISS
    Comptable --> UC_FICHE
    Comptable --> UC_BUDGET
    Comptable --> UC_RAPPORT_C
```

---

## 2. Diagramme de Cas d'Utilisation — Administrateur

```mermaid
graph LR
    Admin((Administrateur))

    subgraph "Authentification"
        A1["S'authentifier"]
    end

    subgraph "Gestion Académique"
        B1["Gérer les enseignants"]
        B2["Gérer les cours"]
        B3["Gérer les emplois du temps"]
    end

    subgraph "Gestion des Vacations"
        C1["Traiter les vacations"]
        C1a["Notifier l'enseignant"]
        C1b["Recalculer le score"]
        C2["Traiter les heures supplémentaires"]
    end

    subgraph "Administration"
        D1["Gérer les comptes utilisateurs"]
        D1a["Générer un token d'activation"]
        D2["Superviser les paiements"]
    end

    subgraph "Suivi et Rapports"
        E1["Consulter le tableau de bord"]
        E2["Consulter le journal d'activité"]
        E3["Générer des rapports"]
    end

    subgraph "Communication"
        F1["Utiliser la messagerie"]
        F2["Consulter les notifications"]
    end

    Admin --> A1
    Admin --> B1
    Admin --> B2
    Admin --> B3
    Admin --> C1
    Admin --> C2
    Admin --> D1
    Admin --> D2
    Admin --> E1
    Admin --> E2
    Admin --> E3
    Admin --> F1
    Admin --> F2

    C1 -.->|include| C1a
    C1 -.->|include| C1b
    D1 -.->|extend| D1a
```

### 2.1 Description des cas d'utilisation — Administrateur

| # | Cas d'utilisation | Description | Pré-condition | Post-condition |
|---|---|---|---|---|
| 1 | **S'authentifier** | Connexion avec email et mot de passe | Compte admin actif | Session créée, redirection dashboard |
| 2 | **Gérer les enseignants** | Ajouter, modifier, désactiver ou supprimer un enseignant vacataire | Connecté en admin | Profil enseignant créé/modifié/supprimé |
| 3 | **Gérer les cours** | Créer un cours, l'attribuer à un enseignant, le modifier ou le supprimer | Connecté en admin | Cours créé avec enseignant assigné |
| 4 | **Gérer les emplois du temps** | Planifier les créneaux horaires des cours par enseignant (jour, salle, horaire) | Enseignant et cours existants | Créneau planifié, visible par l'enseignant |
| 5 | **Traiter les vacations** | Examiner les vacations en attente et les valider ou les refuser (unitairement ou en masse) | ≥1 vacation en attente | Statut mis à jour, enseignant notifié, score recalculé |
| 6 | **Traiter les heures supplémentaires** | Consulter et valider ou refuser les demandes d'heures supplémentaires | Demande en attente | Demande traitée |
| 7 | **Gérer les comptes utilisateurs** | Créer des comptes enseignant (avec token) ou comptable (avec mot de passe), activer/désactiver, réinitialiser | Connecté en admin | Compte créé/modifié |
| 8 | **Superviser les paiements** | Consulter, créer ou modifier des paiements | Connecté en admin | Paiement créé/modifié |
| 9 | **Consulter le tableau de bord** | Visualiser les statistiques globales, alertes et graphiques | Connecté en admin | Données affichées |
| 10 | **Consulter le journal d'activité** | Lire l'historique de toutes les actions effectuées dans le système | Connecté en admin | Logs affichés |
| 11 | **Générer des rapports** | Produire des rapports statistiques et financiers filtrés par période | Connecté en admin | Rapport généré |
| 12 | **Utiliser la messagerie** | Envoyer, lire et répondre aux messages internes | Connecté en admin | Message envoyé/lu |
| 13 | **Consulter les notifications** | Lire les notifications système (vacations, comptes, alertes) | Connecté en admin | Notifications consultées |

### 2.2 Relations include / extend

| Relation | Cas source | Cas cible | Justification |
|---|---|---|---|
| **include** | Traiter les vacations | Notifier l'enseignant | Toute validation ou refus génère obligatoirement une notification |
| **include** | Traiter les vacations | Recalculer le score | Le score est systématiquement recalculé après chaque décision |
| **extend** | Gérer les comptes | Générer un token d'activation | Uniquement lors de la création d'un compte enseignant (pas comptable) |

---

## 3. Diagramme de Cas d'Utilisation — Enseignant Vacataire

```mermaid
graph LR
    Enseignant((Enseignant Vacataire))

    subgraph "Accès"
        A1["Activer son compte"]
        A1a["Définir son mot de passe"]
        A2["S'authentifier"]
    end

    subgraph "Activité Académique"
        B1["Consulter son planning"]
        B2["Déclarer une vacation terminée"]
        B2a["Rédiger le compte rendu"]
        B3["Soumettre des heures supplémentaires"]
    end

    subgraph "Finances"
        C1["Suivre ses paiements"]
        C1a["Consulter une fiche de paie"]
        C1b["Télécharger un reçu"]
    end

    subgraph "Communication"
        D1["Utiliser la messagerie"]
        D2["Consulter les notifications"]
        D3["Soumettre une demande"]
    end

    subgraph "Personnel"
        E1["Consulter le tableau de bord"]
        E2["Gérer son profil"]
    end

    Enseignant --> A1
    Enseignant --> A2
    Enseignant --> B1
    Enseignant --> B2
    Enseignant --> B3
    Enseignant --> C1
    Enseignant --> D1
    Enseignant --> D2
    Enseignant --> D3
    Enseignant --> E1
    Enseignant --> E2

    A1 -.->|include| A1a
    B2 -.->|include| B2a
    C1 -.->|extend| C1a
    C1 -.->|extend| C1b
```

### 3.1 Description des cas d'utilisation — Enseignant

| # | Cas d'utilisation | Description | Pré-condition | Post-condition |
|---|---|---|---|---|
| 1 | **Activer son compte** | Ouvrir le lien d'activation et définir un mot de passe | Token valide et non expiré | Compte activé, admins notifiés |
| 2 | **S'authentifier** | Connexion avec email et mot de passe | Compte actif | Session créée, redirection dashboard |
| 3 | **Consulter son planning** | Visualiser son emploi du temps hebdomadaire (jours, horaires, salles) | Connecté en enseignant | Planning affiché |
| 4 | **Déclarer une vacation terminée** | Marquer un cours dispensé comme terminé en rédigeant un compte rendu | Vacation en statut `planifie` | Statut → `termine`, admins notifiés |
| 5 | **Soumettre des heures supplémentaires** | Déclarer des heures sup avec motif | Connecté en enseignant | Demande créée en attente de validation |
| 6 | **Suivre ses paiements** | Consulter l'historique de ses paiements, fiches de paie et reçus | Connecté en enseignant | Données financières affichées |
| 7 | **Utiliser la messagerie** | Envoyer et lire des messages avec l'administration | Connecté en enseignant | Message envoyé/lu |
| 8 | **Consulter les notifications** | Lire les rappels de cours, résultats de validation, infos paiements | Connecté en enseignant | Notifications consultées |
| 9 | **Soumettre une demande** | Envoyer une demande spéciale à l'administration | Connecté en enseignant | Demande enregistrée |
| 10 | **Consulter le tableau de bord** | Voir son score, ses statistiques, son planning et les suggestions | Connecté en enseignant | Dashboard affiché |
| 11 | **Gérer son profil** | Modifier ses informations personnelles | Connecté en enseignant | Profil mis à jour |

### 3.2 Relations include / extend

| Relation | Cas source | Cas cible | Justification |
|---|---|---|---|
| **include** | Activer son compte | Définir son mot de passe | L'activation impose obligatoirement la saisie d'un mot de passe |
| **include** | Déclarer une vacation terminée | Rédiger le compte rendu | Le compte rendu est obligatoire pour valider la déclaration |
| **extend** | Suivre ses paiements | Consulter une fiche de paie | Optionnel : uniquement pour les paiements validés |
| **extend** | Suivre ses paiements | Télécharger un reçu | Optionnel : uniquement pour les paiements encaissés |

---

## 4. Diagramme de Cas d'Utilisation — Comptable

```mermaid
graph LR
    Comptable((Comptable))

    subgraph "Authentification"
        A1["S'authentifier"]
    end

    subgraph "Calcul des Salaires"
        B1["Calculer les salaires mensuels"]
        B1a["Simuler les paiements"]
        B2["Générer les paiements mensuels"]
        B2a["Vérifier le budget"]
        B2b["Notifier les enseignants"]
    end

    subgraph "Gestion des Paiements"
        C1["Valider les décaissements"]
        C2["Gérer les encaissements"]
        C2a["Choisir le mode de paiement"]
    end

    subgraph "Documentation Financière"
        D1["Émettre les fiches de paie"]
        D2["Émettre les reçus"]
    end

    subgraph "Budget et Rapports"
        E1["Gérer le budget mensuel"]
        E2["Consulter le tableau de bord"]
        E3["Consulter l'historique financier"]
        E4["Générer des rapports financiers"]
    end

    subgraph "Communication"
        F1["Utiliser la messagerie"]
        F2["Consulter les notifications"]
    end

    Comptable --> A1
    Comptable --> B1
    Comptable --> B2
    Comptable --> C1
    Comptable --> C2
    Comptable --> D1
    Comptable --> D2
    Comptable --> E1
    Comptable --> E2
    Comptable --> E3
    Comptable --> E4
    Comptable --> F1
    Comptable --> F2

    B1 -.->|extend| B1a
    B2 -.->|include| B2a
    B2 -.->|include| B2b
    C2 -.->|include| C2a
```

### 4.1 Description des cas d'utilisation — Comptable

| # | Cas d'utilisation | Description | Pré-condition | Post-condition |
|---|---|---|---|---|
| 1 | **S'authentifier** | Connexion avec email et mot de passe | Compte comptable actif | Session créée, redirection dashboard |
| 2 | **Calculer les salaires mensuels** | Regrouper les heures validées par enseignant et calculer les montants pour un mois donné | Vacations validées par l'admin | Tableau récapitulatif affiché |
| 3 | **Générer les paiements mensuels** | Créer définitivement les paiements en base pour chaque enseignant du mois sélectionné | Calcul effectué, pas de doublon | Paiements créés, enseignants notifiés |
| 4 | **Valider les décaissements** | Confirmer ou annuler un paiement en attente | Paiement en statut `en_attente` | Statut → `paye` ou `annule` |
| 5 | **Gérer les encaissements** | Rendre un paiement disponible (choix du mode), puis confirmer l'encaissement par l'enseignant | Paiement validé (payé) | Encaissement confirmé, reçu disponible |
| 6 | **Émettre les fiches de paie** | Consulter et imprimer les fiches de paie détaillées des paiements validés | Paiement en statut `paye` | Fiche de paie affichée |
| 7 | **Émettre les reçus** | Générer un reçu d'encaissement pour un paiement encaissé | `statut_encaissement = 'encaisse'` | Reçu imprimable affiché |
| 8 | **Gérer le budget mensuel** | Définir le montant prévu du mois et suivre la consommation en temps réel | Connecté en comptable | Budget enregistré/mis à jour |
| 9 | **Consulter le tableau de bord** | Visualiser le suivi budgétaire, les prévisions et les actions requises | Connecté en comptable | Dashboard affiché |
| 10 | **Consulter l'historique financier** | Parcourir l'ensemble des transactions passées | Connecté en comptable | Historique affiché |
| 11 | **Générer des rapports financiers** | Produire des rapports détaillés par période, enseignant ou catégorie | Connecté en comptable | Rapport généré |
| 12 | **Utiliser la messagerie** | Communiquer avec l'admin et les enseignants | Connecté en comptable | Message envoyé/lu |
| 13 | **Consulter les notifications** | Lire les alertes budgétaires et messages reçus | Connecté en comptable | Notifications consultées |

### 4.2 Relations include / extend

| Relation | Cas source | Cas cible | Justification |
|---|---|---|---|
| **extend** | Calculer les salaires | Simuler les paiements | Mode optionnel : visualiser sans enregistrer |
| **include** | Générer les paiements | Vérifier le budget | Le système vérifie systématiquement le budget lors de la génération |
| **include** | Générer les paiements | Notifier les enseignants | Chaque enseignant est obligatoirement notifié |
| **include** | Gérer les encaissements | Choisir le mode de paiement | Le mode (caisse, banque, mobile money) est obligatoire |

---

*Document généré pour le mémoire de soutenance — Institut Universitaire d'Abidjan (IUA)*
