<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Frontend;

use Bolt\Controller\Frontend\FrontendZoneInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Domain\JsonEncoder;
use VeraTag\Bolt\Persistence\MigrationRunner;
use VeraTag\Bolt\Persistence\RendererRepository;

final readonly class FrontendResponseListener
{
    public function __construct(private PageMatcher $matcher, private DisclosureService $disclosures, private HtmlInjector $injector, private JsonEncoder $encoder, private RendererRepository $renderers, private MigrationRunner $migrations, private UrlGeneratorInterface $urls, private LoggerInterface $logger)
    {
    }

    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();
        $controller = $request->attributes->get('_controller');
        if (!$event->isMainRequest() || !$request->isMethod('GET') || $request->isXmlHttpRequest() || $request->query->has('secret') || !is_string($controller) || !str_contains($controller, '::') || !is_a(explode('::', $controller, 2)[0], FrontendZoneInterface::class, true) || $response->getStatusCode() !== 200 || $response instanceof StreamedResponse || $response instanceof BinaryFileResponse || !str_starts_with(strtolower($response->headers->get('Content-Type') ?? ''), 'text/html')) {
            return;
        }
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->setVary('Accept-Language', false);
        if ($this->migrations->currentVersion() !== 1) {
            return;
        }
        try {
            $page = $this->disclosures->forPage($this->matcher->context($request));
            if ($page->count === 0) {
                return;
            }
            $html = $response->getContent();
            if (!is_string($html)) {
                return;
            }
            $head = '<script type="application/json" id="disclosure-data">' . $this->encoder->encodeScript($page->payload) . "</script>\n";
            $body = '';
            foreach ($page->renderers as $renderer) {
                $cached = $this->renderers->find($renderer->fileName);
                if ($cached?->requirement->version !== $renderer->version) {
                    $this->logger->warning('Required disclosure renderer unavailable.', ['file' => $renderer->fileName]);
                    continue;
                }
                $url = $this->urls->generate('veratag_renderer', ['filename' => $renderer->fileName, 'v' => $renderer->version]);
                $body .= '<script src="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"></script>' . "\n";
            }
            $response->setContent($this->injector->inject($html, $head, $body));
            $response->headers->remove('Content-Length');
            $response->headers->remove('ETag');
        } catch (IntegrationError $error) {
            $this->logger->warning('Disclosure delivery failed.', ['code' => $error->errorCode]);
        }
    }
}
