#!/bin/bash
# teste le parcours complet du site avec curl :
# inscription -> deconnexion -> connexion -> mot de passe oublie -> nouveau mot de passe -> connexion
# il faut la base "boggle" du module L2 (bash ../bdd-sql/lancer_tout.sh boggle)

cd "$(dirname "$0")/.." || exit 1
PORT=8765
php -S localhost:$PORT -t public >/dev/null 2>&1 &
SERVEUR=$!
sleep 1
URL=http://localhost:$PORT
COOKIES=$(mktemp)
rm -rf mails
OK=0
KO=0

verifier() {
    if echo "$2" | grep -q "$3"; then
        echo "OK     $1"; OK=$((OK + 1))
    else
        echo "ECHEC  $1 (on attendait : $3)"; KO=$((KO + 1))
    fi
}

# recupere le jeton CSRF d'une page
csrf() {
    curl -s -b $COOKIES -c $COOKIES "$URL/$1" | grep -o 'name="csrf" value="[^"]*"' | head -1 | cut -d'"' -f4
}

# deconnexion avec le bouton du site (POST + jeton)
deconnecter() {
    curl -s -b $COOKIES -c $COOKIES "$URL/deconnexion.php" --data-urlencode "csrf=$(csrf mes_parties.php)" >/dev/null
}

P=test$RANDOM
E=$P@exemple.fr

r=$(curl -s -L -b $COOKIES -c $COOKIES "$URL/inscription.php" --data-urlencode "csrf=$(csrf inscription.php)" \
    -d "pseudo=$P&email=$E&mot_de_passe=Secret#2026abc&confirmation=Secret#2026abc")
verifier "inscription puis accueil" "$r" "Bonjour <strong>$P</strong>"

r=$(curl -s -b $COOKIES -c $COOKIES "$URL/inscription.php" --data-urlencode "csrf=$(csrf inscription.php)" \
    -d "pseudo=$P&email=autre$E&mot_de_passe=Secret#2026abc&confirmation=Secret#2026abc")
verifier "pseudo deja pris" "$r" "deja utilise"

r=$(curl -s -b $COOKIES -c $COOKIES "$URL/inscription.php" --data-urlencode "csrf=$(csrf inscription.php)" \
    -d "pseudo=a&email=pasunmail&mot_de_passe=court&confirmation=autre")
verifier "formulaire invalide : 4 erreurs" "$(echo "$r" | grep -c 'class="erreur"')" "4"

# mots de passe faibles refuses (dont l'exemple admin / admin1234 donne en cours)
for mdp in 'admin1234' 'Admin1234567' 'admin#1234567' 'ADMIN#1234567'; do
    r=$(curl -s -b $COOKIES -c $COOKIES "$URL/inscription.php" --data-urlencode "csrf=$(csrf inscription.php)" \
        -d "pseudo=$P&email=f$E" --data-urlencode "mot_de_passe=$mdp" --data-urlencode "confirmation=$mdp")
    verifier "mot de passe faible refuse ($mdp)" "$r" "au moins 12 caracteres"
done

r=$(curl -s -b $COOKIES -c $COOKIES "$URL/inscription.php" \
    -d "csrf=faux&pseudo=x$P&email=x$E&mot_de_passe=Secret#2026abc&confirmation=Secret#2026abc")
verifier "jeton CSRF faux refuse" "$r" "Formulaire expire"

deconnecter
r=$(curl -s -b $COOKIES -c $COOKIES "$URL/index.php")
verifier "deconnexion" "$r" "Se connecter"

r=$(curl -s -b $COOKIES -c $COOKIES "$URL/connexion.php" --data-urlencode "csrf=$(csrf connexion.php)" \
    -d "pseudo=$P&mot_de_passe=mauvais")
verifier "connexion mauvais mot de passe" "$r" "Pseudo ou mot de passe incorrect"

r=$(curl -s -L -b $COOKIES -c $COOKIES "$URL/connexion.php" --data-urlencode "csrf=$(csrf connexion.php)" \
    -d "pseudo=$P&mot_de_passe=Secret#2026abc")
verifier "connexion" "$r" "Bonjour <strong>$P</strong>"
deconnecter

r=$(curl -s -b $COOKIES -c $COOKIES "$URL/mot_de_passe_oublie.php" --data-urlencode "csrf=$(csrf mot_de_passe_oublie.php)" \
    -d "email=inconnu@exemple.fr")
verifier "mot de passe oublie (adresse inconnue, meme message)" "$r" "Si cette adresse"

r=$(curl -s -b $COOKIES -c $COOKIES "$URL/mot_de_passe_oublie.php" --data-urlencode "csrf=$(csrf mot_de_passe_oublie.php)" \
    -d "email=$E")
verifier "mot de passe oublie" "$r" "Si cette adresse"
LIEN=$(cat mails/*.txt 2>/dev/null | grep -o 'http[^ ]*jeton=[0-9a-f]*')
verifier "mail ecrit avec le lien" "$LIEN" "jeton="
JETON=${LIEN##*jeton=}

r=$(curl -s -b $COOKIES -c $COOKIES "$URL/reinitialiser.php?jeton=$JETON" \
    --data-urlencode "csrf=$(csrf "reinitialiser.php?jeton=$JETON")" -d "mot_de_passe=Nouveau#4567xy&confirmation=Nouveau#4567xy")
verifier "nouveau mot de passe" "$r" "Mot de passe change"

r=$(curl -s -b $COOKIES -c $COOKIES "$URL/reinitialiser.php?jeton=$JETON")
verifier "le lien ne sert qu'une fois" "$r" "a expire ou a deja servi"

r=$(curl -s -b $COOKIES -c $COOKIES "$URL/connexion.php" --data-urlencode "csrf=$(csrf connexion.php)" \
    -d "pseudo=$P&mot_de_passe=Secret#2026abc")
verifier "ancien mot de passe refuse" "$r" "incorrect"

r=$(curl -s -L -b $COOKIES -c $COOKIES "$URL/connexion.php" --data-urlencode "csrf=$(csrf connexion.php)" \
    -d "pseudo=$P&mot_de_passe=Nouveau#4567xy")
verifier "connexion avec le nouveau mot de passe" "$r" "Bonjour <strong>$P</strong>"

r=$(curl -s -b $COOKIES -c $COOKIES "$URL/mes_parties.php")
verifier "mes parties (nouveau joueur : aucune)" "$r" "pas encore joue"
verifier "bouton nouvelle partie" "$r" "Nouvelle partie"
r=$(curl -s -b $COOKIES -c $COOKIES "$URL/nouvelle_partie.php")
verifier "page provisoire nouvelle partie" "$r" "Grille en preparation"

curl -s -b $COOKIES -c $COOKIES "$URL/deconnexion.php" >/dev/null
r=$(curl -s -b $COOKIES -c $COOKIES "$URL/mes_parties.php")
verifier "un simple lien ne deconnecte pas" "$r" "Bonjour <strong>$P</strong>"
deconnecter

# joueur7 vient des donnees de test du L2 (mot de passe mdp7)
curl -s -b $COOKIES -c $COOKIES "$URL/connexion.php" --data-urlencode "csrf=$(csrf connexion.php)" \
    -d "pseudo=joueur7&mot_de_passe=mdp7" >/dev/null
r=$(curl -s -b $COOKIES -c $COOKIES "$URL/mes_parties.php")
verifier "mes parties (joueur7 : 20 lignes)" "$(echo "$r" | grep -c '<td class="grille">')" "20"
deconnecter
r=$(curl -s -b $COOKIES -c $COOKIES -o /dev/null -w '%{redirect_url}' "$URL/mes_parties.php")
verifier "mes parties sans etre connecte -> connexion" "$r" "connexion.php"
r=$(curl -s -b $COOKIES -c $COOKIES -o /dev/null -w '%{redirect_url}' "$URL/nouvelle_partie.php")
verifier "nouvelle partie sans etre connecte -> connexion" "$r" "connexion.php"

# 5 essais rates, le 6e est bloque meme avec le bon mot de passe
for i in 1 2 3 4 5; do
    curl -s -b $COOKIES -c $COOKIES "$URL/connexion.php" --data-urlencode "csrf=$(csrf connexion.php)" \
        -d "pseudo=$P&mot_de_passe=faux$i" >/dev/null
done
r=$(curl -s -b $COOKIES -c $COOKIES "$URL/connexion.php" --data-urlencode "csrf=$(csrf connexion.php)" \
    -d "pseudo=$P&mot_de_passe=Nouveau#4567xy")
verifier "blocage apres 5 essais rates" "$r" "Reessayez dans 15 minutes"

r=$(curl -s -D - -o /dev/null -b $COOKIES -c $COOKIES "$URL/index.php")
verifier "en-tete anti-iframe" "$r" "X-Frame-Options: DENY"
verifier "politique de contenu" "$r" "Content-Security-Policy"
verifier "cookie de session HttpOnly" "$(curl -s -D - -o /dev/null "$URL/index.php")" "HttpOnly"

verifier "pas d'injection HTML" "$(curl -s "$URL/connexion.php" -d 'csrf=x&pseudo=<b>pirate</b>&mot_de_passe=x')" "&lt;b&gt;pirate"

kill $SERVEUR
rm -f $COOKIES
rm -rf mails
echo
echo "Resultat : $OK OK, $KO echec(s)"
[ "$KO" = 0 ]
