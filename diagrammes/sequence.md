# 📐 Diagrammes de Séquence — IUA Vacations

## Institut Universitaire d'Abidjan — Système de Gestion des Vacations

---

## 1. Authentification Unifiée

```mermaid
sequenceDiagram
    actor U as Utilisateur
    participant F as Frontend
    participant S as Serveur
    participant DB as Base de Données

    U->>F: Saisir email + mot de passe
    F->>S: Envoyer les identifiants de connexion
    S->>DB: Rechercher l'utilisateur par email
    DB-->>S: Données utilisateur (ou vide)

    alt Utilisateur non trouvé ou inactif
        S-->>F: Erreur "Identifiants incorrects ou compte inactif"
        F-->>U: Afficher message d'erreur
    else Identifiants valides
        S->>S: Vérification du mot de passe (hash)
        alt Mot de passe incorrect
            S-->>F: Erreur "Identifiants incorrects"
            F-->>U: Afficher message d'erreur
        else Mot de passe correct
            S->>S: Création de la session PHP
            S->>DB: Enregistrer la dernière connexion et les logs
            S-->>F: Succès + Redirection selon rôle
            F-->>U: Afficher le tableau de bord
        end
    end
```

---

## 2. CZZ et Activation de Compte Enseignant

```mermaid
sequenceDiagram
    actor Admin as Admin
    actor Ens as Enseignant
    participant F as Frontend
    participant S as Serveur
    participant DB as Base de Données

    Admin->>F: Créer compte enseignant
    F->>S: Soumettre les données de l'enseignant
    S->>DB: Créer le compte enseignant (en attente)
    S->>S: Générer token d'activation
    S->>DB: Enregistrer le jeton d'activation
    S-->>F: Lien d'activation généré
    F-->>Admin: Afficher le lien d'activation

    Admin->>Ens: Transmettre le lien d'activation

    Ens->>F: Ouvrir le lien d'activation
    F->>S: Demander l'activation avec le jeton
    S->>DB: Vérifier le token
    
    alt Token invalide ou expiré
        S-->>F: Erreur "Lien invalide"
        F-->>Ens: Afficher l'erreur
    else Token valide
        S-->>F: Formulaire de mot de passe
        F-->>Ens: Afficher le formulaire
        Ens->>F: Soumettre nouveau mot de passe
        F->>S: Envoyer le nouveau mot de passe
        S->>DB: Activer le compte et enregistrer le mot de passe
        S->>DB: Log d'activité & Notifications
        S-->>F: Succès
        F-->>Ens: "Compte activé ! Connectez-vous"
    end
```

---

## 3. Workflow de Validation d'une Vacation

```mermaid
sequenceDiagram
    actor Ens as Enseignant
    actor Admin as Admin
    participant F as Frontend
    participant S as Serveur
    participant DB as Base de Données


    Ens->>F: Rédiger et soumettre compte rendu
    F->>S: Envoyer le compte rendu de la vacation
    S->>DB: Enregistrer la vacation (statut : en attente)
    S->>DB: Enregistrer les notifications et logs
    S-->>F: Succès
    F-->>Ens: "En attente de validation"


    Admin->>F: Consulter vacations en attente
    F->>S: Demander la liste des vacations en attente
    S->>DB: Récupérer les vacations en attente
    DB-->>S: Liste des vacations
    S-->>F: Données des vacations
    F-->>Admin: Afficher le tableau

    alt Validation unitaire
        Admin->>F: Valider une vacation
        F->>S: Confirmer la validation de la vacation
        S->>DB: Valider la vacation
        S->>DB: Notifications & Mise à jour score
        S-->>Ens: Notifier l'enseignant (Validation)
        S-->>F: Succès
        F-->>Admin: Message "Vacation validée"
    else Refus unitaire
        Admin->>F: Refuser une vacation
        F->>S: Confirmer le refus de la vacation
        S->>DB: Refuser la vacation
        S->>DB: Notifications & Mise à jour score
        S-->>Ens: Notifier l'enseignant (Refus)
        S-->>F: Succès
        F-->>Admin: Message "Vacation refusée"
    else Validation en masse
        Admin->>F: Valider toutes les vacations
        F->>S: Confirmer la validation en masse
        S->>DB: Valider toutes les vacations en attente
        loop Pour chaque vacation
            S->>DB: Notifications & Mise à jour scores
            S-->>Ens: Notifier l'enseignant (Validation)
        end
        S-->>F: Succès
        F-->>Admin: Message "Vacations validées avec succès"
    end
```

---

## 4. Calcul et Génération des Paiements (Comptable)

```mermaid
sequenceDiagram
    actor Cpt as Comptable
    participant F as Frontend
    participant S as Serveur
    participant DB as Base de Données

    Cpt->>F: Sélectionner mois/année + "Afficher"
    F->>S: Demander le calcul des heures validées
    S->>DB: Récupérer les enseignants et leurs heures validées
    DB-->>S: Liste des heures
    
    loop Pour chaque enseignant
        S->>S: Calculer heures normales et sup.
        S->>S: Calculer montants à payer
    end

    S-->>F: Tableau récapitulatif
    F-->>Cpt: Afficher les totaux

    Cpt->>F: Confirmer "Générer les fiches de paie"
    F->>S: Déclencher la génération des paiements
    
    loop Pour chaque enseignant
        S->>S: Générer référence paiement
        S->>DB: Créer un paiement en attente
        S->>DB: Marquer les vacations comme payées
    end

    S->>DB: Vérification budget & logs
    S-->>F: Confirmation de génération
    F-->>Cpt: "Paiements générés avec succès"
```

---

## 5. Workflow Complet de Paiement et Encaissement

```mermaid
sequenceDiagram
    actor Ens as Enseignant
    actor Cpt as Comptable
    participant F as Frontend
    participant S as Serveur
    participant DB as Base de Données


    Cpt->>F: Valider paiement
    F->>S: Confirmer la validation du paiement
    S->>DB: Marquer le paiement comme validé
    S->>DB: Enregistrer les notifications
    S-->>Ens: Notifier l'enseignant (Paiement validé)
    S-->>F: Succès
    F-->>Cpt: "Statut mis à jour"


    Cpt->>F: Sélectionner mode de paiement & "Rendre dispo."
    F->>S: Signaler le paiement comme disponible
    S->>DB: Mettre le paiement en attente d'encaissement
    S->>DB: Enregistrer la notification pour l'enseignant
    S-->>Ens: Notifier l'enseignant (Paiement disponible)
    S-->>F: Succès
    F-->>Cpt: "Enseignant notifié"




    Cpt->>F: Confirmer encaissement
    F->>S: Confirmer que l'enseignant a récupéré son paiement
    S->>DB: Confirmer l'encaissement du paiement
    S->>DB: Enregistrer les notifications
    S-->>Ens: Notifier l'enseignant (Paiement encaissé)
    S-->>F: Succès
    F-->>Cpt: "Encaissement confirmé"


    Ens->>F: Demander le reçu
    F->>S: Demander le reçu de paiement
    S->>DB: Récupérer les détails du paiement encaissé
    DB-->>S: Données du paiement
    S->>S: Générer Document/PDF
    S-->>F: Fichier reçu
    F-->>Ens: Afficher/Télécharger reçu
```

---

*Document généré pour le mémoire de soutenance — Institut Universitaire d'Abidjan (IUA)*
