<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Frontend;

use VeraTag\Bolt\Domain\Configuration;
use VeraTag\Bolt\Domain\LanguageMode;
use VeraTag\Bolt\Domain\LanguageSettings;
use VeraTag\Bolt\Domain\TextTemplate;

final readonly class LanguageSelector
{
    /**
     * @param array<string,TextTemplate> $templates
     * @return array<string,array<string,string>>
     */
    public function slots(Configuration $configuration, array $templates): array
    {
        $languages = [];
        foreach ($configuration->slots as $name => $translations) {
            foreach ($translations as $language => $slot) {
                $languages[$language] ??= [];
                $text = $slot->custom;
                if ($slot->templateRef !== null) {
                    $template = $templates[$slot->templateRef] ?? null;
                    $text = $template?->texts[$language] ?? null;
                }
                if ($text !== null && trim($text) !== '') {
                    $languages[$language][$name] = $text;
                }
            }
        }
        return $languages;
    }

    /** @param array<string,array<string,string>> $slots */
    public function select(LanguageSettings $settings, array $slots, PageContext $context): ?SelectedLanguage
    {
        if ($settings->mode === null || $settings->fallback === null) {
            return null;
        }
        $fallback = $this->choose($settings->fallback->value, $slots);
        if ($fallback === null) {
            return null;
        }
        $candidates = $settings->mode === LanguageMode::Site ? [$context->siteLocale] : $context->visitorLanguages;
        foreach ($candidates as $candidate) {
            $selected = $this->choose($candidate, $slots);
            if ($selected !== null) {
                return $selected;
            }
        }
        return $fallback;
    }

    /** @param array<string,array<string,string>> $slots */
    private function choose(string $candidate, array $slots): ?SelectedLanguage
    {
        $candidate = trim($candidate);
        if ($candidate === '') {
            return null;
        }
        $normalized = strtolower(str_replace('_', '-', $candidate));
        $base = explode('-', str_replace('_', '-', $candidate))[0];
        $normalizedBase = strtolower($base);
        $regional = $base !== $candidate;
        $ranked = [];
        foreach ($slots as $lang => $values) {
            if (!isset($values['disclosure_acronym'], $values['disclosure_label'], $values['disclosure_message'])) {
                continue;
            }
            if (trim($values['disclosure_acronym']) === '' || trim($values['disclosure_label']) === '' || trim($values['disclosure_message']) === '') {
                continue;
            }
            $tag = strtolower(str_replace('_', '-', $lang));
            $rank = match (true) {
                $lang === $candidate => 0,
                $tag === $normalized => 1,
                $regional && $lang === $base => 2,
                $regional && $tag === $normalizedBase => 3,
                $regional && explode('-', $tag)[0] === $normalizedBase => 4,
                default => null,
            };
            if ($rank !== null) {
                $ranked[$rank][] = new SelectedLanguage($lang, $values);
            }
        }
        foreach ([0, 1, 2, 3, 4] as $rank) {
            if (isset($ranked[$rank][0])) {
                return $ranked[$rank][0];
            }
        }
        return null;
    }
}
