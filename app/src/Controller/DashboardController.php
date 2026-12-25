<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Domain;
use App\Entity\Formula;
use App\Entity\EntityInstance;
use App\Entity\EntityDefinition;
use App\Service\CurrentOrganizationContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard', methods: ['GET'])]
    public function index(
        CurrentOrganizationContext $organizationContext,
        EntityManagerInterface $entityManager,
    ): Response {
        $context = $organizationContext->get();
        $organization = $context['organization'];

        if ($organization === null) {
            return $this->render('shared/no_organization.html.twig', $context + [
                'pageTitle' => 'Главная',
            ]);
        }

        $domains = $entityManager->getRepository(Domain::class)->findBy(
            ['organization' => $organization],
            ['createdAt' => 'DESC'],
        );

        $entityDefinitionCount = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(entityDefinition.id)')
            ->from(EntityDefinition::class, 'entityDefinition')
            ->innerJoin('entityDefinition.domain', 'domain')
            ->andWhere('domain.organization = :organization')
            ->setParameter('organization', $organization)
            ->getQuery()
            ->getSingleScalarResult();

        $instanceCount = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(entityInstance.id)')
            ->from(EntityInstance::class, 'entityInstance')
            ->innerJoin('entityInstance.entityDefinition', 'entityDefinition')
            ->innerJoin('entityDefinition.domain', 'domain')
            ->andWhere('domain.organization = :organization')
            ->setParameter('organization', $organization)
            ->getQuery()
            ->getSingleScalarResult();

        $formulaCount = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(formula.id)')
            ->from(Formula::class, 'formula')
            ->innerJoin('formula.entityDefinition', 'entityDefinition')
            ->innerJoin('entityDefinition.domain', 'domain')
            ->andWhere('domain.organization = :organization')
            ->setParameter('organization', $organization)
            ->getQuery()
            ->getSingleScalarResult();

        return $this->render('dashboard/index.html.twig', $context + [
            'pageTitle' => 'Главная',
            'domainCount' => count($domains),
            'entityDefinitionCount' => $entityDefinitionCount,
            'instanceCount' => $instanceCount,
            'formulaCount' => $formulaCount,
            'recentDomains' => array_slice($domains, 0, 5),
        ]);
    }
}
