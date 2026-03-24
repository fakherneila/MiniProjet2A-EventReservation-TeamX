<?php
// src/Service/PasskeyAuthService.php
namespace App\Service;

use App\Entity\User;
use App\Entity\WebauthnCredential;
use App\Repository\WebauthnCredentialRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialUserEntity;
use Webauthn\Server;

class PasskeyAuthService
{
    public function __construct(
        private Server $webauthnServer,
        private EntityManagerInterface $entityManager,
        private SessionInterface $session,
        private WebauthnCredentialRepository $credRepo,
        private UserRepository $userRepo
    ) {}

    public function getRegistrationOptions(User $user): array
    {
        $userEntity = new PublicKeyCredentialUserEntity(
            $user->getEmail(),
            $user->getId()->toBinary(),
            $user->getEmail(),
            $user->getUsername()
        );

        $options = $this->webauthnServer->generatePublicKeyCredentialCreationOptions(
            $userEntity,
            authenticatorSelection: null,
            excludeCredentials: $this->getExcludedCredentials($user)
        );

        $this->session->set('webauthn_registration', $options);
        return $options->jsonSerialize();
    }

    public function verifyRegistration(string $response, User $user): void
    {
        $options = $this->session->get('webauthn_registration');
        $userEntity = new PublicKeyCredentialUserEntity(
            $user->getEmail(),
            $user->getId()->toBinary(),
            $user->getEmail(),
            $user->getUsername()
        );

        $credential = $this->webauthnServer->loadAndCheckAttestationResponse(
            $response, $options, $userEntity
        );

        $webauthnCred = new WebauthnCredential();
        $webauthnCred->setOwner($user);
        $webauthnCred->setCredentialId(base64_encode($credential->getPublicKeyCredentialId()));
        $webauthnCred->setPublicKey(base64_encode($credential->getPublicKeyCredentialSource()->getPublicKey()));
        $webauthnCred->setSignCount($credential->getPublicKeyCredentialSource()->getCounter());

        $this->entityManager->persist($webauthnCred);
        $this->entityManager->flush();

        $this->session->remove('webauthn_registration');
    }

    public function getLoginOptions(): array
    {
        $options = $this->webauthnServer->generatePublicKeyCredentialRequestOptions();
        $this->session->set('webauthn_login', $options);
        return $options->jsonSerialize();
    }

    public function verifyLogin(string $response): User
    {
        $options = $this->session->get('webauthn_login');
        $credential = $this->webauthnServer->loadAndCheckAssertionResponse($response, $options);
        
        $credentialId = base64_encode($credential->getPublicKeyCredentialId());
        $entity = $this->credRepo->findByCredentialId($credentialId);
        
        if (!$entity) {
            throw new \Exception('Credential not found');
        }
        
        $entity->setLastUsedAt(new \DateTime());
        $entity->setSignCount($credential->getPublicKeyCredentialSource()->getCounter());
        $this->entityManager->flush();
        
        $this->session->remove('webauthn_login');
        return $entity->getOwner();
    }

    private function getExcludedCredentials(User $user): array
    {
        $excluded = [];
        foreach ($user->getWebauthnCredentials() as $cred) {
            $excluded[] = new \Webauthn\PublicKeyCredentialDescriptor(
                \Webauthn\PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
                base64_decode($cred->getCredentialId())
            );
        }
        return $excluded;
    }
}