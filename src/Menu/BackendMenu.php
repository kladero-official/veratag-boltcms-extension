<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Menu;

use Bolt\Menu\ExtensionBackendMenuInterface;
use Knp\Menu\MenuItem;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final readonly class BackendMenu implements ExtensionBackendMenuInterface
{
    public function __construct(private UrlGeneratorInterface $urls, private AuthorizationCheckerInterface $authorization)
    {
    }

    public function addItems(MenuItem $menu): void
    {
        if (!$this->authorization->isGranted('ROLE_ADMIN')) {
            return;
        }
        $parent = $menu->addChild('vera[tag]', ['uri' => $this->urls->generate('veratag_admin_general'), 'extras' => ['name' => 'vera[tag]', 'icon' => 'fa-shield-alt']]);
        foreach (['General' => 'general', 'Content' => 'content', 'Synchronization' => 'synchronization', 'Settings' => 'settings'] as $name => $route) {
            $parent->addChild('vera[tag] ' . $name, ['uri' => $this->urls->generate('veratag_admin_' . $route), 'extras' => ['name' => $name]]);
        }
    }
}
