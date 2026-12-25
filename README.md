# Presso — Gestion numérique de pressing

**Presso** est une application web conçue pour accompagner la digitalisation des pressings locaux. Elle vise à simplifier la gestion quotidienne des activités, à réduire la dépendance aux méthodes de gestion manuelles et à améliorer le suivi des commandes ainsi que l'expérience client.

## Fonctionnalités

- **Gestion des utilisateurs :** création, consultation, modification et suppression des utilisateurs (CRUD).
- **Gestion des agents :** administration des agents et de leurs informations.
- **Gestion des commandes :** enregistrement et gestion des commandes de pressing.
- **Suivi des commandes :** consultation de l'état d'avancement des commandes.
- **Paiement en ligne :** intégration de FedaPay pour explorer et tester le processus de paiement électronique.

## Technologies utilisées

| Technologie | Utilisation |
|---|---|
| Laravel 13 | Framework backend et logique métier |
| PHP | Langage de programmation backend |
| Alpine.js | Interactions dynamiques côté interface |
| Tailwind CSS | Mise en forme et conception de l'interface |
| FedaPay | Intégration du paiement en ligne, en environnement de test |

## Paiement en ligne

Presso intègre **FedaPay** afin de prendre en charge le parcours de paiement électronique. L'intégration a été réalisée avec l'environnement de test de FedaPay, permettant de tester le fonctionnement du processus sans prétendre que des paiements réels sont actuellement traités.

## Objectifs du projet

- Moderniser la gestion quotidienne des pressings locaux.
- Centraliser les informations relatives aux utilisateurs, aux agents et aux commandes.
- Faciliter le suivi des commandes.
- Explorer l'intégration d'un moyen de paiement électronique.
- Proposer une interface simple et agréable à utiliser.

## Installation

### Déploiement sur Render avec Docker

1. Créez un service **Web Service** depuis le dépôt et choisissez **Docker** comme environnement. Render utilisera le `Dockerfile` à la racine du projet.
2. Dans Supabase, récupérez la chaîne de connexion PostgreSQL du **Session pooler**. Dans les variables d'environnement Render, ajoutez :
   - `APP_KEY` : générez-la avec `php artisan key:generate --show`, puis enregistrez la valeur dans les variables du service Render.
   - `APP_URL` : l'URL publique du service Render.
   - `DB_URL` : la chaîne de connexion fournie par le Session pooler Supabase.
   - `DB_SSLMODE=require` : impose une connexion PostgreSQL chiffrée.
3. Configurez le chemin de vérification de santé Render sur `/up`.

L'image configure PHP 8.3 et Apache, compile les assets Vite, et lance les migrations au démarrage du conteneur. Render fournit `PORT` automatiquement. Les variables de production incluent `APP_ENV=production`, `APP_DEBUG=false`, les sessions et le cache en base de données, ainsi qu'une file d'attente synchrone.

Ajoutez également les identifiants FedaPay (`FEDAPAY_SECRET_KEY`, `FEDAPAY_PUBLIC_KEY` et, si nécessaire, `FEDAPAY_WEBHOOK_SECRET`) dans les variables Render, jamais dans le dépôt. Le système de fichiers du conteneur est éphémère ; utilisez un stockage objet si l'application doit conserver des fichiers téléversés.

La base Supabase doit être accessible depuis Render ; utilisez bien le Session pooler et les paramètres de connexion fournis par Supabase. Les données de la base locale ne sont pas transférées automatiquement. Le fichier `.dockerignore` exclut `.env` et ses variantes du contexte Docker. Ne copiez pas les secrets du fichier local `.env` dans l'image.

## Statut du projet

Projet de développement web visant à digitaliser les opérations d'un pressing, avec une gestion centralisée et une intégration de paiement en environnement de test.

## Auteur

**BEHANZIN Mahougnon Fredy Ruddy Aurel**

- GitHub : [@fredy471](https://github.com/fredy471)
