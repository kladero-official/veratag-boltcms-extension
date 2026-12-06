<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Frontend;

use VeraTag\Bolt\Domain\Configuration;
use VeraTag\Bolt\Domain\JsonKind;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Domain\Placement;

final readonly class PlacementResolver
{
    /** @param array<string,Placement> $placements */
    public function resolve(Configuration $configuration, SelectedLanguage $language, array $placements): ResolvedPlacements
    {
        $resolved = [];
        $renderers = [];
        foreach ($configuration->placementRefs as $ref) {
            $placement = $placements[$ref] ?? null;
            if ($placement === null) {
                continue;
            }
            $params = $placement->params;
            foreach ($placement->bindings as $path => $slot) {
                $text = $language->slots[$slot] ?? null;
                if ($text === null || trim($text) === '') {
                    continue 2;
                }
                $segments = explode('.', $path);
                if (in_array('', $segments, true)) {
                    continue 2;
                }
                $updated = $this->set($params, $segments, $text);
                if ($updated === null) {
                    continue 2;
                }
                $params = $updated;
            }
            $resolved[] = JsonValue::object(['placementName' => JsonValue::scalar($placement->name), 'placementConfigSchema' => JsonValue::object(['schemaName' => JsonValue::scalar($placement->schema->name), 'schemaVersion' => JsonValue::scalar($placement->schema->version)]), 'params' => $params]);
            $renderers[] = $placement->renderer;
        }
        return new ResolvedPlacements($resolved, $renderers);
    }

    /** @param list<string> $segments */
    private function set(JsonValue $root, array $segments, string $text): ?JsonValue
    {
        $key = array_shift($segments);
        if ($key === null) {
            return JsonValue::scalar($text);
        }
        if ($root->kind === JsonKind::List && preg_match('/\A(?:0|[1-9][0-9]*)\z/D', $key) === 1) {
            $entries = $root->elements();
            $index = (int) $key;
            if ($index > count($entries)) {
                return null;
            }
            $updated = $this->set($this->child($entries[$index] ?? null, $segments), $segments, $text);
            if ($updated === null) {
                return null;
            }
            $entries[$index] = $updated;
            return JsonValue::list(array_values($entries));
        }
        if ($root->kind !== JsonKind::Object) {
            return null;
        }
        $updated = $this->set($this->child($root->optional($key), $segments), $segments, $text);
        return $updated === null ? null : $root->with($key, $updated);
    }

    /** @param list<string> $segments */
    private function child(?JsonValue $value, array $segments): JsonValue
    {
        if ($value !== null && ($value->kind === JsonKind::Object || $value->kind === JsonKind::List)) {
            return $value;
        }
        // A missing child addressed first by index zero is a new JSON list, not a numeric-keyed object.
        return ($segments[0] ?? null) === '0' ? JsonValue::list([]) : JsonValue::object([]);
    }
}
