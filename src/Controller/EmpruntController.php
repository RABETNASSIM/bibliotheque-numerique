<?php

namespace App\Controller;

use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Repository\EmpruntRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/emprunt')]
final class EmpruntController extends AbstractController
{
    /**
     * L'utilisateur demande un emprunt
     */
    #[Route('/demander/{id}', name: 'app_emprunt_demander', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function demander(
        Livre $livre,
        EntityManagerInterface $entityManager,
        EmpruntRepository $empruntRepository
    ): Response {

        // Vérifie si l'utilisateur a déjà une demande pour ce livre
        if ($empruntRepository->existeDeja($this->getUser(), $livre)) {

            $this->addFlash(
                'warning',
                'Vous avez déjà effectué une demande pour ce livre.'
            );

            return $this->redirectToRoute('app_home');
        }


        // Vérifie la limite de 5 livres empruntés
        $nombreEmpruntsAcceptes = 0;

        foreach ($this->getUser()->getEmprunts() as $emprunt) {

            if ($emprunt->getStatut() === Emprunt::ACCEPTE) {
                $nombreEmpruntsAcceptes++;
            }
        }


        if ($nombreEmpruntsAcceptes >= 5) {

            $this->addFlash(
                'warning',
                'Vous avez atteint la limite de 5 livres empruntés.'
            );

            return $this->redirectToRoute('app_home');
        }


        // Création de la demande
        $emprunt = new Emprunt();

        $emprunt->setLivre($livre);
        $emprunt->setUser($this->getUser());


        $entityManager->persist($emprunt);
        $entityManager->flush();


        $this->addFlash(
            'success',
            'Votre demande d’emprunt a été envoyée. Elle est en attente de validation.'
        );


        return $this->redirectToRoute('app_home');
    }


    /**
     * Voir les emprunts de l'utilisateur connecté
     */
    #[Route('/mes-emprunts', name: 'app_emprunt_mes_emprunts', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function mesEmprunts(): Response
    {
        $user = $this->getUser();

        return $this->render('emprunt/index.html.twig', [
            'emprunts' => $user->getEmprunts(),
        ]);
    }


    /**
     * L'utilisateur retourne un livre
     */
    #[Route('/{id}/retourner', name: 'app_emprunt_retourner', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function retourner(
        Emprunt $emprunt,
        EntityManagerInterface $entityManager
    ): Response {

        // Vérifie que l'emprunt appartient bien à l'utilisateur connecté
        if ($emprunt->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }


        // Seuls les emprunts acceptés peuvent être retournés
        if ($emprunt->getStatut() !== Emprunt::ACCEPTE) {

            $this->addFlash(
                'danger',
                'Ce livre ne peut pas être retourné.'
            );

            return $this->redirectToRoute('app_emprunt_mes_emprunts');
        }


        $emprunt->setStatut(Emprunt::RETOURNE);
        $emprunt->setDateRetour(new \DateTime());


        $entityManager->flush();


        $this->addFlash(
            'success',
            'Le livre a bien été retourné.'
        );


        return $this->redirectToRoute('app_emprunt_mes_emprunts');
    }


    /**
     * Administration : voir toutes les demandes
     */
    #[Route('/admin', name: 'app_emprunt_admin', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function admin(
        EmpruntRepository $empruntRepository
    ): Response {

        return $this->render('emprunt/admin.html.twig', [
            'emprunts' => $empruntRepository->findAll(),
        ]);
    }


    /**
     * Administration : accepter un emprunt
     */
    #[Route('/{id}/accepter', name: 'app_emprunt_accepter', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function accepter(
        Emprunt $emprunt,
        EntityManagerInterface $entityManager
    ): Response {

        $emprunt->setStatut(Emprunt::ACCEPTE);
        $emprunt->setDateValidation(new \DateTime());


        $entityManager->flush();


        $this->addFlash(
            'success',
            'La demande d’emprunt a été acceptée.'
        );


        return $this->redirectToRoute('app_emprunt_admin');
    }


    /**
     * Administration : refuser un emprunt
     */
    #[Route('/{id}/refuser', name: 'app_emprunt_refuser', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function refuser(
        Emprunt $emprunt,
        EntityManagerInterface $entityManager
    ): Response {

        $emprunt->setStatut(Emprunt::REFUSE);


        $entityManager->flush();


        $this->addFlash(
            'success',
            'La demande d’emprunt a été refusée.'
        );


        return $this->redirectToRoute('app_emprunt_admin');
    }
}