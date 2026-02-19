<?php

namespace App\Repository;

use App\Entity\ScheduledEmail;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ScheduledEmailRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ScheduledEmail::class);
    }

    public function findPendingEmails(int $limit = 500): array
    {
        $now = new \DateTime();

        return $this->createQueryBuilder('s')
            ->where('s.status = :status')
            ->andWhere('s.sendAt <= :now')
            ->setParameter('status', 'pending')
            ->setParameter('now', $now)
            ->orderBy('s.sendAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
    public function findByPeriod(\DateTime $start, \DateTime $end): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.sendAt BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('s.sendAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
