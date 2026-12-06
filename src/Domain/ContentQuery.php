<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class ContentQuery
{
    /**
     * @param list<string> $types
     * @param list<string> $disclosures
     * @param list<string> $urls
     * @param list<string> $impacts
     */
    public function __construct(public string $search, public array $types, public array $disclosures, public array $urls, public array $impacts, public ?bool $disclosed, public ContentSort $sort, public SortDirection $direction, public int $number, public int $size)
    {
    }

    /** @param array<string,mixed> $input Native query parameter boundary. */
    public static function decode(array $input): self
    {
        $query = JsonValue::fromNative((object) $input);
        $search = $query->optional('searchText')?->string() ?? '';
        $flag = $query->optional('isDisclosed')?->string();
        $disclosed = match ($flag) {
            null => null, 'true' => true, 'false' => false, default => throw IntegrationError::invalid('isDisclosed')
        };
        return new self(trim($search), self::list($query, 'contentType'), self::list($query, 'disclosureType'), self::list($query, 'pageUrl'), self::list($query, 'issueImpact'), $disclosed, ContentSort::tryFrom($query->optional('sortBy')?->string() ?? 'ADDED_ORDER') ?? throw IntegrationError::invalid('sortBy'), SortDirection::tryFrom($query->optional('sortDir')?->string() ?? 'desc') ?? throw IntegrationError::invalid('sortDir'), self::positive($query, 'pageNumber', 1, 1000000), self::pageSize($query, 15, 100));
    }

    /** @return list<string> */
    private static function list(JsonValue $query, string $key): array
    {
        $value = $query->optional($key);
        if ($value === null) {
            return [];
        }
        if ($value->kind === JsonKind::Scalar) {
            return [$value->string(true)];
        }
        $items = [];
        foreach ($value->elements() as $item) {
            $items[] = $item->string(true);
        }
        return $items;
    }

    public static function positive(JsonValue $query, string $key, int $default, int $max): int
    {
        $value = $query->optional($key);
        if ($value === null) {
            return $default;
        }
        $number = filter_var($value->string(), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]);
        if (!is_int($number)) {
            throw IntegrationError::invalid($key);
        }
        return $number;
    }

    public static function pageSize(JsonValue $query, int $default, int $max): int
    {
        $value = $query->optional('pageSize');
        if ($value === null) {
            return $default;
        }
        $number = filter_var($value->string(), FILTER_VALIDATE_INT);
        if (!is_int($number)) {
            throw IntegrationError::invalid('pageSize');
        }
        return $number <= 0 ? $default : min($number, $max);
    }
}
