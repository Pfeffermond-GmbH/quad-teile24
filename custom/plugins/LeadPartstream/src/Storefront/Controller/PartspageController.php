<?php declare(strict_types=1);

//PartspageController.php

namespace Lead\Partstream\Storefront\Controller;

use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


#[Route(defaults: ['_routeScope' => ['storefront']])]
class PartspageController extends StorefrontController
{
    
    #[Route( path: '/partstream', name: 'frontend.partspage.partstream',  methods: ['GET'] )]
    public function showExample(Request $request, SalesChannelContext $context): Response
    {
        return $this->renderStorefront('@LeadPartstream/storefront/page/partstream.html.twig', [
            'example' => $request->query->get('id')
        ]);
    }
}
