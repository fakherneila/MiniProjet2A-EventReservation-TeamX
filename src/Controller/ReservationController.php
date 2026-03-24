<?php
// src/Controller/ReservationController.php
namespace App\Controller;

use App\Entity\Event;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api')]
class ReservationController extends AbstractController
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    #[Route('/events/{id}/reserve', name: 'api_reserve', methods: ['POST'])]
    public function reserve(int $id, Request $request): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }
        
        $event = $this->entityManager->getRepository(Event::class)->find($id);
        
        if (!$event) {
            return $this->json(['error' => 'Event not found'], Response::HTTP_NOT_FOUND);
        }
        
        if ($event->getDate() < new \DateTime()) {
            return $this->json(['error' => 'Cannot reserve past events'], Response::HTTP_BAD_REQUEST);
        }
        
        $existingReservation = $this->entityManager->getRepository(Reservation::class)
            ->findOneBy(['event' => $event, 'attendee' => $user]);
        
        if ($existingReservation) {
            return $this->json(['error' => 'You already reserved this event'], Response::HTTP_CONFLICT);
        }
        
        if ($event->getAvailableSeats() <= 0) {
            return $this->json(['error' => 'No seats available'], Response::HTTP_CONFLICT);
        }
        
        $data = json_decode($request->getContent(), true);
        
        $reservation = new Reservation();
        $reservation->setEvent($event);
        $reservation->setAttendee($user);
        $reservation->setName($data['name'] ?? $user->getUsername() ?? $user->getEmail());
        $reservation->setEmail($data['email'] ?? $user->getEmail());
        $reservation->setPhone($data['phone'] ?? '');
        $reservation->setStatus('confirmed');
        
        $this->entityManager->persist($reservation);
        $this->entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Reservation confirmed',
            'reservation_id' => $reservation->getId()
        ], Response::HTTP_CREATED);
    }
    
    #[Route('/my-reservations', name: 'api_my_reservations', methods: ['GET'])]
    public function myReservations(): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }
        
        $reservations = $this->entityManager->getRepository(Reservation::class)
            ->findBy(['attendee' => $user]);
        
        $data = array_map(function(Reservation $reservation) {
            return [
                'id' => $reservation->getId(),
                'event' => [
                    'id' => $reservation->getEvent()->getId(),
                    'title' => $reservation->getEvent()->getTitle(),
                    'date' => $reservation->getEvent()->getDate()->format('Y-m-d H:i:s'),
                    'location' => $reservation->getEvent()->getLocation()
                ],
                'name' => $reservation->getName(),
                'email' => $reservation->getEmail(),
                'phone' => $reservation->getPhone(),
                'created_at' => $reservation->getCreatedAt()->format('Y-m-d H:i:s'),
                'status' => $reservation->getStatus()
            ];
        }, $reservations);
        
        return $this->json($data);
    }
    
    #[Route('/reservations/{id}/cancel', name: 'api_cancel_reservation', methods: ['DELETE'])]
    public function cancelReservation(int $id): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['error' => 'Authentication required'], Response::HTTP_UNAUTHORIZED);
        }
        
        $reservation = $this->entityManager->getRepository(Reservation::class)->find($id);
        
        if (!$reservation) {
            return $this->json(['error' => 'Reservation not found'], Response::HTTP_NOT_FOUND);
        }
        
        if ($reservation->getAttendee()->getId() !== $user->getId()) {
            return $this->json(['error' => 'You cannot cancel this reservation'], Response::HTTP_FORBIDDEN);
        }
        
        if ($reservation->getEvent()->getDate() < new \DateTime()) {
            return $this->json(['error' => 'Cannot cancel past events'], Response::HTTP_BAD_REQUEST);
        }
        
        $reservation->setStatus('cancelled');
        $this->entityManager->flush();
        
        return $this->json(['message' => 'Reservation cancelled successfully']);
    }
    
    #[Route('/events/{id}/availability', name: 'api_availability', methods: ['GET'])]
    public function checkAvailability(int $id): JsonResponse
    {
        $event = $this->entityManager->getRepository(Event::class)->find($id);
        
        if (!$event) {
            return $this->json(['error' => 'Event not found'], Response::HTTP_NOT_FOUND);
        }
        
        return $this->json([
            'event_id' => $event->getId(),
            'title' => $event->getTitle(),
            'total_seats' => $event->getSeats(),
            'reserved_seats' => count($event->getReservations()),
            'available_seats' => $event->getAvailableSeats(),
            'is_available' => $event->getAvailableSeats() > 0
        ]);
    }
}