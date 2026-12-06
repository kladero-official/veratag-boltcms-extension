<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class PushPayload
{
    public function __construct(public string $instruction, public JsonValue $data)
    {
        $data->members();
    }

    public function reference(): ?string
    {
        foreach (['configurationRef', 'placementRef', 'textTemplateRef', 'contentId', 'channelPublicId'] as $name) {
            $value = $this->data->optional($name)?->jsonSerialize();
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }
        if ($this->instruction === PushInstruction::WEB_CONTENT_UPSERT->value) {
            $content = $this->data->optional('content');
            if ($content !== null && $content->kind === JsonKind::Object) {
                $id = $content->optional('contentId')?->jsonSerialize();
                if (is_string($id) && trim($id) !== '') {
                    return trim($id);
                }
            }
        }
        return null;
    }
}
