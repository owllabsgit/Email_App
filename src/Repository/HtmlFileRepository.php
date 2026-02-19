<?php

namespace App\Repository;

use App\Entity\HtmlFile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class HtmlFileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HtmlFile::class);
    }

    public function findByFilename(string $filename): ?HtmlFile
    {
        return $this->findOneBy(['filename' => $filename]);
    }
}