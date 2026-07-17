<?php

namespace App\Repository;

use App\Entity\Livre;
use App\Entity\Emprunt;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Livre>
 */
class LivreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Livre::class);
    }

    /**
     * Vérifie si un livre est disponible
     */
    public function estDisponible(Livre $livre): bool
    {
        $empruntActif = $this->getEntityManager()
            ->getRepository(Emprunt::class)
            ->findOneBy([
                'livre' => $livre,
                'statut' => Emprunt::ACCEPTE,
            ]);

        return $empruntActif === null;
    }

    /**
     * Recherche par titre ou auteur
     */
    public function rechercher(?string $motCle): array
    {
        $qb = $this->createQueryBuilder('l');

        if ($motCle) {
            $qb->where('l.titre LIKE :mot')
               ->orWhere('l.auteur LIKE :mot')
               ->setParameter('mot', '%' . $motCle . '%');
        }

        return $qb->orderBy('l.titre', 'ASC')
                  ->getQuery()
                  ->getResult();
    }
}