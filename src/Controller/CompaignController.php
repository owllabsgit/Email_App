<?php

// src/Controller/CampaignController.php

namespace App\Controller;

use App\Repository\ScheduledEmailRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CampaignController extends AbstractController
{
    #[Route('/campaign/tracking', name: 'app_campaign_tracking')]
    public function tracking(ScheduledEmailRepository $repository, Request $request): Response
    {
        // On calcule le lundi et le dimanche de la semaine actuelle
        $startOfWeek = new \DateTime('monday this week 00:00:00');
        $endOfWeek = (clone $startOfWeek)->modify('+6 days 23:59:59');

        $dateParam = $request->query->get('date');
        
        if ($dateParam) {
            // Vue d'une journée spécifique
            $start = new \DateTime($dateParam . ' 00:00:00');
            $end = new \DateTime($dateParam . ' 23:59:59');
            $campaigns = $repository->findByPeriod($start, $end);
        } else {
            // Vue de toute la semaine
            $campaigns = $repository->findByPeriod($startOfWeek, $endOfWeek);
        }

        return $this->render('campaign/tracking.html.twig', [
            'campaigns' => $campaigns,
            'startOfWeek' => $startOfWeek,
            'selectedDate' => $dateParam,
        ]);
    }
}