# 📋 Documentation Fonctionnelle — Module Enseignant Vacataire

## Institut Universitaire d'Abidjan — Système de Gestion des Vacations

---

## 1. Introduction et Rôle de l'Enseignant Vacataire

### 1.1 Objectif du module

Le module Enseignant constitue l'**espace personnel** dédié aux enseignants vacataires de l'IUA. Il leur permet de consulter leur planning, suivre l'état de leurs vacations, gérer leurs heures supplémentaires, consulter leurs paiements et fiches de paie, et communiquer avec l'administration et le service comptable.

### 1.2 Rôle de l'Enseignant Vacataire

L'enseignant vacataire est un **intervenant externe** rémunéré à l'heure pour dispenser des cours à l'IUA. Dans le système, son rôle est de :

- **Activer** son compte via le lien d'activation reçu
- **Consulter** son planning hebdomadaire et ses cours assignés
- **Marquer** ses vacations comme terminées avec un compte rendu
- **Déclarer** des heures supplémentaires
- **Suivre** l'état de validation de ses vacations
- **Consulter** ses paiements, fiches de paie et reçus
- **Communiquer** avec l'administration via la messagerie interne
- **Soumettre** des demandes spéciales

### 1.3 Interactions avec les autres acteurs

| Acteur | Nature de l'interaction |
|---|---|
| **Admin** | L'admin crée le compte, planifie les cours, valide les vacations, communique |
| **Comptable** | Le comptable génère les paiements, les fiches de paie et les reçus |
| **Système** | Calcul automatique du score, des badges, des notifications et rappels |

---

## 2. Activation du Compte

### 2.1 Processus d'activation (`activate.php`)

L'enseignant ne crée pas son propre compte. Le workflow d'activation est le suivant :

```
1. L'admin crée un profil enseignant (table enseignants)
2. L'admin crée un compte utilisateur lié (table users)
3. Un token d'activation unique (64 caractères hex) est généré
4. Un lien d'activation est créé (valide 48 heures)
5. L'admin transmet le lien à l'enseignant
6. L'enseignant ouvre le lien dans son navigateur
7. Il définit son mot de passe (minimum 6 caractères)
8. Le compte passe de "en_attente" à "actif"
9. Les administrateurs sont notifiés de l'activation
```

### 2.2 Sécurité de l'activation

- **Token sécurisé** : Généré par `bin2hex(random_bytes(32))` — 64 caractères hexadécimaux
- **Expiration** : Le token expire après 48 heures
- **Indicateur de force** : Une barre de progression visuelle indique la robustesse du mot de passe en temps réel
- **Hachage** : Le mot de passe est stocké avec `password_hash()` (bcrypt)
- **Vérification** : Le système vérifie la correspondance mot de passe / confirmation

### 2.3 Après l'activation

Une fois le compte activé, l'enseignant peut se connecter via la page de login unifiée (`login.php`) et accéder à son espace personnel (`enseignant/dashboard.php`).

---

## 3. Tableau de Bord Enseignant

### 3.1 Vue d'ensemble (`enseignant/dashboard.php`)

Le dashboard enseignant est une interface riche et personnalisée qui offre une vue complète de l'activité de l'enseignant.

### 3.2 Message d'accueil personnalisé

La page affiche un message de bienvenue avec le prénom de l'enseignant et un indicateur du nombre de cours prévus aujourd'hui.

### 3.3 Score et Badges de Performance

#### Score (sur 100 points)

Le système calcule automatiquement un score de performance basé sur :

| Critère | Points max | Formule |
|---|---|---|
| Volume horaire | 40 pts | `min(40, (total_heures / 100) × 40)` — max pour 100h+ |
| Taux de validation | 35 pts | `(taux_validation / 100) × 35` — max pour 100% |
| Activité | 25 pts | `min(25, (total_validations / 20) × 25)` — max pour 20+ validations |

#### Badges débloquables

| Badge | Condition | Icône |
|---|---|---|
| **Actif** | ≥ 20 heures effectuées | 🏆 |
| **Ponctuel** | ≥ 90% de validation avec ≥ 5 décisions | ⭐ |
| **Expert** | ≥ 100 heures effectuées | 🎓 |
| **Vétéran** | ≥ 50 validations | 🛡️ |

Le score est visualisé via une jauge SVG circulaire avec le pourcentage affiché au centre.

### 3.4 Cartes statistiques

| Indicateur | Description |
|---|---|
| **Heures ce mois** | Total des heures effectuées dans le mois en cours |
| **Estimation actuelle** | Gains estimés : `(heures × taux) + (heures_sup × taux × 1.5)` |
| **Taux de réalisation** | Pourcentage de vacations terminées vs planifiées |
| **Heures sup ce mois** | Total des heures supplémentaires du mois |

### 3.5 Assistant Intelligent (Suggestions)

Le système génère des suggestions contextuelles :

- 🔔 **Cours aujourd'hui** : "Vous avez X cours prévus aujourd'hui" (si applicable)
- ✅ **Jour libre** : "Aucun cours prévu aujourd'hui. Profitez de votre journée !"
- 🔥 **Surcharge** : "Vous avez accumulé beaucoup d'heures cette semaine" (si > 40h/mois)
- ℹ️ **Sous-activité** : "Votre volume d'activité est faible ce mois-ci" (si < 10h après le 15 du mois)

### 3.6 Graphique personnel

Un graphique en barres empilées (Chart.js) affiche l'évolution des heures normales et supplémentaires sur les 6 derniers mois.

### 3.7 Planning intégré

Le dashboard affiche un aperçu du planning hebdomadaire avec :
- Les jours groupés (Lundi, Mardi, etc.)
- Pour chaque créneau : horaire, intitulé du cours, salle
- Lien vers la vue planning complète

### 3.8 Dernières vacations

Tableau des 5 dernières vacations avec : cours, date, durée, heures sup, montant et statut workflow.

### 3.9 Rappels automatiques

Le système génère automatiquement des **notifications de rappel** pour les cours prévus le jour même :
- Titre : "🔔 Rappel : Cours [Intitulé] à [Heure]"
- Contenu : Détails du cours avec salle
- Lien : Planning enseignant
- Vérification anti-doublon : une seule notification par cours par jour

---

## 4. Consultation du Planning

### 4.1 Mon Planning (`enseignant/planning.php`)

L'enseignant peut visualiser son emploi du temps complet avec :
- **Vue hebdomadaire** organisée par jour
- Pour chaque créneau :
  - Horaire (heure début – heure fin)
  - Intitulé du cours
  - Code du cours
  - Salle assignée
  - Semestre et année académique

### 4.2 Interaction avec le planning

Le planning est en lecture seule pour l'enseignant. Seul l'administrateur peut modifier les emplois du temps.

---

## 5. Gestion des Vacations

### 5.1 Mes Vacations (`enseignant/vacations.php`)

L'enseignant peut consulter l'historique complet de ses vacations avec des filtres avancés.

### 5.2 Filtres disponibles

| Filtre | Description |
|---|---|
| Recherche cours | Par intitulé ou code de cours |
| Mois | Filtre par mois (input type month) |
| Statut de validation | En attente / Validée / Refusée |

### 5.3 Marquer une vacation comme terminée

L'enseignant peut marquer une vacation planifiée comme **terminée** en fournissant un **compte rendu de cours** obligatoire.

**Workflow** :

```
Vacation planifiée (statut_realisation = 'planifie')
    ↓
Enseignant clique "Marquer terminée"
    ↓
Modale de compte rendu s'ouvre
    ↓
Enseignant rédige le résumé (difficultés, observations)
    ↓
Soumission du formulaire
    ↓
statut_realisation = 'termine'
workflow_statut = 'termine'
    ↓
Notification automatique → Tous les admins
    ↓
Admin valide la vacation → validation_statut = 'validee'
```

### 5.4 Compte rendu de cours

Le compte rendu est un champ texte (textarea) dans lequel l'enseignant doit décrire :
- Ce qui a été fait pendant le cours
- Les difficultés rencontrées par les étudiants
- Les observations et recommandations

### 5.5 Statuts affichés

| Colonne | Statuts possibles |
|---|---|
| **Réalisation** | `Planifiée` (avec bouton d'action) ou `Terminée` |
| **Validation** | `En attente` / `Validée` / `Refusée` |
| **Commentaire Admin** | Affiché si le commentaire de validation n'est pas vide (surtout en cas de refus) |

---

## 6. Gestion des Heures Supplémentaires

### 6.1 Mes Heures Sup (`enseignant/heures_sup.php`)

L'enseignant peut :
- Visualiser ses heures supplémentaires
- Soumettre des demandes d'heures supplémentaires
- Suivre le statut de ses demandes (en_attente, validée, refusée)

### 6.2 Logique de calcul automatique

Les heures supplémentaires sont automatiquement détectées quand la durée d'une vacation dépasse le seuil de **8 heures** :
- Heures normales : `min(durée, 8)`
- Heures supplémentaires : `max(durée - 8, 0)`
- Taux majoré : `taux_horaire × 1.5`

---

## 7. Suivi des Paiements

### 7.1 Mes Paiements (`enseignant/paiements.php`)

L'enseignant peut consulter l'historique de ses paiements avec :
- Période (mois + année)
- Total heures
- Montant total (en FCFA)
- Statut du paiement (en_attente / payé / annulé)
- Date de paiement

### 7.2 Notifications de paiement

L'enseignant reçoit des notifications automatiques :
- **Paiement généré** : "Un paiement de [montant] pour [mois] [année] a été généré"
- **Paiement effectué** : "Votre paiement de [montant] a été effectué"
- **Paiement disponible** : "Votre paiement est disponible pour encaissement"
- **Paiement encaissé** : "Le paiement a bien été encaissé. Vous pouvez télécharger votre reçu"

---

## 8. Fiches de Paie et Reçus

### 8.1 Consultation des fiches de paie

L'enseignant peut accéder aux fiches de paie générées par le comptable. Les fiches contiennent :
- Informations de l'enseignant (nom, prénom, email)
- Période de vacation
- Détail des heures normales (volume + taux)
- Détail des heures supplémentaires (volume + taux majoré)
- Montant total
- Statut d'encaissement

### 8.2 Téléchargement des reçus

Les reçus (`comptable/recu.php`) sont disponibles uniquement après encaissement effectif. L'enseignant peut :
- Visualiser le reçu formaté pour impression
- L'imprimer directement via `window.print()`

Le reçu contient :
- Numéro de référence (ex: PAY-2026-001)
- Montant reçu (affiché en grand)
- Date d'encaissement
- Bénéficiaire
- Période de vacation
- Mode de paiement
- Zones de signature (bénéficiaire + caisse/banque)

### 8.3 Contrôle d'accès

Le système vérifie que l'enseignant ne peut consulter que **ses propres** reçus :
```php
if ($currentUser['role'] === 'enseignant' && $p['enseignant_id'] !== $currentUser['enseignant_id']) {
    die("Non autorisé.");
}
```

---

## 9. Messagerie Interne

### 9.1 Fonctionnement (`enseignant/messagerie.php`)

La messagerie permet à l'enseignant de :
- **Envoyer** des messages à l'administration et au comptable
- **Recevoir** des messages (bienvenue, informations, réponses)
- **Répondre** aux messages reçus (système de threads)
- **Archiver** les messages
- **Voir** le statut de lecture

### 9.2 Compteur de messages non lus

Le sidebar affiche en permanence le nombre de messages non lus. Le comptage exclut les messages archivés :
```php
countRows('messages', 'destinataire_id = ? AND lu = 0 AND archived_by_receiver = 0', [$userId])
```

---

## 10. Notifications

### 10.1 Centre de notifications (`enseignant/notifications.php`)

L'enseignant reçoit des notifications automatiques pour :

| Événement | Type | Description |
|---|---|---|
| Vacation validée | `success` | "Votre vacation du [date] a été validée" |
| Vacation refusée | `warning` | "Votre vacation a été refusée. Commentaire: ..." |
| Paiement effectué | `success` | "Votre paiement de [montant] a été effectué" |
| Rappel de cours | `info` | "🔔 Rappel : Cours [intitulé] à [heure]" |
| Activation requise | `info` | "Veuillez activer votre compte" |

### 10.2 Badge de notification

Le header affiche le nombre de notifications non lues avec une icône de cloche animée.

---

## 11. Demandes Spéciales

### 11.1 Mes Demandes (`enseignant/demandes.php`)

L'enseignant peut soumettre des demandes spéciales à l'administration :
- Demandes de congé
- Signalement de problèmes
- Demandes d'information
- Réclamations

---

## 12. Profil Enseignant

### 12.1 Mon Profil (`enseignant/profil.php`)

L'enseignant peut consulter et modifier ses informations personnelles :
- Nom et prénom
- Email
- Téléphone
- Spécialité
- Informations de connexion

---

## 13. Workflow Complet de l'Enseignant

```
┌─────────────────────────────────────────────────────────────┐
│              WORKFLOW ENSEIGNANT VACATAIRE                    │
├─────────────────────────────────────────────────────────────┤
│                                                               │
│  PHASE 1 : ONBOARDING                                        │
│     ├── Recevoir le lien d'activation de l'admin              │
│     ├── Ouvrir le lien et définir son mot de passe            │
│     ├── Se connecter à la plateforme                          │
│     └── Consulter son planning et ses cours                   │
│                                                               │
│  PHASE 2 : ACTIVITÉ QUOTIDIENNE                               │
│     ├── Consulter le tableau de bord (rappels, stats)         │
│     ├── Vérifier les cours du jour                            │
│     ├── Dispenser les cours prévus                            │
│     └── Lire les notifications et messages                    │
│                                                               │
│  PHASE 3 : DÉCLARATION                                        │
│     ├── Marquer les vacations comme "terminées"               │
│     ├── Rédiger le compte rendu de cours                      │
│     ├── Déclarer les heures supplémentaires                   │
│     └── Attendre la validation par l'admin                    │
│                                                               │
│  PHASE 4 : SUIVI FINANCIER                                    │
│     ├── Suivre l'état des paiements                           │
│     ├── Consulter les fiches de paie                          │
│     ├── Télécharger les reçus d'encaissement                  │
│     └── Vérifier les gains estimés vs réels                   │
│                                                               │
│  PHASE 5 : COMMUNICATION                                      │
│     ├── Échanger avec l'admin via messagerie                  │
│     ├── Soumettre des demandes spéciales                      │
│     └── Mettre à jour son profil                              │
│                                                               │
└─────────────────────────────────────────────────────────────┘
```

---

## 14. Logique Métier Enseignant

### 14.1 Calcul des gains

```
Gains mensuels estimés = (heures_normales × taux_horaire) + (heures_sup × taux_horaire × 1.5)
```

### 14.2 Progression des cours

La progression est calculée par le ratio :
```
Taux de réalisation = (vacations terminées / total vacations) × 100
```

### 14.3 Score de performance

Le score est un indicateur composite (0-100) qui prend en compte :
- Le volume horaire cumulé (40%)
- Le taux de validation (35%)
- Le nombre de validations (25%)

Le score est recalculé automatiquement à chaque action de validation (acceptation ou refus).

---

*Document généré pour le mémoire de soutenance — Institut Universitaire d'Abidjan (IUA) — Système de Gestion des Vacations v3.0*
