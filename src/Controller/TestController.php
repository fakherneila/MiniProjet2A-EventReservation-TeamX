<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

class TestController extends AbstractController
{
    #[Route('/api/test', name: 'api_test')]
    public function test(): JsonResponse
    {
        return $this->json([
            'message' => 'API is working!',
            'timestamp' => time()
        ]);
    }
}