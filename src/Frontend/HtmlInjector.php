<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Frontend;

use VeraTag\Bolt\Domain\IntegrationError;

final readonly class HtmlInjector
{
    public function inject(string $html, string $head, string $body): string
    {
        $offset = 0;
        $headOffset = null;
        $bodyOffset = null;
        $raw = null;
        $length = strlen($html);
        while ($offset < $length) {
            if ($raw !== null) {
                if (preg_match('~</' . $raw . '\s*>~i', $html, $match, PREG_OFFSET_CAPTURE, $offset) !== 1) {
                    throw IntegrationError::invalid('unclosed raw HTML element');
                }
                $offset = $match[0][1] + strlen($match[0][0]);
                $raw = null;
                continue;
            }
            $start = strpos($html, '<', $offset);
            if ($start === false) {
                break;
            }
            if (substr($html, $start, 4) === '<!--') {
                $end = strpos($html, '-->', $start + 4);
                if ($end === false) {
                    throw IntegrationError::invalid('unclosed HTML comment');
                }
                $offset = $end + 3;
                continue;
            }
            if (preg_match('~\G<(/?)([A-Za-z][A-Za-z0-9:-]*)(?=[\s/>])(?:[^<>"\']|"[^"]*"|\'[^\']*\')*>~', $html, $match, 0, $start) !== 1) {
                $offset = $start + 1;
                continue;
            }
            $tag = strtolower($match[2]);
            $closing = $match[1] === '/';
            if (!$closing && $this->hasDisclosureId($match[0], strlen($match[2]) + 1)) {
                return $html;
            }
            if (!$closing && in_array($tag, ['script','style','textarea','title'], true)) {
                $raw = $tag;
            }
            if ($closing && $tag === 'head') {
                if ($headOffset !== null) {
                    throw IntegrationError::invalid('duplicate head');
                } $headOffset = $start;
            }
            if ($closing && $tag === 'body') {
                if ($bodyOffset !== null) {
                    throw IntegrationError::invalid('duplicate body');
                } $bodyOffset = $start;
            }
            $offset = $start + strlen($match[0]);
        }
        if ($headOffset === null || $bodyOffset === null || $headOffset >= $bodyOffset) {
            throw IntegrationError::invalid('HTML structure');
        }
        return substr($html, 0, $headOffset) . $head . substr($html, $headOffset, $bodyOffset - $headOffset) . $body . substr($html, $bodyOffset);
    }

    private function hasDisclosureId(string $tag, int $offset): bool
    {
        $pattern = '~\G\s+([^\s=<>/"\']+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?~';
        while (preg_match($pattern, $tag, $match, PREG_UNMATCHED_AS_NULL, $offset) === 1) {
            $offset += strlen($match[0]);
            if (strtolower($match[1]) !== 'id') {
                continue;
            }
            $value = $match[2] ?? $match[3] ?? $match[4] ?? '';
            if (html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8') === 'disclosure-data') {
                return true;
            }
        }
        return false;
    }
}
