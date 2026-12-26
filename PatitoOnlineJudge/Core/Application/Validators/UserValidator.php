<?php

namespace PatitoOnlineJudge\Core\Application\Validators;

use PatitoOnlineJudge\Core\Application\Exceptions\ApplicationException;
use PatitoOnlineJudge\Core\Domain\Abstractions\Repositories\ILoginRepository;
use PatitoOnlineJudge\Core\Domain\DomainObjects\UserDomainObject;

class UserValidator
{
    protected $userRepository;
    private $site_id;

    public function __construct(ILoginRepository $userRepository)
    {
        $this->userRepository = $userRepository;
        $this->site_id = $_SERVER["SITE_ID"];
    }

    public function validate(UserDomainObject $userData)
    {
        $this->validateUsername($userData->userId);
        $this->validateUsernameNotEmpty($userData->userId);
        $this->validateUsernameUniqueness($userData->userId);
        $this->validateNotReserved($userData->userId);
        $this->validateEmailUnique($userData->email);
    }

    // Placeholders of hidden usernames and the hidden names themselves (user_rename) are never given out.
    private function validateNotReserved($userId)
    {
        if (stripos((string)$userId, 'oculto_') === 0 || $this->userRepository->isHiddenName($userId)) {
            throw new ApplicationException("Ese nombre de usuario no está disponible. Elige otro.");
        }
    }

    public function validateProfileToUpdate(UserDomainObject $userData)
    {
        $this->validateName($userData->nick);
        $this->validateUsernameNotEmpty($userData->nick);

        $this->validateName($userData->lastname, "Apellido del usuario");
        $this->validateUsernameNotEmpty($userData->lastname, "Apellido del usuario");

        $this->validateEmailUniqueToChange($userData->email, $userData->userId);
    }

    public function validateNewUserId($newUserId, $currentUserId)
    {
        // Same rule as the admin API (UserService / PublicService.Register).
        if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', (string)$newUserId)) {
            throw new ApplicationException("El nombre de usuario debe tener de 3 a 20 caracteres: letras, números o guion bajo.");
        }

        $this->validateNotReserved($newUserId);

        if ($this->userRepository->isUserIdTaken($newUserId, $currentUserId)) {
            throw new ApplicationException("El nombre de usuario {$newUserId} ya está en uso.");
        }
    }

    protected function validateUsername($username, $field = "nombre de usuario")
    {
        if (strpos($username, ' ') !== false) {
            throw new ApplicationException("El $field no tiene que tener espacios.");
        }

        if (!preg_match('/^[a-zA-Z0-9]+$/', $username)) {
            throw new ApplicationException("El $field contiene caracteres no permitidos.");
        }

        if (strlen($username) < 3) {
            throw new ApplicationException("El $field es muy corto, mínimo 3 caracteres");
        }
    }

    protected function validateName($username, $field = "nombre de usuario")
    {
        if (!preg_match('/^[a-zA-Z0-9 ]+$/', $username)) {
            throw new ApplicationException("El $field contiene caracteres no permitidos.");
        }

        if (strlen($username) < 3) {
            throw new ApplicationException("El $field es muy corto, mínimo 3 caracteres");
        }
    }

    protected function validateUsernameNotEmpty($username, $field = "nombre de usuario")
    {
        if (empty(rtrim(trim($username)))) {
            throw new ApplicationException("El $field no puede estar vacio.");
        }
    }

    protected function validateUsernameUniqueness($username)
    {
        if ($this->userRepository->existsByUserId($username, $this->site_id)) {
            throw new ApplicationException("El nombre de usuario {$username} ya está en uso.");
        }
    }

    protected function validateEmailUnique($email)
    {
        if ($this->userRepository->existsByEmail($email, $this->site_id)) {
            throw new ApplicationException("El correo electrónico {$email} ya está registrado.");
        }
    }

    protected function validateEmailUniqueToChange($email, $userId)
    {
        if ($this->userRepository->isEmailAvailableForChange($email, $userId, $this->site_id)) {
            throw new ApplicationException("El correo electrónico {$email} ya se encuentra en uso por otro usuario registrado.");
        }
    }    
}
