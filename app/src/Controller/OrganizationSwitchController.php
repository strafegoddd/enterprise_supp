<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\OrganizationMember;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrganizationSwitchController extends AbstractController
{
    #[Route('/organization/switch', name: 'app_organization_switch', methods: ['POST'])]
    public function switch(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid('switch_organization', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Недействительный CSRF-токен.');
        }

        $organizationId = (string) $request->request->get('organization_id');
        $membership = $entityManager->createQueryBuilder()
            ->select('membership')
            ->from(OrganizationMember::class, 'membership')
            ->innerJoin('membership.organization', 'organization')
            ->where('membership.user = :user')
            ->andWhere('organization.id = :organizationId')
            ->setParameter('user', $user)
            ->setParameter('organizationId', $organizationId)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$membership instanceof OrganizationMember) {
            throw $this->createNotFoundException('Организация не найдена или у вас нет доступа.');
        }

        $request->getSession()->set('active_organization_id', (string) $membership->getOrganization()->getId());
        $this->addFlash('success', 'Текущая организация изменена.');

        return $this->redirectToRoute('app_dashboard');
    }
}
