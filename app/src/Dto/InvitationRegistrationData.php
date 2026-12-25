<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class InvitationRegistrationData
{
    #[Assert\NotBlank(message: 'Укажите имя.')]
    #[Assert\Length(max: 150)]
    public string $fullName = '';

    #[Assert\NotBlank(message: 'Введите пароль.')]
    #[Assert\Length(min: 8, minMessage: 'Пароль должен содержать минимум 8 символов.', max: 4096)]
    public string $plainPassword = '';
}
