<?php
// src/Controller/AdminController.php
namespace App\Controller;

use App\Entity\Event;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/admin')]
class AdminController extends AbstractController
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    #[Route('/dashboard', name: 'api_admin_dashboard', methods: ['GET'])]
    public function dashboard(): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $users = $this->entityManager->getRepository(User::class)->findAll();
        $events = $this->entityManager->getRepository(Event::class)->findAll();
        $reservations = $this->entityManager->getRepository(Reservation::class)->findAll();
        
        $upcomingEvents = array_filter($events, function(Event $event) {
            return $event->getDate() > new \DateTime();
        });
        
        $confirmedReservations = array_filter($reservations, function(Reservation $res) {
            return $res->getStatus() === 'confirmed';
        });
        
        return $this->json([
            'statistics' => [
                'total_users' => count($users),
                'total_events' => count($events),
                'upcoming_events' => count($upcomingEvents),
                'total_reservations' => count($reservations),
                'confirmed_reservations' => count($confirmedReservations)
            ]
        ]);
    }
    
    #[Route('/users', name: 'api_admin_users', methods: ['GET'])]
    public function listUsers(): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $users = $this->entityManager->getRepository(User::class)->findAll();
        
        $data = array_map(function(User $user) {
            return [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'username' => $user->getUsername(),
                'roles' => $user->getRoles(),
                'last_login' => $user->getLastLoginAt() ? $user->getLastLoginAt()->format('Y-m-d H:i:s') : null
            ];
        }, $users);
        
        return $this->json($data);
    }
}