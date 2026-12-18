<?php

declare(strict_types=1);

namespace Welo\ExportDocumentZip\Controller;

use Symfony\Contracts\Translation\TranslatorInterface;
use Welo\ExportDocumentZip\Services\GeneratePDFService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route(defaults: ['_routeScope' => ['api'], 'auth_required' => true])]
class WeloExportOrdersDocumentsController extends AbstractController
{
    public function __construct(
        private readonly GeneratePDFService $generatePDFService,
        private readonly TranslatorInterface $translator
    ) {}

    #[Route(path: '/api/welo-order-document-export/export', name: 'api.action.welo.order.document.export.export', defaults: ['_routeScope' => ['administration']], methods: ['POST'])]
    public function index(Request $request): Response
    {
        $orderIds = json_decode($request->request->get('ids'), true);
        $documentTypeIds = json_decode($request->request->get('documentTypeIds'), true);

        [$filename, $generatedDocument] = $this->generatePDFService->generate($orderIds, $documentTypeIds);
        if ($generatedDocument) {
            return $this->createResponse($filename, $generatedDocument);
        }

        return new Response($this->translator->trans('ExportDocumentZip.noDocumentFoundForSelectedOrders'), 200);
    }

    private function createResponse(string $filename, string $content): Response
    {
        $response = new Response($content, 201);

        $disposition = HeaderUtils::makeDisposition(true ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE, $filename, preg_replace('/[\x00-\x1F\x7F-\xFF]/', '_', $filename));

        $response->headers->set('Content-Type', 'application/zip');
        $response->headers->set('Content-Disposition', $disposition);

        return $response;
    }
}
