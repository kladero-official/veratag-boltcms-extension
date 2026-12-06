<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class PageResult
{
    /** @param list<JsonValue> $content */
    public function __construct(public array $content, public int $total, public int $number, public int $size)
    {
    }

    public function json(): JsonValue
    {
        $pages = intdiv($this->total + $this->size - 1, $this->size);
        return JsonValue::object(['content' => JsonValue::list($this->content), 'totalPages' => JsonValue::scalar($pages), 'totalElements' => JsonValue::scalar($this->total), 'pageNumber' => JsonValue::scalar($this->number - 1), 'pageSize' => JsonValue::scalar($this->size), 'first' => JsonValue::scalar($this->number === 1), 'last' => JsonValue::scalar($this->number >= $pages), 'numberOfElements' => JsonValue::scalar(count($this->content)), 'empty' => JsonValue::scalar($this->content === [])]);
    }
}
