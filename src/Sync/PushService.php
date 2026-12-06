<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Sync;

use DateTimeImmutable;
use DateTimeZone;
use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Domain\JsonDecoder;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Domain\PushInstruction;
use VeraTag\Bolt\Domain\PushPayload;
use VeraTag\Bolt\Domain\PushResult;
use VeraTag\Bolt\Domain\PushLogEntry;
use VeraTag\Bolt\Domain\Snapshot;
use VeraTag\Bolt\Persistence\PushLogRepository;
use VeraTag\Bolt\Persistence\SettingsRepository;
use VeraTag\Bolt\Persistence\SnapshotRepository;
use VeraTag\Bolt\Persistence\TransactionService;
use VeraTag\Bolt\Persistence\WriterLock;
use VeraTag\Bolt\Settings\SecretCipher;

final readonly class PushService
{
    public function __construct(private WriterLock $lock, private TransactionService $transactions, private SnapshotRepository $snapshots, private SettingsRepository $settings, private PushLogRepository $logs, private JsonDecoder $decoder, private ResetService $reset, private RendererService $renderers, private SecretCipher $cipher, private DictionaryGarbageCollector $garbage)
    {
    }

    public function receive(string $authorization, string $body): PushResult
    {
        return $this->lock->run(function () use ($authorization, $body): PushResult {
            $settings = $this->settings->load();
            if (!$settings->value->get('pushEnabled')->bool()) {
                throw new IntegrationError('veratag_push_api_disabled', 'Push API receiving is disabled.', 403);
            }
            $secret = $settings->pushSecret($this->cipher);
            if ($secret === '' || preg_match('/\ABearer[ \t]+([^\r\n]+)\z/iD', trim($authorization), $matches) !== 1 || !hash_equals($secret, trim($matches[1]))) {
                throw new IntegrationError('veratag_push_api_unauthorized', 'Invalid push API credential.', 401);
            }
            $payload = $this->decoder->decodePush($body);
            return $this->applyLocked($payload);
        });
    }

    public function apply(PushPayload $payload): PushResult
    {
        return $this->lock->run(fn (): PushResult => $this->applyLocked($payload));
    }

    private function applyLocked(PushPayload $payload): PushResult
    {
        $at = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM);
        $ref = null;
        try {
            $ref = $payload->reference();
            $instruction = PushInstruction::tryFrom($payload->instruction);
            if ($instruction === null) {
                throw new IntegrationError('veratag_unsupported_instruction', 'Unsupported push instruction: ' . $payload->instruction . '.');
            }
            if ($instruction === PushInstruction::CHANNEL_DELETE) {
                $this->reset->resetLocked();
                return new PushResult(true, $payload->instruction, $ref);
            }
            $this->transactions->execute(function () use ($instruction, $payload, $at, $ref): void {
                $snapshot = $this->snapshots->load();
                if ($snapshot === null) {
                    throw new IntegrationError('veratag_no_snapshot', 'Synchronize before applying incremental changes.', 409);
                }
                $changed = $this->mutate($snapshot, $instruction, $payload->data);
                $this->snapshots->update($changed);
                $this->record($at, $payload, $ref, null);
            });
        } catch (IntegrationError $error) {
            $this->transactions->execute(function () use ($at, $payload, $ref, $error): void {
                $this->record($at, $payload, $ref, $error->getMessage());
            });
            return new PushResult(false, $payload->instruction, $ref, $error->getMessage(), $error->httpStatus);
        }
        $this->renderers->reconcileLocked();
        return new PushResult(true, $payload->instruction, $ref);
    }

    private function record(string $at, PushPayload $payload, ?string $ref, ?string $error): void
    {
        $this->logs->append(new PushLogEntry($at, $payload->instruction, $ref, $error === null, $error));
        $this->settings->save($this->settings->load()->with('lastReceived', JsonValue::scalar($at)));
    }

    private function mutate(Snapshot $snapshot, PushInstruction $instruction, JsonValue $data): Snapshot
    {
        $json = $snapshot->json;
        if (in_array($instruction, [PushInstruction::WEB_CONTENT_UPSERT, PushInstruction::WEB_CONFIGURATION_UPSERT], true)) {
            foreach (['configurations','placements','textTemplates'] as $field) {
                $bundle = $data->optional($field);
                if ($bundle !== null) {
                    $json = $json->with($field, JsonValue::object(array_replace($json->get($field)->members(), $bundle->members())));
                }
            }
        }
        switch ($instruction) {
            case PushInstruction::WEB_CONTENT_UPSERT:
            case PushInstruction::WEB_CONTENT_DELETE:
                $url = trim($data->get('pageUrl')->string(true));
                $this->decoder->page(JsonValue::object(['pageUrl' => JsonValue::scalar($url), 'content' => JsonValue::list([])]));
                $upsert = $instruction === PushInstruction::WEB_CONTENT_UPSERT;
                $entry = $upsert ? $this->decoder->content($data->get('content'))->json : null;
                $id = $entry === null ? trim($data->get('contentId')->string(true)) : $entry->get('contentId')->string(true);
                $pages = [];
                $found = false;
                foreach ($json->get('pages')->elements() as $page) {
                    if ($page->get('pageUrl')->string() !== $url) {
                        $pages[] = $page;
                        continue;
                    }
                    $found = true;
                    $content = [];
                    $updated = false;
                    foreach ($page->get('content')->elements() as $item) {
                        if ($item->get('contentId')->string() !== $id) {
                            $content[] = $item;
                        } else {
                            $updated = true;
                            if ($entry !== null) {
                                $content[] = $entry;
                            }
                        }
                    }
                    if (!$updated && $entry !== null) {
                        $content[] = $entry;
                    }
                    $pages[] = $page->with('content', JsonValue::list($content));
                }
                if (!$found && $entry !== null) {
                    $pages[] = JsonValue::object(['pageUrl' => JsonValue::scalar($url), 'content' => JsonValue::list([$entry])]);
                }
                $json = $json->with('pages', JsonValue::list($pages));
                break;
            case PushInstruction::WEB_CONFIGURATION_UPSERT:
            case PushInstruction::WEB_CONFIGURATION_DELETE:
                $json = $this->dictionary($json, $data, 'configurations', 'configuration', $instruction === PushInstruction::WEB_CONFIGURATION_UPSERT);
                break;
            case PushInstruction::WEB_PLACEMENT_UPSERT:
            case PushInstruction::WEB_PLACEMENT_DELETE:
                $json = $this->dictionary($json, $data, 'placements', 'placement', $instruction === PushInstruction::WEB_PLACEMENT_UPSERT);
                break;
            case PushInstruction::WEB_TEXT_TEMPLATE_UPSERT:
            case PushInstruction::WEB_TEXT_TEMPLATE_DELETE:
                $json = $this->dictionary($json, $data, 'textTemplates', 'textTemplate', $instruction === PushInstruction::WEB_TEXT_TEMPLATE_UPSERT);
                break;
            case PushInstruction::CHANNEL_UPSERT:
                $channel = $json->get('channelDetails')->with('displayName', JsonValue::scalar(trim($data->get('displayName')->string())));
                $mode = $data->optional('visitorPreferredDisclosureLanguageMode');
                $fallback = $data->optional('visitorFallbackDisclosureLanguageBcp47');
                if (($mode === null) !== ($fallback === null)) {
                    throw IntegrationError::invalid('channel language');
                }
                if ($mode !== null && $fallback !== null) {
                    $channel = $channel->with('visitorPreferredDisclosureLanguageMode', $mode)->with('visitorFallbackDisclosureLanguageBcp47', $fallback);
                }
                $json = $json->with('channelDetails', $channel);
                break;
            case PushInstruction::CHANNEL_DELETE:
                throw IntegrationError::invalid('channel deletion path');
        }
        $changed = $this->decoder->snapshot($json);
        $changed = $this->garbage->collectDetached($snapshot, $changed);
        $changed->rendererRequirements();
        return $changed;
    }

    private function dictionary(JsonValue $snapshot, JsonValue $data, string $map, string $field, bool $upsert): JsonValue
    {
        $ref = trim($data->get($field . 'Ref')->string(true));
        $entries = $snapshot->get($map);
        return $snapshot->with($map, $upsert ? $entries->with($ref, $data->get($field)) : $entries->without($ref));
    }
}
