<?php
namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class DebugController extends AbstractController
{
    #[Route('/api/debug/users', name: 'api_debug_users', methods: ['GET'])]
    public function listUsers(EntityManagerInterface $em): JsonResponse
    {
        $users = $em->getRepository(User::class)->findAll();
        
        $data = [];
        foreach ($users as $user) {
            $data[] = [
                'email' => $user->getEmail(),
                'username' => $user->getUsername(),
                'has_password' => $user->getPassword() ? true : false
            ];
        }
        
        return $this->json($data);
    }
    
    #[Route('/api/debug/login', name: 'api_debug_login', methods: ['POST'])]
    public function debugLogin(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $passwordHasher): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        $user = $em->getRepository(User::class)->findOneBy(['email' => $data['email']]);
        
        if (!$user) {
            return $this->json(['error' => 'User not found'], 404);
        }
        
        $isValid = $passwordHasher->isPasswordValid($user, $data['password']);
        
        return $this->json([
            'user_found' => true,
            'email' => $user->getEmail(),
            'has_password' => $user->getPassword() ? true : false,
            'password_valid' => $isValid,
            'user_id' => $user->getId()
        ]);
    }
}