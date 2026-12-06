<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

use JsonException;

final readonly class JsonDecoder
{
    public function decode(string $json): JsonValue
    {
        try {
            return JsonValue::fromNative(json_decode($json, false, 512, JSON_THROW_ON_ERROR));
        } catch (JsonException) {
            throw IntegrationError::invalid('JSON');
        }
    }

    public function decodeSnapshot(string $json): Snapshot
    {
        return $this->snapshot($this->decode($json));
    }

    public function snapshot(JsonValue $value): Snapshot
    {
        $channel = $this->channel($value->get('channelDetails'));
        $configurations = [];
        foreach ($value->get('configurations')->members() as $ref => $entry) {
            $configurations[$this->reference($ref)] = $this->configuration($entry);
        }
        $placements = [];
        foreach ($value->get('placements')->members() as $ref => $entry) {
            $placements[$this->reference($ref)] = $this->placement($entry);
        }
        $templates = [];
        foreach ($value->get('textTemplates')->members() as $ref => $entry) {
            $templates[$this->reference($ref)] = $this->template($entry);
        }
        $pages = [];
        $seen = [];
        foreach ($value->get('pages')->elements() as $entry) {
            $page = $this->page($entry);
            if (isset($seen[$page->url])) {
                throw IntegrationError::invalid('duplicate page');
            }
            $seen[$page->url] = true;
            $pages[] = $page;
        }
        return new Snapshot($channel, $configurations, $placements, $templates, $pages, $value->with('pages', JsonValue::list(array_map(static fn (Page $page): JsonValue => $page->json, $pages))));
    }

    private function reference(string|int $ref): string
    {
        if (!is_string($ref) || trim($ref) === '') {
            throw IntegrationError::invalid('dictionary reference');
        }
        return $ref;
    }

    public function channel(JsonValue $value): ChannelDetails
    {
        $paths = $value->get('paths');
        $p = new ChannelPaths(
            $paths->get('channelDashboardPath')->string(),
            $paths->get('channelDisclosureConfigurationsPath')->string(),
            $paths->get('channelDisclosureTextTemplatesPath')->string(),
            $paths->get('channelDisclosurePlacementsPath')->string(),
            $paths->get('channelContentManagementPath')->string(),
            $paths->get('channelSettingsPath')->string(),
            $paths,
        );
        $language = $this->language($value->get('visitorPreferredDisclosureLanguageMode')->string(), $value->get('visitorFallbackDisclosureLanguageBcp47')->string());
        $push = $value->get('pushApiStatus');
        if (!$push->isNull()) {
            foreach (['configured', 'enabled', 'hasSecret'] as $key) {
                $push->get($key)->bool();
            }
            foreach (['secretStub', 'lastSuccessfulPushAt', 'lastPushAttemptAt', 'lastPushAttemptStatus', 'lastPushAttemptStatusMessage', 'lastSuccessfulPushMessage'] as $key) {
                $push->get($key)->nullableString();
            }
        }
        return new ChannelDetails($value->get('displayName')->nullableString(), $p, $language, $push, $value);
    }

    public function language(string $mode, string $fallback): LanguageSettings
    {
        return new LanguageSettings(LanguageMode::tryFrom($mode) ?? throw IntegrationError::invalid('preferredMode'), SupportedLanguage::tryFrom($fallback) ?? throw IntegrationError::invalid('fallbackLanguageBcp47'));
    }

    public function decodeLanguageSettings(string $json): LanguageSettings
    {
        $value = $this->decode($json);
        return $this->language($value->get('preferredMode')->string(), $value->get('fallbackLanguageBcp47')->string());
    }

    /** @return list<Issue> */
    public function issues(JsonValue $value): array
    {
        $result = [];
        foreach ($value->elements() as $entry) {
            $id = $entry->get('id');
            $result[] = new Issue($id->isNull() ? null : $id->int(), $entry->get('reason')->string(true), $entry->get('impact')->string(true), $entry->get('message')->string(), $entry->get('detectedAt')->nullableString(), $entry);
        }
        return $result;
    }

    public function configuration(JsonValue $value): Configuration
    {
        $refs = [];
        foreach ($value->get('placementRefs')->elements() as $ref) {
            $refs[] = $ref->string(true);
        }
        $slots = [];
        foreach ($value->get('slots')->members() as $name => $translations) {
            $slot = [];
            foreach ($translations->members() as $lang => $entry) {
                $custom = $entry->optional('custom');
                $ref = $entry->optional('templateRef');
                $slot[$this->reference($lang)] = new SlotValue($custom?->string(), $ref?->string(true));
            }
            $slots[$this->reference($name)] = $slot;
        }
        return new Configuration($value->get('name')->string(true), $this->issues($value->get('issues')), $refs, $slots, $value);
    }

    public function placement(JsonValue $value): Placement
    {
        $schema = $value->get('schema');
        $renderer = $value->get('renderScript');
        $bindings = $this->stringMap($value->get('slotBindings'));
        $params = $value->get('rawParams');
        return new Placement($value->get('name')->string(true), $this->issues($value->get('issues')), new PlacementSchema($schema->get('schemaName')->string(true), $schema->get('schemaVersion')->string(true)), new RendererRequirement($renderer->get('fileName')->string(true), $renderer->get('scriptReleaseVersion')->string(true)), $params, $bindings, $value);
    }

    /** @return array<string, string> */
    private function stringMap(JsonValue $value): array
    {
        $result = [];
        foreach ($value->members() as $key => $entry) {
            $result[$this->reference($key)] = $entry->string();
        }
        return $result;
    }

    public function template(JsonValue $value): TextTemplate
    {
        return new TextTemplate($value->get('name')->string(true), $this->issues($value->get('issues')), $this->stringMap($value->get('texts')), $value);
    }

    public function content(JsonValue $value): ContentItem
    {
        $disclosed = $value->get('shouldBeDisclosed');
        $id = trim($value->get('contentId')->string(true));
        $type = trim($value->get('contentType')->string(true));
        $tag = trim($value->get('contentHtmlTag')->string(true));
        $configuration = $this->nullableNonblank($value->get('configurationRef'));
        $disclosure = $this->nullableNonblank($value->get('disclosureType'));
        $flag = $disclosed->isNull() ? null : $disclosed->bool();
        $normalized = $value->with('contentId', JsonValue::scalar($id))->with('contentType', JsonValue::scalar($type))->with('contentHtmlTag', JsonValue::scalar($tag))->with('configurationRef', JsonValue::scalar($configuration))->with('disclosureType', JsonValue::scalar($disclosure));
        return new ContentItem($id, $type, $tag, $value->get('contentDisplay'), $disclosure, $configuration, $flag, $this->issues($value->get('issues')), $normalized);
    }

    private function nullableNonblank(JsonValue $value): ?string
    {
        $text = $value->nullableString();
        if ($text === null || trim($text) === '') {
            return null;
        }
        return trim($text);
    }

    public function page(JsonValue $value): Page
    {
        $url = trim($value->get('pageUrl')->string(true));
        // Registered page URLs are identifiers, not outbound HTTP destinations.
        $parts = parse_url($url);
        if ($parts === false || isset($parts['user']) || isset($parts['pass']) || preg_match('/[\x00-\x20\x7f]/', $url) === 1 || (str_starts_with($url, '/') ? isset($parts['host']) : (!isset($parts['host'], $parts['scheme']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)))) {
            throw IntegrationError::invalid('pageUrl');
        }
        $content = [];
        $seen = [];
        foreach ($value->get('content')->elements() as $entry) {
            $item = $this->content($entry);
            if (isset($seen[$item->contentId])) {
                throw IntegrationError::invalid('duplicate page/content pair');
            }
            $seen[$item->contentId] = true;
            $content[] = $item;
        }
        return new Page($url, $content, $value->with('pageUrl', JsonValue::scalar($url))->with('content', JsonValue::list(array_map(static fn (ContentItem $item): JsonValue => $item->json, $content))));
    }

    public function decodePush(string $json): PushPayload
    {
        try {
            $value = $this->decode($json);
            $instruction = trim($value->get('instruction')->string());
            $data = $value->get('data');
            $data->members();
        } catch (IntegrationError) {
            throw new IntegrationError('veratag_push_api_invalid_payload', 'Push payload must contain string instruction and object data.');
        }
        if ($instruction === '') {
            throw new IntegrationError('veratag_push_api_invalid_instruction', 'Push instruction is required.');
        }
        return new PushPayload($instruction, $data);
    }

    public function decodeSettingsUpdate(string $json): SettingsUpdate
    {
        $value = $this->decode($json);
        $value->members();
        $key = $value->optional('apiKey');
        return new SettingsUpdate(
            $key === null ? null : trim($key->string()),
        );
    }
}
