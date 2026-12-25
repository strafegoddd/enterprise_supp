<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\OrganizationMember;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

final class CurrentOrganizationContext
{
    public function __construct(
        private readonly Security $security,
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function get(): array
    {
        $currentUser = $this->security->getUser();

        if (!$currentUser instanceof User) {
            return [
                'currentUser' => null,
                'membership' => null,
                'organization' => null,
                'memberships' => [],
            ];
        }

        $memberships = $this->entityManager
            ->getRepository(OrganizationMember::class)
            ->findBy(['user' => $currentUser], ['joinedAt' => 'ASC']);

        $request = $this->requestStack->getCurrentRequest();
        $session = $request?->hasSession() ? $request->getSession() : null;
        $activeOrganizationId = $session?->get('active_organization_id');
        $membership = null;

        foreach ($memberships as $candidate) {
            if ((string) $candidate->getOrganization()->getId() === (string) $activeOrganizationId) {
                $membership = $candidate;
                break;
            }
        }

        $membership ??= $memberships[0] ?? null;

        if ($session !== null) {
            if ($membership !== null) {
                $session->set('active_organization_id', (string) $membership->getOrganization()->getId());
            } else {
                $session->remove('active_organization_id');
            }
        }

        return [
            'currentUser' => $currentUser,
            'membership' => $membership,
            'organization' => $membership?->getOrganization(),
            'memberships' => $memberships,
        ];
    }
}
