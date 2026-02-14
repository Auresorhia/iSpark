# iSpark - Écosystème E-commerce & Engine de Recommandation ⚡

Ce projet est une solution complète de vente en ligne développée sur-mesure pour iSpark. L'objectif était de concevoir une expérience utilisateur (UX) fluide et orientée conversion, tout en développant une architecture backend robuste sans dépendance à WooCommerce.

## 🧠 Architecture Technique
Plutôt que d'utiliser des solutions lourdes, le projet s'appuie sur le noyau natif de WordPress optimisé par des développements spécifiques :

### 1. Gestion des Utilisateurs & Sécurité
- **Authentification Custom :** Implémentation de formulaires d'inscription et de connexion sur-mesure exploitant les fonctions natives (`wp_signon`, `wp_create_user`).
- **Sécurisation des données :** Utilisation systématique de **Nonces WordPress** pour la protection contre les failles CSRF sur toutes les actions critiques (création de compte, modification de profil, validation de commande).
- **Espace Client :** Système de routage privé avec redirections automatiques pour les utilisateurs non authentifiés.

### 2. Moteur E-commerce "Propriétaire" (Sans WooCommerce)
Pour garantir légèreté et flexibilité, j'ai modélisé le cycle de commande via une structure personnalisée :
- **Custom Post Type (CPT) :** Création d'une entité `commande` dédiée.
- **Modèle Relationnel (1:N) :** Liaison stricte entre l'utilisateur et ses commandes via le champ `post_author`.
- **Data Persistence :** Stockage des métadonnées métiers (JSON du panier, totaux, logs de livraison) via l'API `post_meta` et ACF.
- **Contrôle d'Accès :** Algorithme de vérification d'identité (`current_user_id` vs `post_author`) garantissant l'étanchéité des données entre clients.

### 3. Plugin "Smart Advisor" (Sur-mesure)
Développement d'un plugin indépendant (`assistant-de-choix/`) pour dynamiser le tunnel de conversion.
- **Frontend :** Interface interactive en JS pour guider l'utilisateur.
- **Backend :** Gestionnaire d'assets dédié et logique d'administration propre pour isoler cette fonctionnalité du thème.

## 🛠️ Stack & Organisation
- **Core :** WordPress (Headless-lite approach)
- **Thème Custom :** `ispark-theme/` (Architecture de templates modulaire)
- **Plugin Custom :** `assistant-de-choix/` (Séparation des responsabilités logiques)
- **Frontend :** JavaScript ES6, PHP 8, CSS3 / Flexbox