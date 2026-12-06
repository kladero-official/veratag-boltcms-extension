<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Frontend;

use Psr\Log\LoggerInterface;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Persistence\SnapshotRepository;

final readonly class DisclosureService
{
    public function __construct(private SnapshotRepository $snapshots, private PageMatcher $matcher, private LanguageSelector $languages, private PlacementResolver $placements, private LoggerInterface $logger)
    {
    }

    public function forPage(PageContext $context): PageDisclosure
    {
        $snapshot = $this->snapshots->loadForServing($this->logger);
        $records = [];
        $renderers = [];
        if ($snapshot !== null) {
            foreach ($snapshot->pages as $page) {
                if (!$this->matcher->matches($page->url, $context)) {
                    continue;
                }
                foreach ($page->content as $item) {
                    if ($item->disclosed !== true || $item->configurationRef === null || $item->disclosureType === null || trim($item->disclosureType) === '') {
                        continue;
                    }
                    $config = $snapshot->configurations[$item->configurationRef] ?? null;
                    if ($config === null) {
                        continue;
                    }
                    $language = $this->languages->select($snapshot->channel->language, $this->languages->slots($config, $snapshot->templates), $context);
                    if ($language === null) {
                        continue;
                    }
                    $resolved = $this->placements->resolve($config, $language, $snapshot->placements);
                    if ($resolved->placements === []) {
                        continue;
                    }
                    $records[] = JsonValue::object(['contentIdentification' => JsonValue::object(['contentId' => JsonValue::scalar($item->contentId), 'contentType' => JsonValue::scalar($item->contentType), 'contentHtmlTag' => JsonValue::scalar($item->htmlTag)]), 'disclosure' => JsonValue::object(['type' => JsonValue::scalar($item->disclosureType), 'disclosureInformation' => JsonValue::object(['disclosureAcronym' => JsonValue::scalar(trim($language->slots['disclosure_acronym'])), 'disclosureLabel' => JsonValue::scalar(trim($language->slots['disclosure_label'])), 'disclosureGeneralMessage' => JsonValue::scalar(trim($language->slots['disclosure_message'])), 'disclosureLanguage' => JsonValue::scalar($language->language)]), 'disclosurePlacements' => JsonValue::list($resolved->placements)])]);
                    foreach ($resolved->renderers as $renderer) {
                        $renderers[$renderer->fileName . "\0" . $renderer->version] = $renderer;
                    }
                }
            }
        }
        return new PageDisclosure(JsonValue::object(['site' => JsonValue::scalar($context->site), 'page' => JsonValue::scalar($context->url), 'contentRecords' => JsonValue::list($records)]), array_values($renderers), count($records));
    }
}
