# Securite du site Boggle (module L3)

Djibril OUBOUZID, BUT 2 Informatique, SAE S3.

## Ce qui est en place

**Mots de passe**
- Jamais stockes en clair : haches avec bcrypt (`crypt` + `gen_salt('bf')` de PostgreSQL), sel different pour chaque compte.
- Regle verifiee par le serveur : 12 a 72 caracteres (bcrypt ignore ce qui depasse 72 octets), avec une majuscule, une minuscule, un chiffre et un caractere special. La meme liste s'affiche en direct sous le formulaire.
- Connexion ratee : le meme message que le pseudo existe ou non.
- Force brute : apres 5 essais rates en 15 minutes, le pseudo est bloque 15 minutes (table `connexion_ratee`).

**Mot de passe oublie**
- Lien avec un code aleatoire de 32 octets (`random_bytes`), valable 1 heure et utilisable une seule fois.
- En base on ne garde que le hache SHA-256 du code : une fuite de la base ne permet pas de s'en servir.
- Le message affiche est le meme que l'adresse soit inscrite ou non.
- `Referrer-Policy: no-referrer` : le lien ne part pas vers un autre site.

**Injections**
- SQL : toutes les requetes sont preparees (PDO), aucune donnee n'est collee dans le SQL.
- HTML (XSS) : tout ce qui vient de l'utilisateur passe par `htmlspecialchars` a l'affichage, et
  l'en-tete `Content-Security-Policy: default-src 'self'` interdit les scripts venant d'ailleurs.
- Saisies verifiees cote serveur (pseudo : lettres, chiffres, `_` ; email : `filter_var`).

**Session et formulaires**
- Jeton CSRF dans chaque formulaire, compare avec `hash_equals`. La deconnexion passe aussi par un formulaire.
- Nouvel identifiant de session a la connexion (`session_regenerate_id`) contre la fixation de session.
- Cookie de session `HttpOnly`, `SameSite=Lax`, et `Secure` quand le site est en https ; `use_strict_mode` active.
- Deconnexion automatique apres 30 minutes sans activite.
- Pages privees (mes parties, nouvelle partie) : redirection vers la connexion si on n'est pas connecte.
- `X-Frame-Options: DENY` (pas d'affichage du site dans une iframe piege), `X-Content-Type-Options: nosniff`.

**Configuration et erreurs**
- Aucun mot de passe dans le depot : base, SMTP, cle du relais et adresse du site sont lus dans des variables d'environnement.
- En ligne sur Render : http redirige vers https, et l'en-tete `Strict-Transport-Security` est envoye.
- Seul le dossier `public/` est visible depuis le navigateur ; le code et la configuration sont au-dessus.
- Erreurs techniques jamais affichees (`display_errors` a 0) : message neutre pour le joueur, detail dans le journal.
- En ligne, mails envoyes par le relais de l'enseignant (HTTPS, cle `RELAY_API_KEY` dans l'environnement) ; en local, par PHPMailer en SMTP chiffre (SSL/TLS). Delai maximal de 10 secondes dans les deux cas.
- Le journal ne garde que le code de retour du relais, jamais l'adresse ni le lien. Le joueur voit toujours le meme message, que le compte existe ou non et que l'envoi marche ou pas.

**Donnees personnelles**
- On ne demande que le necessaire : pseudo, email, mot de passe. L'email reste prive (vue `profil_public` du L2).

## Ce qui manque encore et qui me parait important

- **HTTPS en local** : le site de developpement tourne en http ; le cookie `Secure` et HSTS ne valent qu'en ligne.
- **Blocage par pseudo** : il peut servir a bloquer le compte de quelqu'un d'autre. Mieux : limiter aussi par adresse IP.
- **Verification de l'email a l'inscription** : aujourd'hui on peut s'inscrire avec l'adresse d'un autre.
- **Mots de passe trop connus** : refuser les mots de passe des listes de fuites (ex. "motdepasse").
- **RGPD** : page d'information sur les donnees, suppression du compte par le joueur, duree de conservation.
- **Groupe** : appel du moteur C et du dictionnaire Java avec validation des mots, `escapeshellarg` et `timeout` ;
  messages de la discussion echappes a l'affichage.
