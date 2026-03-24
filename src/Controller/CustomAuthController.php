<?php
namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class CustomAuthController extends AbstractController
{
    #[Route('/api/custom-login', name: 'api_custom_login', methods: ['POST'])]
    public function customLogin(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher,
        JWTTokenManagerInterface $jwtManager
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        
        $user = $em->getRepository(User::class)->findOneBy(['email' => $data['email']]);
        
        if (!$user) {
            return $this->json(['error' => 'User not found'], 404);
        }
        
        $isValid = $passwordHasher->isPasswordValid($user, $data['password']);
        
        if (!$isValid) {
            return $this->json(['error' => 'Invalid password'], 401);
        }
        
        $user->setLastLoginAt(new \DateTime());
        $em->flush();
        
        $token = $jwtManager->create($user);
        
        return $this->json([
            'success' => true,
            'token' => $token,
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'username' => $user->getUsername(),
                'roles' => $user->getRoles()
            ]
        ]);
    }
}