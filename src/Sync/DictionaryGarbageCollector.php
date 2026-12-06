<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Sync;

use VeraTag\Bolt\Domain\Configuration;
use VeraTag\Bolt\Domain\JsonDecoder;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Domain\Snapshot;

final readonly class DictionaryGarbageCollector
{
    public function __construct(private JsonDecoder $decoder)
    {
    }

    public function collectDetached(Snapshot $previous, Snapshot $next): Snapshot
    {
        $configurations = $next->configurations;
        foreach (array_diff_key($this->contentReferences($previous), $this->contentReferences($next)) as $ref => $used) {
            unset($configurations[$ref]);
        }
        $before = $this->dependencies($previous->configurations);
        $pending = $this->dependencies($next->configurations);
        $remaining = $this->dependencies($configurations);
        $placements = $next->placements;
        foreach (array_diff_key($before['placements'] + $pending['placements'], $remaining['placements']) as $ref => $used) {
            unset($placements[$ref]);
        }
        $templates = $next->templates;
        foreach (array_diff_key($before['templates'] + $pending['templates'], $remaining['templates']) as $ref => $used) {
            unset($templates[$ref]);
        }

        return $this->decoder->snapshot($next->json
            ->with('configurations', JsonValue::object(array_map(static fn ($entry): JsonValue => $entry->json, $configurations)))
            ->with('placements', JsonValue::object(array_map(static fn ($entry): JsonValue => $entry->json, $placements)))
            ->with('textTemplates', JsonValue::object(array_map(static fn ($entry): JsonValue => $entry->json, $templates))));
    }

    /** @return array<string, true> */
    private function contentReferences(Snapshot $snapshot): array
    {
        $refs = [];
        foreach ($snapshot->pages as $page) {
            foreach ($page->content as $item) {
                if ($item->configurationRef !== null) {
                    $refs[$item->configurationRef] = true;
                }
            }
        }
        return $refs;
    }

    /**
     * @param array<string, Configuration> $configurations
     * @return array{placements: array<string, true>, templates: array<string, true>}
     */
    private function dependencies(array $configurations): array
    {
        $placements = [];
        $templates = [];
        foreach ($configurations as $configuration) {
            foreach ($configuration->placementRefs as $ref) {
                $placements[$ref] = true;
            }
            foreach ($configuration->slots as $translations) {
                foreach ($translations as $slot) {
                    if ($slot->templateRef !== null) {
                        $templates[$slot->templateRef] = true;
                    }
                }
            }
        }
        return ['placements' => $placements, 'templates' => $templates];
    }
}
