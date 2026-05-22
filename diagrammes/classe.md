# 📐 Diagramme de Classes — IUA Vacations

## Institut Universitaire d'Abidjan — Système de Gestion des Vacations

---

## 1. Diagramme de Classes Complet

```mermaid
classDiagram

    class Utilisateur {
+id : int
+nom : String
+prenom : String
+email : String
+mot_de_passe : String
+role : String
+statut : String
+token_activation : String
+enseignant_id : int
+derniere_connexion : DateTime
+seConnecter() : Boolean
+seDeconnecter() : void
+activerCompte() : Boolean
    }

    class Enseignant {
        +id : int
        +nom : String
        +prenom : String
        +email : String
+telephone : String
+specialite : String
+taux_horaire : Decimal
+statut : String
+obtenirCours() : Liste
+obtenirVacations() : Liste
+obtenirPaiements() : Liste
+obtenirScore() : Score
    }

    class Cours {
+id : int
+code_cours : String
+intitule : String
+volume_horaire : int
+niveau : String
+filiere : String
+enseignant_id : int
+obtenirEnseignant() : Enseignant
+obtenirVacations() : Liste
    }

    class Vacation {
+id : int
+enseignant_id : int
+cours_id : int
+date_vacation : Date
+heure_debut : Time
+heure_fin : Time
+duree_heures : Decimal
+heures_normales : Decimal
+heures_supplementaires : Decimal
+montant_total : Decimal
+statut_validation : String
+workflow_statut : String
+compte_rendu : String
+valide_par : int
        +calculerMontant() : Decimal
        +valider() : Boolean
        +refuser() : Boolean
        +marquerTerminee() : Boolean
    }

    class EmploiDuTemps {
+id : int
+enseignant_id : int
+cours_id : int
+jour : String
+heure_debut : Time
+heure_fin : Time
+salle : String
    }

    class Paiement {
+id : int
+enseignant_id : int
+mois : String
+annee : int
+total_heures : Decimal
+total_heures_sup : Decimal
+montant_total : Decimal
+reference : String
+statut : String
+statut_encaissement : String
+mode_paiement : String
+date_paiement : Date
+validerPaiement() : Boolean
+rendreDisponible() : Boolean
+confirmerEncaissement() : Boolean
+genererRecu() : String
    }

    class HeureSup {
+id : int
+enseignant_id : int
+date : Date
+heures : Decimal
+motif : String
+statut : String
    }



    class Budget {
+id : int
+mois : String
+annee : int
+montant_prevu : Decimal
+montant_depense : Decimal
+obtenirPourcentage() : Decimal
+estDepasse() : Boolean
    }

    class Message {
+id : int
+expediteur_id : int
+destinataire_id : int
+sujet : String
+contenu : String
+lu : Boolean
+thread_id : int
+marquerLu() : void
+repondre() : Message
    }

    class Notification {
+id : int
+utilisateur_id : int
+type : String
+titre : String
+contenu : String
+lu : Boolean
+marquerLue() : void
    }

    class JournalActivite {
+id : int
+utilisateur_id : int
+action : String
+description : String
+adresse_ip : String
+date_creation : DateTime
    }

    %% ══════════════════════════════════════
    %% ACTEURS (Spécialisations d'Utilisateur)
    %% ══════════════════════════════════════

    class Administrateur {
        <<acteur>>
        +gererEnseignants() : void
        +gererCours() : void
        +validerVacations() : void
        +gererComptes() : void
        +consulterLogs() : void
    }

    class EnseignantVacataire {
        <<acteur>>
        +consulterPlanning() : void
        +declarerVacation() : void
        +consulterPaiements() : void
        +soumettreHeuresSup() : void
    }

    class ComptableFinancier {
        <<acteur>>
        +calculerSalaires() : void
        +genererPaiements() : void
        +gererBudget() : void
        +emettreRecus() : void
    }

    %% ══════════════════════════════════════
    %% HÉRITAGE : Acteurs → Utilisateur
    %% ══════════════════════════════════════

    Utilisateur <|-- Administrateur : hérite
    Utilisateur <|-- EnseignantVacataire : hérite
    Utilisateur <|-- ComptableFinancier : hérite

    %% ══════════════════════════════════════
    %% ASSOCIATIONS ENTRE CLASSES MÉTIER
    %% ══════════════════════════════════════

    Utilisateur "1" -- "0..1" Enseignant : est lié à >
    Enseignant "1" -- "0..*" Cours : enseigne >
    Enseignant "1" -- "0..*" Vacation : effectue >
    Enseignant "1" -- "0..*" Paiement : reçoit >
    Enseignant "1" -- "0..*" EmploiDuTemps : possède >
    Enseignant "1" -- "1" ScoreEnseignant : évalué par >
    Enseignant "1" -- "0..*" HeureSup : déclare >

    Cours "1" -- "0..*" Vacation : concerne >
    Cours "1" -- "0..*" EmploiDuTemps : planifié dans >

    Utilisateur "1" -- "0..*" Message : envoie >
    Utilisateur "1" -- "0..*" Message : reçoit >
    Utilisateur "1" -- "0..*" Notification : reçoit >
    Utilisateur "1" -- "0..*" JournalActivite : génère >

    Message "1" -- "0..*" Message : réponse à >

    %% ══════════════════════════════════════
    %% RELATIONS SPÉCIFIQUES ADMINISTRATEUR
    %% ══════════════════════════════════════

    Administrateur "1" -- "0..*" Enseignant : gère >
    Administrateur "1" -- "0..*" Cours : administre >
    Administrateur "1" -- "0..*" Vacation : valide / refuse >
    Administrateur "1" -- "0..*" HeureSup : valide >
    Administrateur "1" -- "0..*" Utilisateur : crée les comptes >
    Administrateur "1" -- "0..*" EmploiDuTemps : planifie >

    %% ══════════════════════════════════════
    %% RELATIONS SPÉCIFIQUES COMPTABLE
    %% ══════════════════════════════════════

    ComptableFinancier "1" -- "0..*" Paiement : génère et valide >
    ComptableFinancier "1" -- "0..*" Budget : définit et suit >
    ComptableFinancier "1" -- "0..*" Paiement : émet reçu >
```

---

## 2. Légende

| Symbole | Signification |
|---|---|
| `──` (trait plein) | Association |
| `<\|--` | Héritage (généralisation) |
| `1 -- 0..*` | Cardinalité : un vers plusieurs |
| `1 -- 1` | Cardinalité : un vers un |
| `1 -- 0..1` | Cardinalité : un vers zéro ou un |
| `<<acteur>>` | Stéréotype acteur du système |
| `>` | Sens de lecture de l'association |

---

## 3. Description des Associations

| Association | Classe source | Classe cible | Cardinalité | Nom | Description |
|---|---|---|---|---|---|
| 1 | Utilisateur | Enseignant | 1 → 0..1 | **est lié à** | Seul un utilisateur de rôle `enseignant` possède un lien vers le profil enseignant |
| 2 | Enseignant | Cours | 1 → 0..* | **enseigne** | Un enseignant peut être responsable de plusieurs cours |
| 3 | Enseignant | Vacation | 1 → 0..* | **effectue** | Un enseignant effectue plusieurs vacations (suppression en cascade) |
| 4 | Cours | Vacation | 1 → 0..* | **concerne** | Chaque vacation est liée à un cours précis |
| 5 | Enseignant | Paiement | 1 → 0..* | **reçoit** | Un enseignant reçoit un paiement par mois travaillé |
| 6 | Enseignant | EmploiDuTemps | 1 → 0..* | **possède** | Un enseignant a plusieurs créneaux dans son emploi du temps |
| 7 | Cours | EmploiDuTemps | 1 → 0..* | **planifié dans** | Un cours est planifié dans un ou plusieurs créneaux |
| 8 | Enseignant | ScoreEnseignant | 1 → 1 | **évalué par** | Chaque enseignant a un unique score de performance |
| 9 | Enseignant | HeureSup | 1 → 0..* | **déclare** | Un enseignant peut déclarer des heures supplémentaires |
| 10 | Utilisateur | Message | 1 → 0..* | **envoie / reçoit** | Double association : expéditeur et destinataire |
| 11 | Utilisateur | Notification | 1 → 0..* | **reçoit** | Les notifications sont destinées à un utilisateur |
| 12 | Utilisateur | JournalActivite | 1 → 0..* | **génère** | Chaque action est tracée avec l'ID de l'utilisateur |
| 13 | Message | Message | 1 → 0..* | **réponse à** | Auto-référence pour les fils de discussion (threads) |
| 14 | Administrateur | Enseignant | 1 → 0..* | **gère** | L'admin crée, modifie et désactive les enseignants |
| 15 | Administrateur | Cours | 1 → 0..* | **administre** | L'admin crée et attribue les cours aux enseignants |
| 16 | Administrateur | Vacation | 1 → 0..* | **valide / refuse** | L'admin approuve ou rejette les heures déclarées |
| 17 | Administrateur | HeureSup | 1 → 0..* | **valide** | L'admin valide les demandes d'heures supplémentaires |
| 18 | Administrateur | Utilisateur | 1 → 0..* | **crée les comptes** | L'admin crée les comptes enseignant et comptable |
| 19 | Administrateur | EmploiDuTemps | 1 → 0..* | **planifie** | L'admin planifie les emplois du temps des enseignants |
| 20 | ComptableFinancier | Paiement | 1 → 0..* | **génère et valide** | Le comptable crée et valide les paiements mensuels |
| 21 | ComptableFinancier | Budget | 1 → 0..* | **définit et suit** | Le comptable définit le budget et surveille la consommation |
| 22 | ComptableFinancier | Paiement | 1 → 0..* | **émet reçu** | Le comptable gère l'encaissement et émet les reçus |

---

## 4. Explication de l'Héritage (Acteurs)

Les trois acteurs du système sont modélisés comme des **spécialisations** de la classe `Utilisateur` :

```
                    ┌──────────────┐
                    │ Utilisateur  │
                    │ (classe mère)│
                    └──────┬───────┘
                           │
            ┌──────────────┼──────────────┐
            │              │              │
   ┌────────┴─────┐ ┌─────┴──────┐ ┌─────┴──────────┐
   │Administrateur│ │ Enseignant │ │   Comptable    │
   │  (role=admin)│ │  Vacataire │ │   Financier    │
   │              │ │(role=ens.) │ │(role=comptable)│
   └──────────────┘ └────────────┘ └────────────────┘
```

**Mécanisme technique** : La distinction entre les acteurs est faite par le champ `role` de la table `users` (valeurs : `admin`, `enseignant`, `comptable`). Il ne s'agit pas de tables séparées mais d'un **héritage par discrimination** (single table inheritance).

- **Administrateur** : Accès complet. Gère enseignants, cours, valide les vacations, supervise les paiements, consulte les logs.
- **Enseignant Vacataire** : Accès limité à son espace. Consulte son planning, déclare ses vacations, suit ses paiements.
- **Comptable Financier** : Accès financier. Calcule les salaires, génère les paiements, gère le budget, émet les reçus.

---

## 5. Dictionnaire de Données

### Table `utilisateurs` (users)

| Attribut | Type | Description |
|---|---|---|
| id | INT (PK) | Identifiant unique |
| nom | VARCHAR(100) | Nom de famille |
| prenom | VARCHAR(100) | Prénom |
| email | VARCHAR(150) | Email de connexion (unique) |
| mot_de_passe | VARCHAR(255) | Hash bcrypt |
| role | ENUM | admin / enseignant / comptable |
| statut | ENUM | actif / inactif / en_attente |
| token_activation | VARCHAR(255) | Token sécurisé 64 hex |
| enseignant_id | INT (FK) | Lien vers profil enseignant |

### Table `enseignants`

| Attribut | Type | Description |
|---|---|---|
| id | INT (PK) | Identifiant unique |
| nom, prenom | VARCHAR | Identité |
| email | VARCHAR(150) | Email unique |
| specialite | VARCHAR(150) | Domaine d'expertise |
| taux_horaire | DECIMAL(10,2) | Rémunération horaire (FCFA) |
| statut | ENUM | actif / inactif |

### Table `vacations`

| Attribut | Type | Description |
|---|---|---|
| id | INT (PK) | Identifiant unique |
| enseignant_id | INT (FK) | Enseignant concerné |
| cours_id | INT (FK) | Cours dispensé |
| duree_heures | DECIMAL(5,2) | Durée totale |
| heures_normales | DECIMAL(5,2) | min(durée, 8) |
| heures_supplementaires | DECIMAL(5,2) | max(durée - 8, 0) |
| montant_total | DECIMAL(12,2) | Montant calculé |
| statut_validation | ENUM | en_attente / validee / refusee |
| workflow_statut | ENUM | brouillon / termine / valide_admin / paye |

### Table `paiements`

| Attribut | Type | Description |
|---|---|---|
| id | INT (PK) | Identifiant unique |
| enseignant_id | INT (FK) | Bénéficiaire |
| montant_total | DECIMAL(12,2) | Montant en FCFA |
| reference | VARCHAR(50) | Code unique PAY-YYYY-NNN |
| statut | ENUM | en_attente / paye / annule |
| statut_encaissement | ENUM | non_encaisse / en_attente / encaisse |
| mode_paiement | ENUM | caisse / banque / mobile_money |

### Table `budgets`

| Attribut | Type | Description |
|---|---|---|
| id | INT (PK) | Identifiant unique |
| mois | VARCHAR(20) | Nom du mois |
| annee | INT | Année |
| montant_prevu | DECIMAL(12,2) | Budget alloué |
| montant_depense | DECIMAL(12,2) | Dépenses réelles |

---

*Document généré pour le mémoire de soutenance — Institut Universitaire d'Abidjan (IUA)*
