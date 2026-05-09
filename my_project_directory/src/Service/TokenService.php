<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Device;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class TokenService
{
    private $jwtManager;
    private $entityManager;
    private $tokenStorage;

    public function __construct(
        JWTTokenManagerInterface $jwtManager,
        EntityManagerInterface $entityManager,
        TokenStorageInterface $tokenStorage
    ) {
        $this->jwtManager = $jwtManager;
        $this->entityManager = $entityManager;
        $this->tokenStorage = $tokenStorage;
    }

    public function createAccessToken(User $user): string
    {
        return $this->jwtManager->create($user);
    }

    public function createRefreshToken(): string
    {
        $randomBytes = random_bytes(64);
        $hexString = bin2hex($randomBytes);
        return password_hash($hexString, PASSWORD_BCRYPT);
    }

    public function generatePlainRefreshToken(): string
    {
        return bin2hex(random_bytes(64));
    }

    public function verifyRefreshToken(string $plainToken, string $hashedToken): bool
    {
        return password_verify($plainToken, $hashedToken);
    }

    public function revokeAllUserDevices(User $user): void
    {
        foreach ($user->getDevices() as $device) {
            $device->setIsRevoked(true);
        }
        $this->entityManager->flush();
    }

    public function enforceMaxDevices(User $user, int $maxDevices = 5): void
    {
        $devices = $user->getDevices()->filter(function(Device $device) {
            return !$device->isRevoked() && !$device->isCompromised();
        });

        if ($devices->count() > $maxDevices) {
            $toDelete = $devices->slice(0, $devices->count() - $maxDevices);
            foreach ($toDelete as $device) {
                $this->entityManager->remove($device);
            }
            $this->entityManager->flush();
        }
    }
}