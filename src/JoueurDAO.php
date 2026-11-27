<?php

// toutes les requetes sur les joueurs (tables joueur, profil, reinitialisation du module L2)
// le hachage des mots de passe est fait par PostgreSQL (pgcrypto, bcrypt)
class JoueurDAO
{
    public function __construct(private PDO $pdo)
    {
    }

    // renvoie le nouveau joueur, ou null si le pseudo ou l'email est deja pris
    public function inscrire(string $pseudo, string $motDePasse, string $email): ?Joueur
    {
        try {
            $req = $this->pdo->prepare('SELECT inscrire(:pseudo, :mdp, :email) AS id');
            $req->execute(['pseudo' => $pseudo, 'mdp' => $motDePasse, 'email' => $email]);
            return new Joueur($req->fetch()['id'], $pseudo);
        } catch (PDOException $e) {
            // 23505 = valeur deja presente dans une colonne UNIQUE
            if ($e->getCode() === '23505') {
                return null;
            }
            throw $e;
        }
    }

    // renvoie le joueur si le mot de passe est bon, null sinon
    public function connecter(string $pseudo, string $motDePasse): ?Joueur
    {
        $req = $this->pdo->prepare('SELECT verifier_connexion(:pseudo, :mdp) AS id');
        $req->execute(['pseudo' => $pseudo, 'mdp' => $motDePasse]);
        $id = $req->fetch()['id'];
        if ($id === null) {
            return null;
        }
        return new Joueur($id, $pseudo);
    }

    // nombre de connexions ratees sur ce pseudo pendant les 15 dernieres minutes
    public function essaisRates(string $pseudo): int
    {
        $req = $this->pdo->prepare(
            "SELECT count(*) FROM connexion_ratee
             WHERE pseudo = :pseudo AND date_essai > now() - interval '15 minutes'"
        );
        $req->execute(['pseudo' => $pseudo]);
        return (int) $req->fetchColumn();
    }

    public function noterEchec(string $pseudo): void
    {
        $req = $this->pdo->prepare('INSERT INTO connexion_ratee (pseudo) VALUES (:pseudo)');
        $req->execute(['pseudo' => substr($pseudo, 0, 30)]);
        // on ne garde pas les vieux essais
        $this->pdo->exec("DELETE FROM connexion_ratee WHERE date_essai < now() - interval '1 day'");
    }

    public function effacerEchecs(string $pseudo): void
    {
        $req = $this->pdo->prepare('DELETE FROM connexion_ratee WHERE pseudo = :pseudo');
        $req->execute(['pseudo' => $pseudo]);
    }

    // les dernieres parties du joueur : date, grille, son score et ses mots
    // le @> ("contient") utilise l'index GIN du module L2
    public function parties(int $joueurId, int $nombre): array
    {
        $req = $this->pdo->prepare(
            "SELECT p.id, p.date_partie, p.donnees -> 'grille' AS grille, j -> 'score' AS score, j -> 'mots' AS mots
             FROM partie p, jsonb_array_elements(p.donnees -> 'joueurs') AS j
             WHERE p.donnees @> jsonb_build_object('joueurs', jsonb_build_array(jsonb_build_object('joueur_id', CAST(:id1 AS INT))))
               AND (j ->> 'joueur_id')::INT = :id2
             ORDER BY p.date_partie DESC
             LIMIT :nombre"
        );
        $req->execute(['id1' => $joueurId, 'id2' => $joueurId, 'nombre' => $nombre]);
        $parties = [];
        foreach ($req->fetchAll() as $ligne) {
            $parties[] = [
                'id' => $ligne['id'],
                'date' => substr($ligne['date_partie'], 0, 16),
                'grille' => implode(' ', json_decode($ligne['grille'])),
                'score' => json_decode($ligne['score']),
                'mots' => implode(' ', json_decode($ligne['mots'])),
            ];
        }
        return $parties;
    }

    // cree un code de reinitialisation valable 1 heure, renvoie le code (null si email inconnu)
    public function creerReinitialisation(string $email): ?string
    {
        $req = $this->pdo->prepare('SELECT joueur_id FROM profil WHERE email = :email');
        $req->execute(['email' => $email]);
        $ligne = $req->fetch();
        if ($ligne === false) {
            return null;
        }

        $jeton = bin2hex(random_bytes(32));
        // on ne garde que le hache du code : si la base fuit, les codes ne servent a rien
        $req = $this->pdo->prepare(
            "INSERT INTO reinitialisation (joueur_id, jeton, expire_le)
             VALUES (:id, :jeton, now() + interval '1 hour')
             ON CONFLICT (joueur_id) DO UPDATE SET jeton = EXCLUDED.jeton, expire_le = EXCLUDED.expire_le"
        );
        $req->execute(['id' => $ligne['joueur_id'], 'jeton' => hash('sha256', $jeton)]);
        return $jeton;
    }

    public function jetonValide(string $jeton): bool
    {
        $req = $this->pdo->prepare('SELECT 1 FROM reinitialisation WHERE jeton = :jeton AND expire_le > now()');
        $req->execute(['jeton' => hash('sha256', $jeton)]);
        return $req->fetch() !== false;
    }

    // change le mot de passe si le code est bon et pas expire, puis supprime le code
    public function reinitialiser(string $jeton, string $nouveauMotDePasse): bool
    {
        $req = $this->pdo->prepare(
            "UPDATE joueur SET mot_de_passe = crypt(:mdp, gen_salt('bf'))
             WHERE id = (SELECT joueur_id FROM reinitialisation WHERE jeton = :jeton AND expire_le > now())"
        );
        $req->execute(['mdp' => $nouveauMotDePasse, 'jeton' => hash('sha256', $jeton)]);
        if ($req->rowCount() === 0) {
            return false;
        }
        $req = $this->pdo->prepare('DELETE FROM reinitialisation WHERE jeton = :jeton');
        $req->execute(['jeton' => hash('sha256', $jeton)]);
        return true;
    }
}
