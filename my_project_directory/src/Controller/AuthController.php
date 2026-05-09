<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Device;
use App\Service\TokenService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;

class AuthController extends AbstractController
{
    private $entityManager;
    private $tokenService;
    private $passwordHasher;

    public function __construct(
        EntityManagerInterface $entityManager,
        TokenService $tokenService,
        UserPasswordHasherInterface $passwordHasher
    ) {
        $this->entityManager = $entityManager;
        $this->tokenService = $tokenService;
        $this->passwordHasher = $passwordHasher;
    }



    #[Route('/api/login', name: 'api_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;

        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        
        if (!$user || !$this->passwordHasher->isPasswordValid($user, $password)) {
            return $this->json(['error' => 'Invalid credentials'], Response::HTTP_UNAUTHORIZED);
        }

        $ip = $request->getClientIp();
        $userAgent = $request->headers->get('User-Agent', 'Unknown');

        $this->tokenService->enforceMaxDevices($user, 5);

        $accessToken = $this->tokenService->createAccessToken($user);
        $plainRefreshToken = $this->tokenService->generatePlainRefreshToken();
        $hashedRefreshToken = $this->tokenService->createRefreshToken();

        $device = new Device();
        $device->setUser($user);
        $device->setUserAgent($userAgent);
        $device->setIp($ip);
        $device->setRefreshToken($hashedRefreshToken);
        $device->setExpiresAt(new \DateTimeImmutable('+7 days'));
        $device->setIsRevoked(false);
        $device->setIsCompromised(false);
        $device->setLastUsedAt(new \DateTimeImmutable());

        $this->entityManager->persist($device);
        $this->entityManager->flush();

        return $this->json([
            'access_token' => $accessToken,
            'refresh_token' => $plainRefreshToken,
            'device_id' => $device->getId()
        ]);
    }



    #[Route('/api/token/refresh', name: 'api_refresh', methods: ['POST'])]
    public function refreshToken(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $oldRefreshToken = $data['refresh_token'] ?? null;
        $deviceId = $data['device_id'] ?? null;

        if (!$oldRefreshToken || !$deviceId) {
            return $this->json(['error' => 'refresh_token and device_id required'], Response::HTTP_BAD_REQUEST);
        }

    
        $device = $this->entityManager->getRepository(Device::class)->find($deviceId);
        
        if (!$device || $device->isRevoked() || $device->isCompromised()) {
            return $this->json(['error' => 'Invalid device'], Response::HTTP_UNAUTHORIZED);
        }

        $user = $device->getUser();

       
        if (!$this->tokenService->verifyRefreshToken($oldRefreshToken, $device->getRefreshToken())) {
            
            $device->setIsCompromised(true);
            
            foreach ($user->getDevices() as $userDevice) {
                $userDevice->setIsRevoked(true);
            }
            
            $this->entityManager->flush();
            
            return $this->json(['error' => 'Token stolen! All devices revoked'], Response::HTTP_UNAUTHORIZED);
        }

        if ($device->getExpiresAt() < new \DateTimeImmutable()) {
            return $this->json(['error' => 'Refresh token expired'], Response::HTTP_UNAUTHORIZED);
        }

        $newAccessToken = $this->tokenService->createAccessToken($user);
        $newPlainRefreshToken = $this->tokenService->generatePlainRefreshToken();
        $newHashedRefreshToken = $this->tokenService->createRefreshToken();

        $device->setRefreshToken($newHashedRefreshToken);
        $device->setExpiresAt(new \DateTimeImmutable('+7 days'));
        $device->setLastUsedAt(new \DateTimeImmutable());
        
        $this->entityManager->flush();

        return $this->json([
            'access_token' => $newAccessToken,
            'refresh_token' => $newPlainRefreshToken,
            'device_id' => $device->getId()
        ]);
    }


    #[Route('/api/logout', name: 'api_logout', methods: ['POST'])]
    public function logout(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $deviceId = $data['device_id'] ?? null;

        if (!$deviceId) {
            return $this->json(['error' => 'device_id required'], Response::HTTP_BAD_REQUEST);
        }

        $device = $this->entityManager->getRepository(Device::class)->find($deviceId);
        
        if ($device) {
            $device->setIsRevoked(true);
            $this->entityManager->flush();
        }

        return $this->json(['message' => 'Logged out successfully']);
    }


    #[Route('/api/devices', name: 'api_devices', methods: ['GET'])]
    public function getUserDevices(Request $request): JsonResponse
    {
        
        $user = $this->getUser();
        
        if (!$user) {
            return $this->json(['error' => 'User not found'], Response::HTTP_UNAUTHORIZED);
        }

        $devices = $user->getDevices();
        $devicesData = [];

        foreach ($devices as $device) {
            $devicesData[] = [
                'id' => $device->getId(),
                'ip' => $device->getIp(),
                'userAgent' => $device->getUserAgent(),
                'lastUsedAt' => $device->getLastUsedAt()->format('Y-m-d H:i:s'),
                'isRevoked' => $device->isRevoked(),
                'isCompromised' => $device->isCompromised()
            ];
        }

        return $this->json(['devices' => $devicesData]);
    }
}