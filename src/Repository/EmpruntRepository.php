<?php

namespace App\Repository;

use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Emprunt>
 */
class EmpruntRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Emprunt::class);
    }

    /**
     * Vérifie si un utilisateur possède déjà un emprunt pour un livre.
     */
    public function existeDeja(User $user, Livre $livre): ?Emprunt
    {
        return $this->findOneBy([
            'user' => $user,
            'livre' => $livre,
        ]);
    }
}