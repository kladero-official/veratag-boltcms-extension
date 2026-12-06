<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Bootstrap;

use Bolt\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use VeraTag\Bolt\Domain\IntegrationError;
use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Persistence\SnapshotRepository;
use VeraTag\Bolt\Persistence\MigrationRunner;

final readonly class HostAdapter
{
    public function __construct(private Security $security, private UrlGeneratorInterface $urls, private CsrfTokenManagerInterface $tokens, private SnapshotRepository $snapshots, private MigrationRunner $migration)
    {
    }

    public function bootstrap(AdminPage $page): JsonValue
    {
        $user = $this->security->getUser();
        if (!$user instanceof User || !$this->security->isGranted('ROLE_ADMIN')) {
            throw new IntegrationError('veratag_forbidden', 'Administrator access is required.', 403);
        }
        $base = $this->urls->generate('veratag_asset', ['filename' => 'admin/veratag-admin-ui.js']);
        $base = substr($base, 0, -strlen('admin/veratag-admin-ui.js'));
        $api = $this->urls->generate('veratag_api_settings');
        $api = substr($api, 0, -strlen('settings'));
        $snapshot = $this->migration->currentVersion() === 1 ? $this->snapshots->load() : null;
        $dashboard = $snapshot === null ? '' : $snapshot->channel->paths->dashboardUrl(GeneratedBuildConfig::DASHBOARD_BASE_URL);
        return JsonValue::object([
            'channelDashboardUrl' => JsonValue::scalar($dashboard), 'currentUserDisplayName' => JsonValue::scalar($user->getDisplayName()), 'currentPage' => JsonValue::scalar($page->value),
            'formIcons' => JsonValue::object(['selectChevron' => JsonValue::scalar($base . 'icons/l/chevron-right.svg'), 'server' => JsonValue::scalar($base . 'icons/l/server.svg'), 'userRound' => JsonValue::scalar($base . 'icons/l/user-round.svg')]),
            'iconsBaseUrl' => JsonValue::scalar($base . 'icons/'), 'assetBaseUrl' => JsonValue::scalar($base), 'restApiBaseUrl' => JsonValue::scalar($api), 'csrfHeaderName' => JsonValue::scalar('X-VeraTag-CSRF'), 'csrfToken' => JsonValue::scalar($this->tokens->getToken('veratag-admin')->getValue()),
            'settingsPageUrl' => JsonValue::scalar($this->urls->generate('veratag_admin_settings')), 'statusIcons' => JsonValue::object(['failure' => JsonValue::scalar($base . 'icons/l/circle-x.svg'), 'success' => JsonValue::scalar($base . 'icons/l/circle-check-big.svg')]), 'wordmarkUrl' => JsonValue::scalar($base . 'logos/veratag/vera-tag-wordmark.svg'),
            'cmsDisplayName' => JsonValue::scalar('Bolt'), 'integrationKind' => JsonValue::scalar('extension'), 'userLanguage' => JsonValue::scalar($user->getLocale() ?? throw IntegrationError::invalid('administrator language')),
        ]);
    }
}
