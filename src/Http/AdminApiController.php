<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Http;

use Bolt\Controller\Backend\BackendZoneInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use VeraTag\Bolt\Backend\{BackendClient, BackendErrorDescriber, BackendRequest, CompatibilityService, Endpoints, HttpMethod};
use VeraTag\Bolt\Bootstrap\{GeneratedBuildConfig, HostSetupService, SiteOrigin};
use VeraTag\Bolt\Domain\{ContentQuery, IntegrationError, JsonDecoder, JsonValue, LanguageSettings};
use VeraTag\Bolt\Persistence\{ContentRepository, MigrationRunner, PushLogRepository, SettingsRepository, SnapshotRepository, TransactionService, WriterLock};
use VeraTag\Bolt\Settings\{SecretCipher, Settings, SettingsService};
use VeraTag\Bolt\Sync\{PullService, PushConfigurationService, RendererService, ResetService};

final readonly class AdminApiController implements BackendZoneInterface
{
    public function __construct(
        private Security $security,
        private CsrfTokenManagerInterface $tokens,
        private JsonResponder $json,
        private JsonDecoder $decoder,
        private MigrationRunner $migration,
        private SettingsRepository $settings,
        private SettingsService $settingsService,
        private SnapshotRepository $snapshots,
        private ContentRepository $content,
        private PushLogRepository $logs,
        private SecretCipher $cipher,
        private HostSetupService $setup,
        private SiteOrigin $origin,
        private PullService $pull,
        private RendererService $renderers,
        private PushConfigurationService $push,
        private ResetService $reset,
        private CompatibilityService $compatibility,
        private BackendClient $backend,
        private BackendErrorDescriber $errors,
        private Endpoints $endpoints,
        private WriterLock $lock,
        private TransactionService $transactions,
    ) {
    }

    public function handle(Request $request, string $action): JsonResponse
    {
        try {
            if ($this->security->getUser() === null) {
                throw new IntegrationError('veratag_unauthorized', 'Sign in to continue.', 401);
            }
            if (!$this->security->isGranted('ROLE_ADMIN')) {
                throw new IntegrationError('veratag_forbidden', 'Administrator access is required.', 403);
            }
            if (!$this->tokens->isTokenValid(new CsrfToken('veratag-admin', $request->headers->get('X-VeraTag-CSRF', '')))) {
                throw new IntegrationError('veratag_csrf_invalid', 'Invalid security token.', 403);
            }
            $method = $request->getMethod();
            $body = JsonValue::object([]);
            if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
                if (strtolower(trim(explode(';', $request->headers->get('Content-Type') ?? '')[0])) !== 'application/json') {
                    throw new IntegrationError('veratag_invalid_content_type', 'JSON content is required.', 415);
                }
                if ($action === 'settings' && $method === 'POST') {
                    if ($this->migration->currentVersion() !== 1) {
                        throw new IntegrationError('veratag_setup_required', 'Apply the extension database schema first.', 409);
                    }
                    return $this->json->response($this->updateSettings($request));
                }
                $body = $this->decoder->decode($request->getContent());
                $body->members();
            }
            if ($action === 'host-setup') {
                return $this->json->response($this->setup->run());
            }
            if ($action === 'settings' && $method === 'GET') {
                return $this->json->response($this->settingsResponse());
            }
            if ($this->migration->currentVersion() !== 1) {
                throw new IntegrationError('veratag_setup_required', 'Apply the extension database schema first.', 409);
            }
            if ($action === 'pull-run') {
                $pull = $this->pull->run();
                if ($pull->ok) {
                    return $this->json->response($pull->json());
                }
                return $this->json->response($pull->json()
                    ->with('code', JsonValue::scalar('veratag_pull_synchronization_failed'))
                    ->with('data', JsonValue::object(['status' => JsonValue::scalar(500)])), 500);
            }
            $result = match ($action) {
                'language' => $this->updateLanguage($body),
                'verification' => $this->verification($method, $body),
                'pull-status' => $this->pull->status(),
                'raw' => $this->raw(),
                'content' => $this->content->findPage(ContentQuery::decode($request->query->all()))->json(),
                'page-urls' => $this->content->pageUrls(),
                'renderer-status' => $this->renderers->status(),
                'renderer-pull' => $this->renderers->reconcileAll(),
                'push' => match ($method) {
                    'GET' => $this->push->status()->value,
                    'PUT' => $this->push->configure()->value,
                    'DELETE' => $this->push->remove()->value,
                    default => throw new IntegrationError('veratag_method_invalid', 'Method not allowed.', 405),
                },
                'push-enabled' => $this->push->setEnabled($body->get('enabled')->bool())->value,
                'push-recent' => $this->recent($request),
                'reset' => $this->reset->disconnect(),
                default => throw new IntegrationError('veratag_not_found', 'Unknown action.', 404),
            };
            return $this->json->response($result);
        } catch (IntegrationError $error) {
            return $this->json->error($error);
        }
    }

    private function settingsResponse(): JsonValue
    {
        $ready = $this->migration->currentVersion() === 1;
        $settings = $ready ? $this->settings->load() : Settings::initial();
        $snapshot = $ready ? $this->snapshots->load() : null;
        $dashboard = $snapshot === null ? '' : $snapshot->channel->paths->dashboardUrl(GeneratedBuildConfig::DASHBOARD_BASE_URL);
        return JsonValue::object([
            'apiKey' => JsonValue::scalar($settings->key($this->cipher)),
            'channelDashboardUrl' => JsonValue::scalar($dashboard),
            'channelDisplayName' => JsonValue::scalar($snapshot?->channel->displayName ?? ''),
            'channelVisitorDisclosureLanguageSettings' => ($snapshot?->channel->language ?? new LanguageSettings(null, null))->json(),
            'compatibility' => $ready ? $this->compatibility->check() : JsonValue::object(['status' => JsonValue::scalar('ok'), 'message' => JsonValue::scalar(null)]),
            'hasConnectedSuccessfullyAtLeastOnce' => $settings->value->get('connected'),
            'hostSetup' => $this->setup->status(),
            'lastPullSynchronizationStatus' => $settings->value->get('attempt'),
            'veratagDashboardBaseUrl' => JsonValue::scalar(GeneratedBuildConfig::DASHBOARD_BASE_URL),
        ]);
    }

    private function updateSettings(Request $request): JsonValue
    {
        $this->settingsService->update($this->decoder->decodeSettingsUpdate($request->getContent()));
        return $this->settingsResponse();
    }

    private function updateLanguage(JsonValue $body): JsonValue
    {
        $language = $this->decoder->language($body->get('preferredMode')->string(), $body->get('fallbackLanguageBcp47')->string());
        return $this->lock->run(function () use ($language): JsonValue {
            $snapshot = $this->snapshots->load();
            if ($snapshot === null) {
                throw new IntegrationError('veratag_no_snapshot', 'Synchronize before editing language settings.', 409);
            }
            $payload = $language->json()->without('hasBeenSynced');
            $response = $this->backend->request(new BackendRequest(HttpMethod::Put, $this->endpoints->languageSettings(), $this->settings->load()->key($this->cipher), $payload));
            if (!$response->ok()) {
                throw $this->errors->describe($response);
            }
            $updated = $this->decoder->decodeLanguageSettings($response->body);
            $channel = $snapshot->channel->json->with('visitorPreferredDisclosureLanguageMode', JsonValue::scalar($updated->mode?->value))->with('visitorFallbackDisclosureLanguageBcp47', JsonValue::scalar($updated->fallback?->value));
            $next = $this->decoder->snapshot($snapshot->json->with('channelDetails', $channel));
            $this->transactions->execute(fn () => $this->snapshots->update($next));
            return $updated->json();
        });
    }

    private function verification(string $method, JsonValue $body): JsonValue
    {
        if ($method !== 'GET') {
            $this->lock->run(function () use ($method, $body): void {
                $settings = $this->settings->load();
                $token = $method === 'DELETE' ? '' : trim($body->get('verificationFileToken')->string());
                if ($method === 'POST' && preg_match('/\A[A-Za-z0-9_-]+\z/D', $token) !== 1) {
                    throw IntegrationError::invalid('verificationFileToken');
                }
                $previous = $settings->value->get('verificationToken')->string();
                if ($method === 'POST' && $previous !== '' && $previous !== $token) {
                    throw new IntegrationError('veratag_verification_file_conflict', 'Remove the existing verification token first.', 409);
                }
                $this->settings->save($settings->with('verificationToken', JsonValue::scalar($token)));
            });
        }
        $token = $this->settings->load()->value->get('verificationToken')->string();
        return JsonValue::object(['verificationFile' => JsonValue::object(['exists' => JsonValue::scalar($token !== ''), 'token' => JsonValue::scalar($token), 'url' => JsonValue::scalar($token === '' ? '' : $this->origin->url() . '/.well-known/veratag-verify-' . $token . '.txt')])]);
    }

    private function raw(): JsonValue
    {
        $snapshot = $this->snapshots->loadRaw();
        if ($snapshot !== null) {
            return $snapshot;
        }
        $paths = [];
        foreach (['channelDashboardPath', 'channelDisclosureConfigurationsPath', 'channelDisclosureTextTemplatesPath', 'channelDisclosurePlacementsPath', 'channelContentManagementPath', 'channelSettingsPath'] as $name) {
            $paths[$name] = JsonValue::scalar('');
        }
        return JsonValue::object(['channelDetails' => JsonValue::object(['displayName' => JsonValue::scalar(null), 'paths' => JsonValue::object($paths), 'pushApiStatus' => JsonValue::scalar(null)]), 'configurations' => JsonValue::object([]), 'placements' => JsonValue::object([]), 'textTemplates' => JsonValue::object([]), 'pages' => JsonValue::list([])]);
    }

    private function recent(Request $request): JsonValue
    {
        $query = JsonValue::fromNative((object) $request->query->all());
        return $this->logs->page(ContentQuery::positive($query, 'pageNumber', 1, 1000000), ContentQuery::pageSize($query, 5, 200))->json();
    }
}
