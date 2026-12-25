<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class InvitationData
{
    #[Assert\NotBlank(message: 'Укажите электронную почту.')]
    #[Assert\Email(message: 'Введите корректный адрес электронной почты.')]
    public string $email = '';

    #[Assert\Choice(choices: [3, 7, 14], message: 'Выберите срок действия приглашения.')]
    public int $validityDays = 7;
}
