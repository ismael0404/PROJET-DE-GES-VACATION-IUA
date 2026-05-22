# 📋 Documentation Fonctionnelle — Module Administrateur

## Institut Universitaire d'Abidjan — Système de Gestion des Vacations

---

## 1. Introduction et Rôle de l'Administrateur

### 1.1 Objectif du module

Le module Administrateur constitue le **centre névralgique** du système de gestion des vacations de l'IUA. L'administrateur dispose d'un contrôle total sur l'ensemble des processus métier : gestion des enseignants vacataires, planification des cours, validation des heures de vacation, suivi des paiements, communication interne et supervision globale de l'activité académique.

### 1.2 Rôle de l'Administrateur

L'Administrateur est l'acteur principal du système. Son rôle est de :

- **Superviser** l'ensemble du processus de gestion des vacations
- **Gérer** les enseignants vacataires (ajout, modification, désactivation)
- **Créer** et administrer les comptes utilisateurs (enseignants et comptables)
- **Planifier** les cours, les emplois du temps et les vacations
- **Valider** les heures de vacation effectuées par les enseignants
- **Contrôler** les paiements et la génération des fiches de paie
- **Valider** les demandes d'heures supplémentaires
- **Communiquer** avec les enseignants et le comptable via la messagerie interne
- **Suivre** l'activité du système via les logs et les tableaux de bord statistiques
- **Générer** des rapports financiers et académiques

### 1.3 Interactions avec les autres acteurs

| Acteur | Nature de l'interaction |
|---|---|
| **Enseignant vacataire** | L'admin crée son compte, planifie ses cours, valide ses heures, communique via messagerie et notifications |
| **Comptable** | L'admin supervise les paiements, transmet les vacations validées au comptable pour traitement financier |
| **Système** | Le système génère automatiquement des notifications, des logs d'activité et des calculs de scores |

---

## 2. Tableau de Bord Administrateur

### 2.1 Vue d'ensemble

Le dashboard admin (`admin/dashboard.php`) est la page d'accueil de l'administrateur. Il offre une **vue consolidée** de l'ensemble des indicateurs clés du système.

### 2.2 Cartes statistiques principales

Le tableau de bord affiche quatre indicateurs majeurs :

| Indicateur | Description | Source de données |
|---|---|---|
| **Enseignants actifs** | Nombre total d'enseignants avec le statut `actif` | Table `enseignants` |
| **Heures effectuées** | Cumul total des heures de vacation avec statut `effectuee` | Table `vacations` |
| **Heures supplémentaires** | Cumul des heures supplémentaires calculées | Colonne `heures_supplementaires` |
| **Paiements effectués** | Montant total des paiements avec statut `paye` (en FCFA) | Table `paiements` |

### 2.3 Alertes en cours

Le système affiche des alertes cliquables pour les éléments nécessitant une action :

- 🟡 **Vacations à valider** : Nombre de vacations avec `validation_statut = 'en_attente'`
- 🔵 **Comptes en attente** : Nombre d'utilisateurs avec `statut = 'en_attente'`
- 🟠 **Paiements en attente** : Nombre de paiements avec `statut = 'en_attente'`
- 🟢 **Validées ce mois** : Nombre de vacations validées pour le mois en cours

### 2.4 Graphiques interactifs (Chart.js)

#### Graphique Heures par Mois (Normales vs Supplémentaires)
- **Type** : Barres empilées (stacked bar chart)
- **Données** : 6 derniers mois
- **Datasets** : Heures normales (bleu) + Heures supplémentaires (orange)
- **Technologie** : Chart.js v4

### 2.5 Classement Top 5 Enseignants

Le tableau de bord affiche un classement des 5 enseignants les plus actifs, basé sur :
- Le total d'heures effectuées
- Le score de performance (calculé automatiquement sur 100 points)

### 2.6 Tableaux de données rapides

- **Dernières vacations** : Les 5 dernières vacations avec enseignant, cours, date, durée et statut workflow
- **Derniers paiements** : Les 5 derniers paiements avec montant et statut

---

## 3. Gestion des Enseignants Vacataires

### 3.1 Liste des enseignants (`admin/enseignants.php`)

L'admin peut consulter la liste complète des enseignants vacataires avec :
- **Recherche** par nom, prénom, email ou spécialité
- **Pagination** (10 éléments par page)
- **Informations affichées** : Nom complet, email, téléphone, spécialité, taux horaire (FCFA), statut

### 3.2 Ajout d'un enseignant

L'ajout se fait via une modale (formulaire modal) avec les champs :

| Champ | Type | Obligatoire | Description |
|---|---|---|---|
| Nom | Texte | ✅ | Nom de famille (ex: KONE) |
| Prénom | Texte | ✅ | Prénom (ex: Amadou) |
| Email | Email | ✅ | Adresse email unique |
| Téléphone | Texte | ❌ | Numéro de téléphone |
| Spécialité | Texte | ❌ | Domaine d'enseignement |
| Taux horaire | Nombre | ✅ | Rémunération horaire en FCFA (défaut: 5 000) |

**Logique métier** :
1. L'admin remplit le formulaire
2. L'enseignant est inséré dans la table `enseignants` avec statut `actif`
3. Un log d'activité est enregistré
4. L'enseignant n'a **pas encore de compte utilisateur** à ce stade

### 3.3 Modification d'un enseignant

L'admin peut modifier toutes les informations d'un enseignant via une modale pré-remplie. Le statut peut être changé entre `actif` et `inactif`.

### 3.4 Suppression d'un enseignant

La suppression est protégée par une confirmation JavaScript. La suppression en cascade (`ON DELETE CASCADE`) supprime automatiquement les vacations et paiements associés.

---

## 4. Gestion des Comptes Utilisateurs

### 4.1 Vue d'ensemble (`admin/comptes.php`)

La page de gestion des comptes permet de :
- Visualiser tous les comptes avec leur rôle, statut et dernière connexion
- Créer des comptes enseignant (via activation par token)
- Créer des comptes comptable (avec mot de passe direct)
- Activer/désactiver des comptes
- Réinitialiser les mots de passe
- Supprimer des comptes

### 4.2 Statistiques rapides

Le haut de page affiche :
- Total comptes
- Comptes actifs
- Comptes en attente
- Enseignants sans compte

### 4.3 Création d'un compte enseignant

**Workflow d'activation** :

```
Admin crée le compte → Génération d'un token d'activation (64 caractères)
→ Lien d'activation généré (valide 48h)
→ L'enseignant ouvre le lien → Définit son mot de passe
→ Compte activé (statut: actif) → Admins notifiés
```

**Détails techniques** :
- Le token est généré par `bin2hex(random_bytes(32))`
- L'expiration est fixée à 48 heures
- Le mot de passe est haché avec `password_hash()` (algorithme `PASSWORD_DEFAULT` = bcrypt)
- L'activation notifie automatiquement tous les administrateurs

### 4.4 Création d'un compte comptable

Contrairement à l'enseignant, le compte comptable est créé directement avec un mot de passe haché. L'admin fournit : nom, prénom, email et mot de passe.

### 4.5 Actions sur les comptes

| Action | Description |
|---|---|
| **Activer** | Passe le statut de `inactif` ou `en_attente` à `actif` |
| **Désactiver** | Passe le statut de `actif` à `inactif` (l'utilisateur ne peut plus se connecter) |
| **Réinitialiser mot de passe** | Génère un nouveau token d'activation (48h) |
| **Supprimer** | Suppression définitive du compte (protégée par confirmation) |

> **Note de sécurité** : L'admin ne peut pas modifier ni supprimer son propre compte.

---

## 5. Gestion des Cours

### 5.1 Liste des cours (`admin/cours.php`)

L'admin gère le catalogue des cours avec :
- Code du cours (unique, ex: INF101)
- Intitulé (ex: Algorithmique)
- Description
- Volume horaire
- Coefficient
- Niveau (ex: Licence 1, Licence 2)
- Filière (ex: Informatique, Sciences)
- Enseignant responsable (clé étrangère vers `enseignants`)

### 5.2 Attribution des cours

Chaque cours peut être attribué à un enseignant vacataire. Cette attribution détermine qui peut effectuer des vacations pour ce cours.

---

## 6. Gestion des Vacations

### 6.1 Enregistrement des vacations (`admin/vacations.php`)

L'admin peut enregistrer manuellement une vacation avec :

| Champ | Description |
|---|---|
| Enseignant | Sélection parmi les enseignants actifs |
| Cours | Sélection parmi les cours disponibles |
| Date | Date de la vacation |
| Heure début / fin | Créneau horaire |
| Durée | Nombre d'heures (pas de 0.5) |
| Description | Contenu du cours dispensé |

### 6.2 Calcul automatique des heures

Le système distingue automatiquement :
- **Heures normales** : `min(durée, 8)` (seuil de 8h/jour)
- **Heures supplémentaires** : `max(durée - 8, 0)`
- **Taux horaire supplémentaire** : `taux_horaire × 1.5` (multiplicateur)
- **Montant total** : `(heures_normales × taux) + (heures_sup × taux_sup)`

### 6.3 Filtrage et recherche

- Recherche par nom d'enseignant, prénom ou intitulé de cours
- Filtre par mois (input type month)
- Pagination avec 10 résultats par page

### 6.4 Statuts de vacation

| Statut | Description |
|---|---|
| `effectuee` | Vacation réalisée |
| `annulee` | Vacation annulée |
| `reportee` | Vacation reportée à une date ultérieure |

---

## 7. Validation des Vacations (Workflow)

### 7.1 Processus de validation (`admin/validation.php`)

La validation est l'étape clé du workflow. L'admin doit valider (ou refuser) chaque vacation déclarée par un enseignant avant qu'elle ne puisse être payée.

### 7.2 Workflow complet des vacations

```
Brouillon → Enseignant marque "terminée" → Terminé
→ Admin valide → Validé (valide_admin)
→ Comptable génère le paiement → Payé

OU

→ Admin refuse → Brouillon (avec commentaire)
```

### 7.3 Filtres de validation

- **Par statut** : En attente, Validées, Refusées, Toutes
- **Par enseignant** : Sélection dans une liste déroulante

### 7.4 Actions de validation

| Action | Effet |
|---|---|
| **Valider** (✓) | `validation_statut = 'validee'`, `workflow_statut = 'valide_admin'`, enregistrement du validateur et de la date |
| **Refuser** (✗) | `validation_statut = 'refusee'`, `workflow_statut = 'brouillon'`, prompt pour saisir la raison du refus |
| **Tout valider** | Validation en masse de toutes les vacations en attente |

### 7.5 Notifications automatiques

Chaque action de validation génère :
- Une **notification** pour l'enseignant concerné (type `success` pour validation, `warning` pour refus)
- Un **log d'activité** avec détails de l'action
- Un **recalcul du score** de l'enseignant (`calculateEnseignantScore()`)

---

## 8. Gestion des Heures Supplémentaires

### 8.1 Module heures sup (`admin/heures_sup.php`)

L'admin peut :
- Visualiser les demandes d'heures supplémentaires
- Valider ou refuser les demandes
- Le badge dans la sidebar indique le nombre de demandes en attente

### 8.2 Logique de calcul

- **Seuil** : 8 heures par vacation (constante `HEURES_NORMALES_SEUIL`)
- **Multiplicateur** : ×1.5 (constante `TAUX_SUP_MULTIPLICATEUR`)
- Au-delà de 8h, les heures sont automatiquement classées comme supplémentaires

---

## 9. Gestion des Paiements

### 9.1 Liste des paiements (`admin/paiements.php`)

L'admin peut :
- Consulter l'historique complet des paiements
- Filtrer par statut (en_attente, payé, annulé)
- Rechercher par nom d'enseignant ou référence
- Créer un nouveau paiement manuellement

### 9.2 Informations d'un paiement

| Champ | Description |
|---|---|
| Référence | Code unique (ex: PAY-2026-001) |
| Enseignant | Bénéficiaire du paiement |
| Période | Mois + Année |
| Total heures | Nombre d'heures cumulées |
| Taux horaire | Taux appliqué (FCFA) |
| Montant total | Calcul automatique |
| Mode de paiement | Virement, Chèque, Espèces, Mobile Money |
| Statut | en_attente / payé / annulé |
| Date de paiement | Date effective du paiement |

### 9.3 Calcul automatique du montant

Lors de la création d'un paiement, le taux horaire est automatiquement rempli en fonction de l'enseignant sélectionné. Le montant total est calculé en temps réel (JavaScript) : `montant = total_heures × taux_horaire`.

---

## 10. Gestion des Emplois du Temps

### 10.1 Planification (`admin/emplois_temps.php`)

L'admin planifie les cours de chaque enseignant avec :
- Enseignant et cours associé
- Jour de la semaine (Lundi à Samedi)
- Créneau horaire (heure début / fin)
- Salle de cours
- Semestre et année académique

### 10.2 Impact sur l'enseignant

Les emplois du temps planifiés apparaissent automatiquement dans le **dashboard et planning** de l'enseignant concerné, avec génération de rappels automatiques pour les cours du jour.

---

## 11. Gestion Documentaire

### 11.1 Documents (`admin/documents.php`)

L'admin peut gérer les documents associés au système (contrats, attestations, justificatifs, etc.).

---

## 12. Rapports et Statistiques

### 12.1 Rapports standards (`admin/rapports.php`)

Génération de rapports détaillés avec :
- Vue par période (mois, année)
- Statistiques par enseignant
- Synthèse financière
- Graphiques Chart.js

### 12.2 Rapports avancés (`admin/rapports_avances.php`)

Des rapports plus complexes avec des filtres avancés et des exports.

---

## 13. Messagerie Interne

### 13.1 Fonctionnement (`admin/messagerie.php`)

La messagerie interne permet à l'admin de :
- **Envoyer** des messages à n'importe quel utilisateur du système
- **Recevoir** des messages des enseignants et du comptable
- **Archiver** les messages envoyés et reçus
- **Suivre** le statut de lecture (lu / non lu)
- **Répondre** dans un fil de discussion (threads)

### 13.2 Structure des messages

| Champ | Description |
|---|---|
| Expéditeur | ID de l'utilisateur qui envoie |
| Destinataire | ID de l'utilisateur destinataire |
| Sujet | Objet du message |
| Contenu | Corps du message (texte) |
| Lu | Indicateur de lecture (0/1) |
| Date de lecture | Horodatage de la première lecture |

---

## 14. Notifications

### 14.1 Système de notifications (`admin/notifications.php`)

Les notifications sont générées automatiquement par le système lors d'événements clés :

| Événement | Type | Exemple |
|---|---|---|
| Nouvelle vacation déclarée | `info` | "M. KONE a déclaré 4h de vacation en Développement Web" |
| Vacations en attente | `warning` | "8 vacations sont en attente de validation" |
| Compte activé | `success` | "Amadou KONE a activé son compte" |
| Alerte budget | `warning` | "La génération des salaires fait dépasser le budget" |

### 14.2 Compteur de notifications

Le header affiche en permanence le nombre de notifications non lues, avec une icône de cloche et un badge.

---

## 15. Journal d'Activité (Logs)

### 15.1 Suivi des actions (`admin/logs.php`)

Chaque action significative dans le système est automatiquement enregistrée :

| Action | Icône | Description |
|---|---|---|
| `connexion` | 🔑 | Connexion d'un utilisateur |
| `deconnexion` | 🚪 | Déconnexion |
| `validation` | ✅ | Validation d'une vacation |
| `validation_masse` | ✅✅ | Validation en masse |
| `refus` | ❌ | Refus d'une vacation |
| `paiement` | 💰 | Action de paiement |
| `vacation` | ⏰ | Déclaration de vacation |
| `ajout_enseignant` | 👤+ | Ajout d'un enseignant |
| `modification` | ✏️ | Modification de données |
| `suppression` | 🗑️ | Suppression de données |
| `message` | 📧 | Envoi d'un message |

### 15.2 Informations enregistrées

Chaque log contient :
- L'utilisateur ayant effectué l'action
- L'action réalisée
- L'entité concernée (type + ID)
- Une description détaillée
- L'adresse IP
- L'horodatage

---

## 16. Sécurité et Contrôle d'Accès

### 16.1 Mécanisme d'authentification

- L'accès à toutes les pages admin est protégé par `requireRole(['admin'])`
- Le middleware `auth.php` vérifie la session et le rôle de l'utilisateur
- En cas d'accès non autorisé, l'utilisateur est redirigé vers son dashboard avec un message d'erreur

### 16.2 Protection des données

- **Entrées utilisateur** : Nettoyées par `cleanInput()` (trim, stripslashes, htmlspecialchars)
- **Requêtes SQL** : Protégées contre les injections SQL via les requêtes préparées PDO
- **Sessions** : Régénération de l'ID de session à la connexion (`session_regenerate_id(true)`)
- **Mots de passe** : Hachés avec `password_hash()` (bcrypt)

---

## 17. Synthèse du Workflow Admin

```
┌─────────────────────────────────────────────────────────────┐
│                    WORKFLOW ADMIN COMPLET                     │
├─────────────────────────────────────────────────────────────┤
│                                                               │
│  1. PRÉPARATION                                               │
│     ├── Ajouter les enseignants vacataires                    │
│     ├── Créer les cours (code, intitulé, volume)              │
│     ├── Créer les comptes utilisateurs                        │
│     └── Planifier les emplois du temps                        │
│                                                               │
│  2. SUIVI QUOTIDIEN                                           │
│     ├── Consulter le tableau de bord                          │
│     ├── Vérifier les alertes (vacations, comptes, paiements)  │
│     ├── Lire les notifications et messages                    │
│     └── Consulter les logs d'activité                         │
│                                                               │
│  3. VALIDATION                                                │
│     ├── Examiner les vacations en attente                     │
│     ├── Valider ou refuser les vacations                      │
│     ├── Valider les demandes d'heures supplémentaires         │
│     └── Transmettre les vacations validées au comptable       │
│                                                               │
│  4. SUPERVISION FINANCIÈRE                                    │
│     ├── Superviser les paiements                              │
│     ├── Consulter les rapports financiers                     │
│     └── Vérifier les alertes budgétaires                      │
│                                                               │
│  5. COMMUNICATION                                             │
│     ├── Envoyer des messages aux enseignants/comptable        │
│     ├── Répondre aux demandes                                 │
│     └── Gérer les documents                                   │
│                                                               │
└─────────────────────────────────────────────────────────────┘
```

---

*Document généré pour le mémoire de soutenance — Institut Universitaire d'Abidjan (IUA) — Système de Gestion des Vacations v3.0*
