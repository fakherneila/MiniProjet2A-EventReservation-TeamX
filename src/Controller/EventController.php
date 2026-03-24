<?php
// src/Controller/EventController.php
namespace App\Controller;

use App\Entity\Event;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/events')]
class EventController extends AbstractController
{
    public function __construct(private EntityManagerInterface $entityManager) {}

    #[Route('', name: 'api_events_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $events = $this->entityManager->getRepository(Event::class)->findAll();
        
        $data = array_map(function(Event $event) {
            return [
                'id' => $event->getId(),
                'title' => $event->getTitle(),
                'description' => $event->getDescription(),
                'date' => $event->getDate()->format('Y-m-d H:i:s'),
                'location' => $event->getLocation(),
                'seats' => $event->getSeats(),
                'image' => $event->getImage(),
                'available_seats' => $event->getAvailableSeats()
            ];
        }, $events);
        
        return $this->json($data);
    }
    
    #[Route('/{id}', name: 'api_events_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $event = $this->entityManager->getRepository(Event::class)->find($id);
        
        if (!$event) {
            return $this->json(['error' => 'Event not found'], Response::HTTP_NOT_FOUND);
        }
        
        return $this->json([
            'id' => $event->getId(),
            'title' => $event->getTitle(),
            'description' => $event->getDescription(),
            'date' => $event->getDate()->format('Y-m-d H:i:s'),
            'location' => $event->getLocation(),
            'seats' => $event->getSeats(),
            'image' => $event->getImage(),
            'available_seats' => $event->getAvailableSeats()
        ]);
    }
    
    #[Route('/admin/create', name: 'api_events_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $data = json_decode($request->getContent(), true);
        
        $event = new Event();
        $event->setTitle($data['title']);
        $event->setDescription($data['description']);
        $event->setDate(new \DateTime($data['date']));
        $event->setLocation($data['location']);
        $event->setSeats($data['seats']);
        $event->setImage($data['image'] ?? null);
        
        $this->entityManager->persist($event);
        $this->entityManager->flush();
        
        return $this->json(['message' => 'Event created successfully', 'id' => $event->getId()], Response::HTTP_CREATED);
    }
    
    #[Route('/admin/{id}', name: 'api_events_update', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $event = $this->entityManager->getRepository(Event::class)->find($id);
        
        if (!$event) {
            return $this->json(['error' => 'Event not found'], Response::HTTP_NOT_FOUND);
        }
        
        $data = json_decode($request->getContent(), true);
        
        if (isset($data['title'])) $event->setTitle($data['title']);
        if (isset($data['description'])) $event->setDescription($data['description']);
        if (isset($data['date'])) $event->setDate(new \DateTime($data['date']));
        if (isset($data['location'])) $event->setLocation($data['location']);
        if (isset($data['seats'])) $event->setSeats($data['seats']);
        if (isset($data['image'])) $event->setImage($data['image']);
        
        $this->entityManager->flush();
        
        return $this->json(['message' => 'Event updated successfully']);
    }
    
    #[Route('/admin/{id}', name: 'api_events_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $event = $this->entityManager->getRepository(Event::class)->find($id);
        
        if (!$event) {
            return $this->json(['error' => 'Event not found'], Response::HTTP_NOT_FOUND);
        }
        
        $this->entityManager->remove($event);
        $this->entityManager->flush();
        
        return $this->json(['message' => 'Event deleted successfully']);
    }
}