<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class RendererRequirement
{
    public function __construct(public string $fileName, public string $version)
    {
        if (strlen($fileName) > 255 || strlen($version) > 255 || preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]*(?:\.[a-zA-Z0-9_-]+)*\.js\z/D', $fileName) !== 1 || preg_match('/(?:^|\.)(?:php[0-9]*|phtml|phar|cgi|asp|aspx|jsp|sh|exe|htaccess)(?:\.|$)/i', $fileName) === 1 || in_array(strtolower($fileName), ['index.js', 'veratag-admin-ui.js'], true) || trim($version) === '') {
            throw IntegrationError::invalid('renderer requirement');
        }
    }
}
