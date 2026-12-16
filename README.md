# Module L3 : site web du Boggle (PHP objet)

Djibril OUBOUZID, BUT 2 Informatique, SAE S3.

Rendu individuel : l'entree securisee du site.

- Page 1 (accueil) : se connecter, creer un compte, mot de passe oublie (lien par mail).
- Page 2 (apres connexion) : la liste de mes parties et le bouton "Nouvelle partie",
  qui mene pour l'instant a une page provisoire.

Les salons, la partie, la discussion et l'historique viendront avec le travail de groupe.

## Lancer en local

Il faut PHP 8 avec `pdo_pgsql` et la base du module L2 :

```
cd ../bdd-sql && createdb boggle && bash lancer_tout.sh boggle && cd ../web-php
php -S localhost:8000 -t public
```

Puis ouvrir http://localhost:8000 dans le navigateur.

Tests automatiques (lance le serveur, fait tout le parcours avec curl) : `bash tests/test.sh`

## Reglages

Tout se regle avec des variables d'environnement (voir `config.php`), pour qu'aucun mot de passe
ne soit dans le depot :

| Variable | Role | Par defaut |
|---|---|---|
| `BOGGLE_DSN` | base PostgreSQL | `pgsql:dbname=boggle` |
| `BOGGLE_BDD_UTILISATEUR`, `BOGGLE_BDD_MDP` | compte de la base | aucun |
| `BOGGLE_URL` | adresse du site (lien du mail) | `http://localhost:8000` |
| `BOGGLE_ENVOI_MAIL` | `fichier` (mails ecrits dans `mails/`), `smtp` (en local) ou `api` (en ligne) | `fichier` |
| `SMTP_USER`, `SMTP_PASS` | compte mail pour PHPMailer | aucun |
| `RELAY_API_KEY` | cle du relais d'envoi de l'enseignant (mode `api`) | aucune |
| `BOGGLE_DEBUG` | `1` pour voir les erreurs PHP en local | erreurs cachees |

Exemple pour envoyer de vrais mails en local avec le compte etudiant :

```
export BOGGLE_ENVOI_MAIL=smtp
export SMTP_USER=prenom.nom@edu.univ-eiffel.fr
read -s SMTP_PASS && export SMTP_PASS
php -S localhost:8000 -t public
```

En ligne, Render bloque le SMTP : le site passe par le relais d'envoi de l'enseignant.
Sur l'hebergeur, mettre `BOGGLE_ENVOI_MAIL=api`, `BOGGLE_URL=https://adresse-du-site` (la meme que celle
declaree sur la page API relais) et `RELAY_API_KEY` (la cle generee depuis le profil). Le relais
n'ecrit qu'aux adresses `@edu.univ-eiffel.fr`.

## Organisation

| Fichier | Role |
|---|---|
| `public/` | Les pages (seul dossier visible depuis le navigateur) |
| `src/init.php` | Inclus en haut de chaque page : classes, config, en-tetes de securite, session |
| `src/BaseDeDonnees.php` | La connexion PDO (une seule par page) |
| `src/Joueur.php` | Un joueur (id, pseudo) |
| `src/JoueurDAO.php` | Toutes les requetes SQL sur les joueurs |
| `src/Session.php` | Joueur connecte et jeton anti-CSRF |
| `src/Courrier.php` | Envoi des mails (relais en ligne, PHPMailer en local, ou ecriture dans un fichier) |
| `src/Page.php` | Haut et bas de page communs, echappement du HTML |
| `lib/PHPMailer/` | La bibliotheque PHPMailer (fichiers d'origine, licence LGPL) |

## Securite

Voir `doc/securite.md`.
