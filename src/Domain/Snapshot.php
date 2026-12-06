<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class Snapshot
{
    /**
     * @param array<string, Configuration> $configurations
     * @param array<string, Placement> $placements
     * @param array<string, TextTemplate> $templates
     * @param list<Page> $pages
     */
    public function __construct(public ChannelDetails $channel, public array $configurations, public array $placements, public array $templates, public array $pages, public JsonValue $json)
    {
    }

    public function count(): int
    {
        $count = 0;
        foreach ($this->pages as $page) {
            $count += count($page->content);
        }
        return $count;
    }

    /** @return list<RendererRequirement> */
    public function rendererRequirements(): array
    {
        return self::requirementsForPlacements($this->placements);
    }

    /**
     * @param array<string|int, Placement> $placements
     * @return list<RendererRequirement>
     */
    public static function requirementsForPlacements(array $placements): array
    {
        $required = [];
        foreach ($placements as $placement) {
            $renderer = $placement->renderer;
            if (isset($required[$renderer->fileName]) && $required[$renderer->fileName]->version !== $renderer->version) {
                throw new IntegrationError('veratag_renderer_conflict', 'Conflicting required versions for renderer ' . $renderer->fileName . '.');
            }
            $required[$renderer->fileName] = $renderer;
        }
        return array_values($required);
    }
}
