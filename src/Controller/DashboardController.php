<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function home(): Response
    {
        return $this->render('home.html.twig');
    }

    #[Route('/workloads', name: 'app_workloads')]
    public function workloads(): Response
    {
        $dir = $this->getParameter('kernel.project_dir') . '/public/templates_emails';

        $files = [];

        if (is_dir($dir)) {
            foreach (scandir($dir) as $file) {
                if ($file !== '.' && $file !== '..' && str_ends_with($file, '.html')) {
                    $files[] = $file;
                }
            }
        }

        return $this->render('email/workloads.html.twig', [
            'files' => $files
        ]);
    }

    #[Route('/ciblage', name: 'app_ciblage')]
    public function ciblage(): Response
    {
        return $this->render('email/ciblage.html.twig');
    }

    #[Route('/monitoring', name: 'app_monitoring')]
    public function monitoring(): Response
    {
        return $this->render('email/monitoring.html.twig');
    }

    #[Route('/reputation', name: 'app_reputation')]
    public function reputation(): Response
    {
        return $this->render('email/reputation.html.twig');
    }

    #[Route('/configuration', name: 'app_configuration')]
    public function configuration(): Response
    {
        return $this->render('email/configuration.html.twig');
    }
}
