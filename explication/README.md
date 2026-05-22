# 🎓 GESTION DES VACATIONS — IUA
## Institut Universitaire d'Abidjan
### Application Web de Gestion des Vacations des Enseignants

---

# CHAPITRE I : PRÉSENTATION GÉNÉRALE

## 1.1 Contexte

L'Institut Universitaire d'Abidjan (IUA) est un établissement d'enseignement supérieur qui fait appel à des **enseignants vacataires** pour dispenser certains cours. Ces enseignants sont rémunérés à l'heure selon un taux horaire défini. La gestion de leurs heures de vacation, la planification des cours, le suivi des validations et le calcul des rémunérations constituent un processus complexe nécessitant un outil informatique dédié.

## 1.2 Problématique

Avant l'informatisation, la gestion des vacations à l'IUA était confrontée à plusieurs difficultés majeures :

- **Suivi manuel des heures** : Les heures de vacation étaient enregistrées sur papier, entraînant des erreurs de calcul et des pertes de données
- **Processus de validation lent** : La validation des heures nécessitait des allers-retours physiques entre l'enseignant, l'administration et la comptabilité
- **Calcul des salaires complexe** : Le calcul manuel des rémunérations (heures normales + supplémentaires) était source d'erreurs
- **Absence de traçabilité** : Aucun historique fiable des paiements, validations et activités
- **Communication inefficace** : Les échanges entre les acteurs se faisaient de manière informelle
- **Retards de paiement** : L'absence d'outil centralisé entraînait des retards dans le traitement des rémunérations
- **Pas de visibilité budgétaire** : Difficulté à prévoir et contrôler les dépenses liées aux vacations

## 1.3 Objectifs du projet

### Objectif général
Concevoir et développer une application web complète et sécurisée permettant la gestion intégrale des vacations des enseignants vacataires de l'IUA.

### Objectifs spécifiques
1. Automatiser le suivi des heures de vacation (normales et supplémentaires)
2. Implémenter un workflow de validation multi-niveaux (enseignant → admin → comptable)
3. Automatiser le calcul des rémunérations avec gestion des heures supplémentaires majorées
4. Fournir des tableaux de bord statistiques à chaque acteur du système
5. Mettre en place un système de communication interne (messagerie + notifications)
6. Permettre la génération automatique des fiches de paie et reçus
7. Assurer la traçabilité complète via un journal d'activité
8. Offrir un suivi budgétaire avec alertes de dépassement

## 1.4 Justification du projet

Ce projet se justifie par :
- La nécessité de **moderniser** les processus administratifs de l'IUA
- Le besoin de **fiabiliser** le calcul des rémunérations
- L'importance de la **traçabilité** dans la gestion financière universitaire
- La volonté d'offrir aux enseignants vacataires un **accès transparent** à leurs données
- L'obligation de **contrôler les dépenses** budgétaires liées aux vacations

---

# CHAPITRE II : ÉTUDE DE L'EXISTANT

## 2.1 Situation avant informatisation

| Aspect | Problème identifié |
|---|---|
| Enregistrement des heures | Fiches papier, risque de perte et d'erreur |
| Validation | Circuit physique, lenteur administrative |
| Calcul des salaires | Calcul manuel sur tableur, erreurs fréquentes |
| Communication | Appels téléphoniques, courriers papier |
| Planning | Affichage physique, pas de rappels automatiques |
| Paiements | Traitement au cas par cas, retards |
| Suivi budgétaire | Inexistant ou approximatif |
| Historique | Archives papier difficiles à consulter |

## 2.2 Limites des solutions existantes

Les solutions génériques (tableurs, logiciels RH standards) ne répondent pas aux spécificités du contexte universitaire ivoirien :
- Pas de gestion du concept de « vacation » (intervention ponctuelle)
- Pas de workflow de validation adapté au circuit administratif universitaire
- Pas de gestion des heures supplémentaires avec majoration
- Interface non adaptée au contexte francophone ouest-africain
- Coût prohibitif des solutions commerciales

---

# CHAPITRE III : SOLUTION PROPOSÉE

## 3.1 Description de la solution

**IUA Vacations** est une application web multi-rôles développée sur mesure pour l'IUA. Elle centralise l'ensemble du processus de gestion des vacations dans une interface moderne, intuitive et sécurisée.

## 3.2 Caractéristiques principales

- **Multi-rôles** : Admin, Enseignant vacataire, Comptable
- **Responsive** : Interface adaptée à tous les écrans
- **Temps réel** : Notifications instantanées, calculs automatiques
- **Sécurisée** : Authentification par token, requêtes préparées, hachage des mots de passe
- **Traçable** : Journal d'activité complet avec IP et horodatage
- **Modulaire** : Architecture MVC simplifiée, code maintenable

---

# CHAPITRE IV : ARCHITECTURE DU SYSTÈME

## 4.1 Architecture technique

```
┌─────────────────────────────────────────────────┐
│                   NAVIGATEUR WEB                 │
│         (Chrome, Firefox, Safari, Edge)          │
└────────────────────┬────────────────────────────┘
                     │ HTTP/HTTPS
┌────────────────────┴────────────────────────────┐
│              SERVEUR APACHE (XAMPP)               │
├─────────────────────────────────────────────────┤
│  ┌─────────────────────────────────────────┐    │
│  │           COUCHE PRÉSENTATION            │    │
│  │     HTML5 + CSS3 + JavaScript + AJAX     │    │
│  │     Bootstrap + Chart.js + Font Awesome  │    │
│  └───────────────────┬─────────────────────┘    │
│  ┌───────────────────┴─────────────────────┐    │
│  │           COUCHE MÉTIER (PHP 8.x)        │    │
│  │     config/ | includes/ | actions/       │    │
│  │     api/ | admin/ | enseignant/          │    │
│  │     comptable/                           │    │
│  └───────────────────┬─────────────────────┘    │
│  ┌───────────────────┴─────────────────────┐    │
│  │        COUCHE DONNÉES (MySQL/PDO)        │    │
│  │         Base : iua_vacations             │    │
│  │     Requêtes préparées + Transactions    │    │
│  └─────────────────────────────────────────┘    │
└─────────────────────────────────────────────────┘
```

## 4.2 Architecture applicative (Structure des dossiers)

```
iua-vacations/
├── admin/                    # Module Administrateur
│   ├── dashboard.php         # Tableau de bord admin
│   ├── enseignants.php       # Gestion des enseignants
│   ├── cours.php             # Gestion des cours
│   ├── vacations.php         # Gestion des vacations
│   ├── validation.php        # Validation des vacations
│   ├── emplois_temps.php     # Planification des emplois du temps
│   ├── paiements.php         # Gestion des paiements
│   ├── heures_sup.php        # Gestion des heures supplémentaires
│   ├── comptes.php           # Gestion des comptes utilisateurs
│   ├── messagerie.php        # Messagerie interne
│   ├── notifications.php     # Centre de notifications
│   ├── logs.php              # Journal d'activité
│   ├── rapports.php          # Rapports statistiques
│   ├── rapports_avances.php  # Rapports avancés
│   └── documents.php         # Gestion documentaire
│
├── enseignant/               # Module Enseignant
│   ├── dashboard.php         # Tableau de bord enseignant
│   ├── planning.php          # Mon planning
│   ├── vacations.php         # Mes vacations
│   ├── paiements.php         # Mes paiements
│   ├── heures_sup.php        # Heures supplémentaires
│   ├── messagerie.php        # Messagerie
│   ├── notifications.php     # Notifications
│   ├── demandes.php          # Demandes spéciales
│   └── profil.php            # Mon profil
│
├── comptable/                # Module Comptable
│   ├── dashboard.php         # Dashboard financier
│   ├── paiements.php         # Gestion des paiements
│   ├── calcul_salaires.php   # Calcul et simulation des salaires
│   ├── fiche_paie.php        # Fiches de paie
│   ├── generer_pdf.php       # Génération PDF des fiches
│   ├── recu.php              # Reçus d'encaissement
│   ├── historique.php        # Historique financier
│   ├── rapports.php          # Rapports financiers
│   ├── messagerie.php        # Messagerie
│   └── notifications.php     # Notifications
│
├── api/                      # Endpoints AJAX
│   ├── validation.php        # API de validation des vacations
│   ├── paiements.php         # API de génération mensuelle
│   ├── messages.php          # API messagerie
│   └── notifications.php     # API notifications
│
├── actions/                  # Traitement des formulaires
│   ├── add.php               # Ajout (enseignant, vacation, paiement)
│   ├── edit.php              # Modification
│   └── delete.php            # Suppression
│
├── config/
│   └── database.php          # Configuration BDD + fonctions utilitaires
│
├── includes/
│   ├── auth.php              # Middleware d'authentification
│   ├── header.php            # En-tête HTML commun
│   ├── sidebar.php           # Navigation latérale dynamique
│   └── footer.php            # Pied de page
│
├── assets/
│   ├── css/                  # Feuilles de style
│   └── js/                   # Scripts JavaScript
│
├── database/
│   ├── iua_vacations.sql     # Script de création initial (v2.0)
│   ├── migration_v3.sql      # Migration : workflow + heures sup + scores
│   ├── migration_v3.1_paie.sql
│   ├── migration_v3.2_enseignant.sql
│   ├── migration_v4_comptable.sql  # Budget + double validation
│   ├── migration_admin.sql
│   └── migration_enseignant.sql
│
├── index.php                 # Redirection vers login
├── login.php                 # Page de connexion unifiée
├── logout.php                # Déconnexion
├── activate.php              # Activation de compte enseignant
└── fix_password.php          # Utilitaire de réparation de mot de passe
```

---

# CHAPITRE V : TECHNOLOGIES UTILISÉES

| Technologie | Rôle | Version |
|---|---|---|
| **PHP** | Langage serveur, logique métier | 8.x |
| **MySQL** | Base de données relationnelle | 8.0+ |
| **HTML5** | Structure des pages web | 5 |
| **CSS3** | Mise en forme et animations | 3 |
| **JavaScript** | Interactivité côté client | ES6+ |
| **AJAX** | Communication asynchrone (fetch/XHR) | - |
| **Chart.js** | Graphiques interactifs (barres, camemberts) | 4.x |
| **Bootstrap** | Framework CSS responsive | 5.x |
| **Font Awesome** | Bibliothèque d'icônes | 6.5.1 |
| **Google Fonts (Inter)** | Typographie moderne | - |
| **PDO** | Couche d'abstraction BDD (requêtes préparées) | - |
| **XAMPP** | Serveur local (Apache + MySQL + PHP) | - |

---

# CHAPITRE VI : DESCRIPTION DES ACTEURS

## 6.1 Administrateur

L'administrateur est le **super-utilisateur** du système. Il a accès à toutes les fonctionnalités et supervise l'ensemble du processus. Il crée les comptes, planifie les cours, valide les vacations et supervise les paiements.

**Accès** : 16 pages dédiées dans le dossier `admin/`

## 6.2 Enseignant Vacataire

L'enseignant vacataire est un intervenant externe qui dispense des cours à l'IUA. Il consulte son planning, marque ses cours comme terminés, suit ses paiements et communique avec l'administration.

**Accès** : 9 pages dédiées dans le dossier `enseignant/`

## 6.3 Comptable

Le comptable gère toute la dimension financière : calcul des salaires, génération des paiements, validation des décaissements, émission des fiches de paie et reçus, suivi budgétaire.

**Accès** : 10 pages dédiées dans le dossier `comptable/`

---

# CHAPITRE VII : FONCTIONNALITÉS COMPLÈTES

## 7.1 Fonctionnalités par module

### Module Admin (16 fonctionnalités)
1. Tableau de bord avec statistiques en temps réel
2. Gestion CRUD des enseignants vacataires
3. Gestion CRUD des cours
4. Enregistrement et gestion des vacations
5. Validation unitaire et en masse des vacations
6. Planification des emplois du temps
7. Gestion des paiements
8. Validation des heures supplémentaires
9. Création et gestion des comptes (enseignant + comptable)
10. Activation par token sécurisé
11. Messagerie interne
12. Système de notifications
13. Journal d'activité (logs)
14. Rapports statistiques et avancés
15. Gestion documentaire
16. Gestion des demandes enseignants

### Module Enseignant (9 fonctionnalités)
1. Tableau de bord personnalisé avec score et badges
2. Consultation du planning hebdomadaire
3. Gestion des vacations (marquer terminée + compte rendu)
4. Déclaration d'heures supplémentaires
5. Suivi des paiements et fiches de paie
6. Téléchargement des reçus
7. Messagerie interne
8. Soumission de demandes
9. Gestion du profil

### Module Comptable (10 fonctionnalités)
1. Dashboard financier avec suivi budgétaire
2. Calcul et simulation des salaires
3. Génération automatique des paiements mensuels
4. Validation des décaissements (workflow 3 étapes)
5. Gestion des encaissements
6. Génération des fiches de paie
7. Émission des reçus
8. Historique financier
9. Rapports financiers
10. Messagerie

---

# CHAPITRE VIII : WORKFLOW MÉTIER

## 8.1 Workflow complet d'une vacation

```
ÉTAPE 1 : PLANIFICATION (Admin)
    Admin crée le cours → Assigne un enseignant → Planifie l'emploi du temps

ÉTAPE 2 : RÉALISATION (Enseignant)
    Enseignant consulte son planning → Dispense le cours
    → Marque la vacation comme "terminée" → Rédige le compte rendu

ÉTAPE 3 : VALIDATION (Admin)
    Admin consulte les vacations en attente → Valide ou refuse
    → Notification automatique à l'enseignant → Score recalculé

ÉTAPE 4 : PAIEMENT (Comptable)
    Comptable calcule les salaires → Simule les montants
    → Génère les paiements définitifs → Valide les décaissements

ÉTAPE 5 : ENCAISSEMENT (Comptable)
    Comptable rend l'argent disponible (caisse/banque/mobile)
    → Enseignant notifié → Comptable confirme l'encaissement
    → Reçu et fiche de paie disponibles
```

## 8.2 Diagramme des statuts de vacation

```
                    ┌──────────┐
                    │ Planifié │ (statut_realisation)
                    └────┬─────┘
                         │ Enseignant marque "terminée"
                    ┌────┴─────┐
                    │ Terminé  │ (workflow_statut = 'termine')
                    └────┬─────┘
                    ┌────┴─────┐
              ┌─────┤ En attente│ (validation_statut)
              │     └────┬─────┘
         Admin refuse   Admin valide
              │          │
        ┌─────┴──┐  ┌───┴──────┐
        │Refusée │  │ Validée  │ (workflow = 'valide_admin')
        └────────┘  └────┬─────┘
                         │ Comptable génère le paiement
                    ┌────┴─────┐
                    │  Payée   │ (workflow = 'paye')
                    └──────────┘
```

---

# CHAPITRE IX : GESTION DES HEURES SUPPLÉMENTAIRES

## 9.1 Règles de calcul

| Paramètre | Valeur | Constante |
|---|---|---|
| Seuil heures normales | 8h par vacation | `HEURES_NORMALES_SEUIL` |
| Multiplicateur heures sup | ×1.5 | `TAUX_SUP_MULTIPLICATEUR` |

## 9.2 Exemple de calcul

Pour une vacation de 10h avec un taux horaire de 7 500 FCFA :
- Heures normales : 8h × 7 500 = **60 000 FCFA**
- Heures supplémentaires : 2h × (7 500 × 1.5) = 2h × 11 250 = **22 500 FCFA**
- **Total : 82 500 FCFA**

---

# CHAPITRE X : GESTION FINANCIÈRE

## 10.1 Paiements

Les paiements supportent 3 modes : Caisse (espèces), Banque (virement/chèque), Mobile Money.

Chaque paiement possède une référence unique au format `PAY-YYYY-MM-NNN`.

## 10.2 Budget

Le comptable définit un budget mensuel. Le système compare en temps réel les dépenses au budget prévu et alerte en cas de dépassement.

## 10.3 Fiches de paie

Générées uniquement pour les paiements validés, détaillant heures normales, heures sup, taux et montants.

## 10.4 Reçus

Disponibles uniquement après encaissement effectif, avec zones de signature pour le bénéficiaire et la caisse/banque.

---

# CHAPITRE XI : NOTIFICATIONS ET MESSAGERIE

## 11.1 Notifications automatiques

Le système génère des notifications pour les événements clés : validation, paiement, rappels de cours, alertes budgétaires, activation de compte.

Types : `info`, `success`, `warning`, `danger`

## 11.2 Messagerie interne

Système de messagerie avec : sujet, contenu, statut de lecture, archivage par expéditeur/destinataire, threads de conversation.

---

# CHAPITRE XII : SÉCURITÉ

## 12.1 Authentification

- Connexion unifiée multi-rôle via `login.php`
- Régénération de l'ID de session à chaque connexion (`session_regenerate_id(true)`)
- Redirection automatique selon le rôle
- Système d'activation par token sécurisé (48h d'expiration)

## 12.2 Hachage des mots de passe

```php
$hashedPassword = password_hash($password, PASSWORD_DEFAULT); // bcrypt
password_verify($password, $user['password']); // vérification
```

## 12.3 Protection contre les injections SQL

Toutes les requêtes utilisent des **requêtes préparées PDO** :
```php
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
```

## 12.4 Protection XSS

Les entrées utilisateur sont nettoyées par `htmlspecialchars()` via la fonction `cleanInput()` :
```php
function cleanInput($data) {
    return htmlspecialchars(trim(stripslashes($data)), ENT_QUOTES, 'UTF-8');
}
```

## 12.5 Contrôle d'accès par rôle

Chaque page est protégée par `requireRole()` qui vérifie le rôle de l'utilisateur en session.

## 12.6 Journalisation

Chaque action est enregistrée avec : utilisateur, action, description, adresse IP, horodatage.

---

# CHAPITRE XIII : BASE DE DONNÉES

## 13.1 Tables principales

| Table | Description | Clé primaire |
|---|---|---|
| `enseignants` | Profil métier des enseignants | id (AUTO_INCREMENT) |
| `users` | Comptes d'authentification multi-rôle | id (AUTO_INCREMENT) |
| `cours` | Catalogue des cours | id (AUTO_INCREMENT) |
| `vacations` | Heures de vacation effectuées | id (AUTO_INCREMENT) |
| `emplois_du_temps` | Planning hebdomadaire | id (AUTO_INCREMENT) |
| `paiements` | Historique des paiements | id (AUTO_INCREMENT) |
| `messages` | Messagerie interne | id (AUTO_INCREMENT) |
| `notifications` | Notifications système | id (AUTO_INCREMENT) |
| `activity_logs` | Journal d'activité | id (AUTO_INCREMENT) |
| `enseignant_scores` | Scores de performance | id (AUTO_INCREMENT) |
| `budgets` | Budgets mensuels | id (AUTO_INCREMENT) |

## 13.2 Relations entre tables

- `users.enseignant_id` → `enseignants.id` (1-1)
- `cours.enseignant_id` → `enseignants.id` (N-1)
- `vacations.enseignant_id` → `enseignants.id` (N-1)
- `vacations.cours_id` → `cours.id` (N-1)
- `vacations.validated_by` → `users.id` (N-1)
- `paiements.enseignant_id` → `enseignants.id` (N-1)
- `messages.expediteur_id` → `users.id` (N-1)
- `messages.destinataire_id` → `users.id` (N-1)
- `notifications.user_id` → `users.id` (N-1)
- `activity_logs.user_id` → `users.id` (N-1)

## 13.3 Index de performance

Des index sont créés sur les colonnes fréquemment requêtées : `users(role)`, `users(statut)`, `users(email)`, `messages(destinataire_id, lu)`, `notifications(user_id, lu)`, `vacations(validation_statut)`, `vacations(enseignant_id, date_vacation)`, `paiements(enseignant_id, annee, mois)`, `activity_logs(user_id, created_at)`.

---

# CHAPITRE XIV : DIFFICULTÉS RENCONTRÉES

1. **Gestion du workflow multi-étapes** : Concevoir un workflow cohérent entre 3 acteurs avec des statuts interdépendants
2. **Calcul des heures supplémentaires** : Implémenter une logique de seuil automatique avec majoration
3. **Système de tokens d'activation** : Assurer la sécurité et l'expiration des tokens
4. **Interface responsive** : Adapter les tableaux de données complexes aux petits écrans
5. **Performance des requêtes** : Optimiser les requêtes agrégées pour le dashboard
6. **Gestion budgétaire temps réel** : Synchroniser le budget avec les paiements en cours

---

# CHAPITRE XV : SOLUTIONS APPORTÉES

1. **Workflow** : Implémentation d'un champ `workflow_statut` avec 4 états (`brouillon`, `termine`, `valide_admin`, `paye`)
2. **Heures sup** : Constantes configurables + calcul automatique via `calculateVacationAmounts()`
3. **Tokens** : Génération cryptographique (`random_bytes`) + expiration 48h + validation côté serveur
4. **Responsive** : Tables avec scroll horizontal + media queries + sidebar rétractable
5. **Performance** : Index SQL ciblés + pagination côté serveur + requêtes optimisées
6. **Budget** : Table `budgets` dédiée + calcul temps réel + alertes automatiques

---

# CHAPITRE XVI : PERSPECTIVES D'AMÉLIORATION

1. **Envoi d'emails automatiques** pour l'activation des comptes et les notifications
2. **Export PDF natif** des fiches de paie via une bibliothèque comme TCPDF ou DOMPDF
3. **Application mobile** (React Native ou Flutter) pour les enseignants
4. **API RESTful complète** pour l'intégration avec d'autres systèmes (ERP universitaire)
5. **Système de présence QR Code** pour confirmer automatiquement les vacations
6. **Tableau de bord BI** avec des analyses prédictives
7. **Intégration Mobile Money** (Orange Money, MTN MoMo) pour les paiements automatiques
8. **Module de gestion des contrats** pour les enseignants vacataires
9. **Système de backup automatique** de la base de données
10. **Authentification à deux facteurs (2FA)** pour renforcer la sécurité

---

# CHAPITRE XVII : CONCLUSION GÉNÉRALE

Le projet **IUA Vacations** répond de manière complète et professionnelle à la problématique de gestion des vacations dans un contexte universitaire. L'application développée couvre l'ensemble du cycle de vie d'une vacation : de la planification à l'encaissement, en passant par la validation et le calcul automatique des rémunérations.

Les principaux apports du système sont :

- **L'automatisation** des processus manuels fastidieux
- **La traçabilité** complète de chaque action dans le système
- **La transparence** offerte aux enseignants sur leurs heures et paiements
- **Le contrôle budgétaire** en temps réel pour la direction
- **La communication** fluide entre tous les acteurs via la messagerie et les notifications
- **La sécurité** des données grâce aux bonnes pratiques de développement web

Ce projet constitue une base solide pouvant être étendue avec des fonctionnalités avancées telles que l'intégration de paiements mobiles, l'envoi d'emails automatiques ou encore le développement d'une application mobile compagnon.

---

*Mémoire de fin d'études — Institut Universitaire d'Abidjan (IUA) — Système de Gestion des Vacations v3.0*
