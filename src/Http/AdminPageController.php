<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Http;

use Bolt\Controller\Backend\BackendZoneInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Environment;
use VeraTag\Bolt\Bootstrap\AdminPage;
use VeraTag\Bolt\Bootstrap\HostAdapter;
use VeraTag\Bolt\Domain\JsonEncoder;

final readonly class AdminPageController implements BackendZoneInterface
{
    public function __construct(private Security $security, private HostAdapter $host, private Environment $twig, private JsonEncoder $encoder)
    {
    }

    public function show(Request $request, string $page): Response
    {
        if (!$this->security->isGranted('ROLE_ADMIN')) {
            return new Response('Administrator access is required.', 403);
        }
        $selected = AdminPage::tryFrom($page);
        if ($selected === null) {
            return new Response('', 404);
        }
        $bootstrap = $this->host->bootstrap($selected);
        $loader = $this->twig->getLoader();
        if (!$loader instanceof \Twig\Loader\FilesystemLoader) {
            throw new \VeraTag\Bolt\Domain\IntegrationError('veratag_template_loader', 'A filesystem template loader is required.', 500);
        }
        $loader->addPath(dirname(__DIR__, 2) . '/templates', 'veratag');
        return new Response($this->twig->render('@veratag/admin.html.twig', ['bootstrap' => $this->encoder->encodeScript($bootstrap), 'assetBase' => $bootstrap->get('assetBaseUrl')->string()]), 200, ['Cache-Control' => 'private, no-store']);
    }
}
