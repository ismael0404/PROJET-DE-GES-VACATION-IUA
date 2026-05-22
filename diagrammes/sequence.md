# 📐 Diagrammes de Séquence — IUA Vacations

## Institut Universitaire d'Abidjan — Système de Gestion des Vacations

---

## 1. Authentification Unifiée

```mermaid
sequenceDiagram
    actor U as Utilisateur
    participant LP as login.php
    participant DB as Base de Données
    participant S as Session PHP

    U->>LP: Saisir email + mot de passe
    LP->>DB: SELECT * FROM users WHERE email = ?
    DB-->>LP: Données utilisateur (ou vide)

    alt Utilisateur non trouvé
        LP-->>U: "Identifiants incorrects"
    else Compte inactif/en_attente
        LP-->>U: "Compte désactivé ou en attente"
    else Identifiants valides
        LP->>LP: password_verify(password, hash)
        alt Mot de passe incorrect
            LP-->>U: "Identifiants incorrects"
        else Mot de passe correct
            LP->>S: session_regenerate_id(true)
            LP->>S: Stocker user_id, role, nom, prenom, email
            LP->>DB: UPDATE users SET derniere_connexion = NOW()
            LP->>DB: INSERT INTO activity_logs (connexion)

            alt role = admin
                LP-->>U: Redirection → admin/dashboard.php
            else role = enseignant
                LP->>DB: SELECT enseignant_id FROM users
                LP->>S: Stocker enseignant_id
                LP-->>U: Redirection → enseignant/dashboard.php
            else role = comptable
                LP-->>U: Redirection → comptable/dashboard.php
            end
        end
    end
```

---

## 2. Activation de Compte Enseignant

```mermaid
sequenceDiagram
    actor Admin as Admin
    actor Ens as Enseignant
    participant CP as comptes.php
    participant AP as activate.php
    participant DB as Base de Données

    Admin->>CP: Créer compte enseignant
    CP->>DB: INSERT INTO users (role=enseignant, statut=en_attente)
    CP->>CP: bin2hex(random_bytes(32)) → token
    CP->>DB: UPDATE users SET activation_token, token_expiry = NOW()+48h
    CP-->>Admin: Lien d'activation affiché

    Admin->>Ens: Transmettre le lien d'activation

    Ens->>AP: Ouvrir le lien (GET ?token=xxx)
    AP->>DB: SELECT * FROM users WHERE activation_token = ? AND token_expiry > NOW()

    alt Token invalide ou expiré
        AP-->>Ens: "Lien invalide ou expiré"
    else Token valide
        AP-->>Ens: Formulaire de mot de passe
        Ens->>AP: Saisir mot de passe + confirmation

        alt Mots de passe non conformes
            AP-->>Ens: Message d'erreur
        else Mots de passe valides
            AP->>AP: password_hash(password, PASSWORD_DEFAULT)
            AP->>DB: UPDATE users SET password=hash, statut=actif, token=NULL
            AP->>DB: INSERT INTO activity_logs (activation)
            AP->>DB: SELECT admins actifs
            AP->>DB: INSERT INTO notifications (pour chaque admin)
            AP-->>Ens: "Compte activé ! Connectez-vous"
        end
    end
```

---

## 3. Workflow de Validation d'une Vacation

```mermaid
sequenceDiagram
    actor Ens as Enseignant
    participant EV as enseignant/vacations.php
    participant DB as Base de Données
    participant AV as admin/validation.php
    participant API as api/validation.php
    actor Admin as Admin

    Note over Ens: Phase 1 - Déclaration
    Ens->>EV: Cliquer "Marquer terminée"
    EV-->>Ens: Modale compte rendu
    Ens->>EV: Rédiger et soumettre le CR
    EV->>DB: UPDATE vacations SET statut_realisation=termine, workflow_statut=termine
    EV->>DB: INSERT INTO notifications (pour admins)
    EV->>DB: INSERT INTO activity_logs
    EV-->>Ens: "Vacation terminée, en attente de validation"

    Note over Admin: Phase 2 - Validation
    Admin->>AV: Consulter les vacations en attente
    AV->>DB: SELECT vacations WHERE validation_statut=en_attente
    DB-->>AV: Liste des vacations
    AV-->>Admin: Afficher le tableau

    alt Validation unitaire (AJAX)
        Admin->>API: POST {id, statut=validee, commentaire}
        API->>DB: UPDATE vacations SET validation_statut=validee, workflow_statut=valide_admin
        API->>DB: INSERT INTO notifications (enseignant → success)
        API->>DB: calculateEnseignantScore(enseignant_id)
        API->>DB: INSERT INTO activity_logs
        API-->>Admin: JSON {success: true, message}
    else Refus unitaire (AJAX)
        Admin->>API: POST {id, statut=refusee, commentaire}
        API->>DB: UPDATE vacations SET validation_statut=refusee, workflow_statut=brouillon
        API->>DB: INSERT INTO notifications (enseignant → warning)
        API->>DB: calculateEnseignantScore(enseignant_id)
        API-->>Admin: JSON {success: true, message}
    else Validation en masse (POST)
        Admin->>API: POST {action=validate_all}
        API->>DB: UPDATE vacations SET validation_statut=validee WHERE en_attente
        loop Pour chaque enseignant concerné
            API->>DB: INSERT INTO notifications (success)
            API->>DB: calculateEnseignantScore(enseignant_id)
        end
        API->>DB: INSERT INTO activity_logs (validation_masse)
        API-->>Admin: Redirection avec flash message
    end
```

---

## 4. Calcul et Génération des Paiements (Comptable)

```mermaid
sequenceDiagram
    actor Cpt as Comptable
    participant CS as calcul_salaires.php
    participant DB as Base de Données

    Cpt->>CS: Sélectionner mois/année + "Afficher"
    CS->>DB: SELECT enseignants actifs avec heures validées du mois
    DB-->>CS: Liste des enseignants avec heures

    loop Pour chaque enseignant
        CS->>CS: heures_normales = SUM(duree_heures)
        CS->>CS: heures_sup = SUM(heures_supplementaires)
        CS->>CS: taux_sup = taux_horaire × 1.25
        CS->>CS: montant = (norm × taux) + (sup × taux_sup)
    end

    CS-->>Cpt: Tableau récapitulatif + totaux

    alt Mode Simulation
        Cpt->>CS: Cliquer "Simuler"
        CS-->>Cpt: Tableau avec badge "Simulé" (aucun enregistrement BDD)
    else Génération définitive
        Cpt->>CS: Cliquer "Générer les fiches de paie"
        CS-->>Cpt: Confirmation "Êtes-vous sûr ?"
        Cpt->>CS: Confirmer

        loop Pour chaque enseignant (pas de paiement existant)
            CS->>CS: Générer référence PAY-YYYY-NNN
            CS->>DB: INSERT INTO paiements (statut=en_attente)
            CS->>DB: UPDATE vacations SET workflow_statut=paye
            CS->>DB: INSERT INTO notifications (enseignant → info)
        end

        CS->>DB: SELECT budget du mois
        alt Dépassement budgétaire
            CS->>DB: INSERT INTO notifications (admins → warning)
        end

        CS->>DB: INSERT INTO activity_logs
        CS-->>Cpt: "X paiement(s) généré(s) avec succès"
    end
```

---

## 5. Workflow Complet de Paiement et Encaissement

```mermaid
sequenceDiagram
    actor Cpt as Comptable
    participant PP as comptable/paiements.php
    participant DB as Base de Données
    actor Ens as Enseignant

    Note over Cpt: Étape 1 - Validation du paiement
    Cpt->>PP: Valider paiement (bouton ✓)
    PP->>DB: UPDATE paiements SET statut=paye, date_paiement=NOW()
    PP->>DB: UPDATE vacations SET workflow_statut=paye (pour le mois)
    PP->>DB: SELECT user lié à l'enseignant
    PP->>DB: INSERT INTO notifications (enseignant → success)
    PP->>DB: INSERT INTO activity_logs
    PP-->>Cpt: "Statut mis à jour"

    Note over Cpt: Étape 2 - Rendre disponible
    Cpt->>PP: Cliquer "Rendre dispo."
    PP-->>Cpt: Modale choix mode de paiement
    Cpt->>PP: Sélectionner mode (caisse/banque/mobile_money)
    PP->>DB: UPDATE paiements SET statut_encaissement=en_attente, mode_paiement=X
    PP->>DB: INSERT INTO notifications (enseignant → info)
    PP-->>Cpt: "Enseignant notifié"

    Note over Ens: L'enseignant reçoit la notification
    Ens->>Ens: "Votre paiement est disponible pour encaissement"
    Ens->>Ens: Se rendre à la caisse/banque

    Note over Cpt: Étape 3 - Confirmation d'encaissement
    Cpt->>PP: Cliquer "Confirmer encaissement"
    PP->>DB: UPDATE paiements SET statut_encaissement=encaisse, date_encaissement=NOW()
    PP->>DB: INSERT INTO notifications (enseignant → success)
    PP-->>Cpt: "Encaissement confirmé"

    Note over Ens: Reçu disponible
    Ens->>PP: Cliquer "Reçu"
    PP->>DB: SELECT paiement WHERE statut_encaissement=encaisse
    PP-->>Ens: Document reçu formaté (impression)
```

---

## 6. Génération Mensuelle Automatique (API AJAX)

```mermaid
sequenceDiagram
    actor Cpt as Comptable
    participant PP as paiements.php
    participant API as api/paiements.php
    participant DB as Base de Données

    Cpt->>PP: Cliquer "Générer paiements mensuels"
    PP-->>Cpt: Modale sélection mois/année
    Cpt->>PP: Sélectionner Mai 2026 → Cliquer "Générer"

    PP->>API: POST {action=generate_monthly, mois=5, annee=2026}

    API->>DB: SELECT vacations validées groupées par enseignant
    DB-->>API: Liste enseignants + heures

    alt Aucune vacation
        API-->>PP: JSON {success: false, "Aucune vacation validée"}
        PP-->>Cpt: Message d'erreur
    else Vacations trouvées
        loop Pour chaque enseignant
            API->>DB: Vérifier si paiement existe déjà
            alt Paiement déjà existant
                API->>API: skipped++
            else Pas de paiement existant
                API->>API: Calculer montant total
                API->>API: Générer référence PAY-2026-05-001
                API->>DB: INSERT INTO paiements
                API->>DB: INSERT INTO notifications (enseignant)
                API->>API: generated++
            end
        end

        API->>DB: INSERT INTO activity_logs
        API-->>PP: JSON {success: true, generated: X, skipped: Y}
        PP-->>Cpt: "X paiement(s) généré(s). Y déjà existant(s)."
    end
```

---

## 7. Consultation du Dashboard Enseignant

```mermaid
sequenceDiagram
    actor Ens as Enseignant
    participant DE as enseignant/dashboard.php
    participant DB as Base de Données
    participant CJ as Chart.js

    Ens->>DE: Accéder au dashboard
    DE->>DB: SELECT enseignant WHERE id = enseignant_id
    DE->>DB: SUM(duree_heures) WHERE statut=effectuee
    DE->>DB: SUM(montant_total) WHERE statut=paye
    DE->>DB: SUM(duree_heures) WHERE mois courant
    DE->>DB: SUM(heures_supplementaires) WHERE mois courant

    DE->>DE: gainsEstimes = (heures × taux) + (hSup × taux × 1.5)

    DE->>DB: SELECT emplois_du_temps WHERE jour = aujourd'hui
    DB-->>DE: Cours du jour

    loop Pour chaque cours aujourd'hui
        DE->>DB: Vérifier notification rappel existante
        alt Pas de rappel
            DE->>DB: INSERT INTO notifications (rappel cours)
        end
    end

    DE->>DB: calculateEnseignantScore(enseignant_id)
    DB-->>DE: Score + badges

    DE->>DE: Générer suggestions intelligentes

    DE->>DB: SELECT vacations ORDER BY date DESC LIMIT 5
    DE->>DB: SELECT heures par mois (6 derniers mois)

    DE-->>Ens: Page complète rendue

    DE->>CJ: Initialiser graphique barres empilées
    CJ-->>Ens: Graphique heures normales/sup affiché
```

---

## 8. Envoi et Réception de Messages

```mermaid
sequenceDiagram
    actor Exp as Expéditeur
    participant MG as messagerie.php
    participant DB as Base de Données
    actor Dest as Destinataire

    Exp->>MG: Rédiger message (destinataire, sujet, contenu)
    MG->>DB: INSERT INTO messages (expediteur_id, destinataire_id, sujet, contenu)
    MG->>DB: INSERT INTO notifications (destinataire → info)
    MG->>DB: INSERT INTO activity_logs
    MG-->>Exp: "Message envoyé avec succès"

    Note over Dest: Plus tard...
    Dest->>MG: Consulter boîte de réception
    MG->>DB: SELECT messages WHERE destinataire_id = ? ORDER BY created_at DESC
    MG-->>Dest: Liste des messages

    Dest->>MG: Ouvrir un message
    MG->>DB: UPDATE messages SET lu = 1, lu_at = NOW()
    MG-->>Dest: Contenu du message

    alt Réponse
        Dest->>MG: Rédiger réponse
        MG->>DB: INSERT INTO messages (thread_id, parent_id, ...)
        MG->>DB: INSERT INTO notifications (expéditeur original)
    end
```

---

## 9. Gestion du Budget (Comptable)

```mermaid
sequenceDiagram
    actor Cpt as Comptable
    participant DC as comptable/dashboard.php
    participant DB as Base de Données

    Cpt->>DC: Accéder au dashboard

    DC->>DB: SELECT budget WHERE mois=courant AND annee=courante
    DC->>DB: SELECT SUM(montant_total) FROM paiements WHERE paye, mois, annee
    DB-->>DC: budget + dépenses

    DC->>DC: budgetRestant = budget.montant_prevu - dépenses
    DC->>DC: pourcentage = (dépenses / budget) × 100
    DC->>DC: colorClass = danger si >90%, warning si >75%, success sinon

    alt Budget non défini
        DC-->>Cpt: Barre à 0%, bouton "Définir budget"
    else Budget défini
        alt Dépassement
            DC-->>Cpt: Alerte rouge "Budget Dépassé !"
        end
        DC-->>Cpt: Carte budget avec barre de progression
    end

    Cpt->>DC: Cliquer "Modifier budget"
    DC-->>Cpt: Formulaire inline
    Cpt->>DC: Saisir montant → Enregistrer
    DC->>DB: INSERT/UPDATE budgets (mois, annee, montant_prevu)
    DC->>DB: INSERT INTO activity_logs
    DC-->>Cpt: Redirection avec flash "Budget défini"
```

---

## 10. Calcul du Score Enseignant

```mermaid
sequenceDiagram
    participant SYS as Système
    participant DB as Base de Données

    Note over SYS: Déclenché après chaque validation/refus

    SYS->>DB: SELECT SUM(duree_heures) FROM vacations WHERE statut=effectuee
    SYS->>DB: SELECT COUNT(*) FROM vacations WHERE validation_statut=validee
    SYS->>DB: SELECT COUNT(*) FROM vacations WHERE validation_statut=refusee

    SYS->>SYS: total_decisions = validations + rejets
    SYS->>SYS: taux_validation = (validations / total_decisions) × 100

    SYS->>SYS: score_heures = min(40, (total_heures / 100) × 40)
    SYS->>SYS: score_validation = (taux_validation / 100) × 35
    SYS->>SYS: score_activite = min(25, (validations / 20) × 25)
    SYS->>SYS: score = score_heures + score_validation + score_activite

    SYS->>SYS: Calculer badges
    Note right of SYS: Actif (≥20h), Ponctuel (≥90%), Expert (≥100h), Vétéran (≥50 val.)

    SYS->>DB: INSERT/UPDATE enseignant_scores (score, badges, taux_validation...)
```

---

*Document généré pour le mémoire de soutenance — Institut Universitaire d'Abidjan (IUA)*
