<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Backend;

use VeraTag\Bolt\Bootstrap\GeneratedBuildConfig;

final readonly class Endpoints
{
    private const PREFIX = '/cms-integrations/';

    public function pull(): string
    {
        return GeneratedBuildConfig::BACKEND_BASE_URL . self::PREFIX . 'pull-synchronization';
    }
    public function push(): string
    {
        return GeneratedBuildConfig::BACKEND_BASE_URL . self::PREFIX . 'push-api';
    }
    public function pushEnabled(): string
    {
        return $this->push() . '/enabled';
    }
    public function languageSettings(): string
    {
        return GeneratedBuildConfig::BACKEND_BASE_URL . self::PREFIX . 'visitor-disclosure-language-settings';
    }
    public function renderer(string $version): string
    {
        return GeneratedBuildConfig::BACKEND_BASE_URL . self::PREFIX . 'render-script?version=' . rawurlencode($version);
    }
}
