// liste des conditions du mot de passe : rouge tant qu'une condition manque, vert quand elle est remplie
// (fichier separe car la politique de securite du site interdit le JavaScript ecrit dans la page)
// le serveur verifie de toute facon la meme regle (Joueur::motDePasseValide)
document.addEventListener('DOMContentLoaded', function () {
    var mdp = document.getElementById('mot_de_passe');
    var confirmation = document.getElementById('confirmation');
    var liste = document.getElementById('regles');
    if (!mdp || !confirmation || !liste) {
        return;
    }

    var tests = {
        longueur: function (v) { return v.length >= 12; },
        majuscule: function (v) { return /[A-Z]/.test(v); },
        minuscule: function (v) { return /[a-z]/.test(v); },
        chiffre: function (v) { return /[0-9]/.test(v); },
        special: function (v) { return /[^A-Za-z0-9]/.test(v); },
        identiques: function (v) { return v !== '' && v === confirmation.value; }
    };

    function mettreAJour() {
        liste.querySelectorAll('li').forEach(function (li) {
            var ok = tests[li.dataset.regle](mdp.value);
            li.classList.toggle('ok', ok);
            li.classList.toggle('manque', !ok);
        });
    }

    mdp.addEventListener('input', mettreAJour);
    confirmation.addEventListener('input', mettreAJour);
    mettreAJour();
});
