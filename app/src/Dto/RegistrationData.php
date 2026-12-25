<?php

declare(strict_types=1);

namespace App\Dto;

final class RegistrationData
{
    public string $fullName = '';
    public string $email = '';
    public string $organizationName = '';
    public string $plainPassword = '';
}
