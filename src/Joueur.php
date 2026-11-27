<?php

// un joueur connecte
class Joueur
{
    public function __construct(
        private int $id,
        private string $pseudo
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getPseudo(): string
    {
        return $this->pseudo;
    }
}
