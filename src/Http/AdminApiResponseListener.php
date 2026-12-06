<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Http;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use VeraTag\Bolt\Domain\IntegrationError;

final readonly class AdminApiResponseListener
{
    public function __construct(private Security $security, private JsonResponder $json)
    {
    }

    public function onResponse(ResponseEvent $event): void
    {
        $route = $event->getRequest()->attributes->get('_route');
        if (!$event->isMainRequest() || !is_string($route) || !str_starts_with($route, 'veratag_api_')) {
            return;
        }
        if ($this->security->getUser() === null) {
            $event->setResponse($this->json->error(new IntegrationError('veratag_unauthorized', 'Sign in to continue.', 401)));
        } elseif (!$this->security->isGranted('ROLE_ADMIN')) {
            $event->setResponse($this->json->error(new IntegrationError('veratag_forbidden', 'Administrator access is required.', 403)));
        }
    }
}
