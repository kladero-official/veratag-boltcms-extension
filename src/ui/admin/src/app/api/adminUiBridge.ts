import { loadVeratagAdminConfig } from '../config/loadVeratagAdminConfig'

/** Mirrors the backend's ChannelVisitorDisclosureLanguageModeKey unique_name values exactly. */
export type ChannelVisitorDisclosureLanguageMode = 'visitor_preferred' | 'server_preferred'

/** Mirrors the backend's LanguageKey enum's bcp47 values exactly. */
export type SupportedDisclosureLanguage =
  | 'bg'
  | 'hr'
  | 'cs'
  | 'da'
  | 'nl'
  | 'en'
  | 'et'
  | 'fi'
  | 'fr'
  | 'de'
  | 'el'
  | 'hu'
  | 'ga'
  | 'it'
  | 'lv'
  | 'lt'
  | 'mt'
  | 'pl'
  | 'pt'
  | 'ro'
  | 'sk'
  | 'sl'
  | 'es'
  | 'sv'

export const SUPPORTED_DISCLOSURE_LANGUAGES: readonly SupportedDisclosureLanguage[] = [
  'bg',
  'hr',
  'cs',
  'da',
  'nl',
  'en',
  'et',
  'fi',
  'fr',
  'de',
  'el',
  'hu',
  'ga',
  'it',
  'lv',
  'lt',
  'mt',
  'pl',
  'pt',
  'ro',
  'sk',
  'sl',
  'es',
  'sv',
]

/**
 * The backend-ground-truth visitor disclosure language settings for this
 * channel, synced via /pull-synchronization. `hasBeenSynced` is false only before
 * the very first successful sync has ever populated these — the admin UI
 * must not show the editable section until this is true, since there is no
 * meaningful local default to show or edit before then.
 */
export type ChannelVisitorDisclosureLanguageSettings = {
  preferredMode: ChannelVisitorDisclosureLanguageMode | ''
  fallbackLanguageBcp47: SupportedDisclosureLanguage | ''
  hasBeenSynced: boolean
}

declare global {
  interface WindowEventMap {
    'veratag:settings-updated': CustomEvent<SettingsResponse>
  }
}

type SettingsResponse = {
  apiKey: string
  channelDashboardUrl: string
  channelDisplayName: string
  channelVisitorDisclosureLanguageSettings: ChannelVisitorDisclosureLanguageSettings
  compatibility: CompatibilityStatus
  hasConnectedSuccessfullyAtLeastOnce: boolean
  /** Setup checklist from hosts that need one-time setup; absent on hosts that do not. */
  hostSetup?: HostSetupStatus
  lastPullSynchronizationStatus: PullSynchronizationAttemptStatus
  veratagDashboardBaseUrl: string
}

/** Whether this extension's own release is still accepted by the backend — see CompatibilityCheckApiService. */
export type CompatibilityStatus = {
  status: 'ok' | 'update_required' | 'disabled'
  message: string | null
}


type VerificationFileState = { exists: boolean; token: string; url: string }

export type HostSetupCheck = {
  id: string
  label: string
  state: 'ok' | 'warning' | 'action_required'
  detail: string
}

/** Host-provided setup checklist. The host words every string; the UI only renders them. */
export type HostSetupStatus = {
  title: string
  checks: HostSetupCheck[]
  actionLabel: string
  actionRequired: boolean
}

type PullSynchronizationAttemptStatus = {
  httpResponseCode: number
  httpStatusText: string
  message: string
  ok: boolean
  receivedDisclosureEntryCount: number | null
  statusSource: 'local-plugin' | 'remote-backend-response' | 'remote-http-protocol'
  updated_at: string
}

const EMPTY_PULL_SYNCHRONIZATION_STATUS: PullSynchronizationAttemptStatus = {
  httpResponseCode: 0,
  httpStatusText: '',
  message: '',
  ok: false,
  receivedDisclosureEntryCount: null,
  statusSource: 'local-plugin',
  updated_at: '',
}

type PullSynchronizationStatusResponse = {
  entryCount: number | null
  lastPullSynchronizationStatus: PullSynchronizationAttemptStatus
  nextPullSynchronizationAt: string | null
  storedContentCount: number
  storedContentSynchronizedAt: string | null
}

type PullSynchronizationRunResponse = PullSynchronizationStatusResponse & {
  batchId: number | null
  message: string
  ok: boolean
}

type SettingsUpdatePayload = {
  apiKey?: string
}

type RawRenderScriptStatus = {
  fileName: string
  requiredVersion: string
  cachedVersion: string | null
  lastFetchOk: boolean
  lastFetchErrorMessage: string | null
  lastFetchAt: string | null
}

type RenderScriptSyncStatusResponse = {
  ok: boolean
  message: string
  statuses: RawRenderScriptStatus[]
}

type RawIssue = {
  id: number | null
  reason: string
  impact: string
  message: string
  detectedAt: string | null
}

type RawEmbeddedPushApiStatus = {
  configured: boolean
  enabled: boolean
  hasSecret: boolean
  secretStub: string | null
  lastPushAttemptAt: string | null
  lastPushAttemptStatus: string | null
  lastPushAttemptStatusMessage: string | null
  lastSuccessfulPushAt: string | null
  lastSuccessfulPushMessage: string | null
}

type RawConfigurationEntry = {
  name: string
  issues: RawIssue[]
  placementRefs: string[]
  slots: Record<string, Record<string, { templateRef: string } | { custom: string }>>
}

type RawPlacementEntry = {
  name: string
  issues: RawIssue[]
  schema: { schemaName: string; schemaVersion: string }
  renderScript: { fileName: string; scriptReleaseVersion: string }
  rawParams: unknown
  slotBindings: Record<string, string>
}

type RawTextTemplateEntry = {
  name: string
  issues: RawIssue[]
  texts: Record<string, string>
}

type RawContentItem = {
  contentId: string
  contentType: string
  contentHtmlTag: string
  contentDisplay: unknown
  disclosureType: string | null
  configurationRef: string | null
  shouldBeDisclosed: boolean | null
  issues: RawIssue[]
}

type RawPage = { pageUrl: string; content: RawContentItem[] }

export type ContentOverviewIssue = RawIssue

export type ContentOverviewItem = {
  id: string
  pageUrl: string
  contentType: string
  contentHtmlTag: string
  contentDisplay: unknown
  disclosureType: string | null
  configurationRef: string | null
  configurationName: string | null
  isDisclosed: boolean | null
  issues: ContentOverviewIssue[]
}

export type ContentOverviewPage = {
  content: ContentOverviewItem[]
  totalPages: number
  totalElements: number
  pageNumber: number
  pageSize: number
  first: boolean
  last: boolean
  numberOfElements: number
  empty: boolean
}

export type ContentOverviewPageUrlOption = { pageUrl: string; contentCount: number }

export type ContentOverviewSortField =
  | 'ADDED_ORDER'
  | 'CONTENT_TYPE'
  | 'DISCLOSURE_TYPE'
  | 'PAGE_URL'
export type ContentOverviewSortDirection = 'asc' | 'desc'

export type ContentOverviewQuery = {
  searchText: string
  contentTypes: readonly string[]
  disclosureTypes: readonly string[]
  pageUrls: readonly string[]
  isDisclosed: boolean | null
  issueImpacts: readonly string[]
  sortBy: ContentOverviewSortField | null
  sortDir: ContentOverviewSortDirection
  pageNumber: number
  pageSize: number
}

/** Mirrors the backend's CmsPluginChannelPathsDto — every value is a path relative to veratagDashboardBaseUrl. */
type RawChannelPaths = {
  channelDashboardPath: string
  channelDisclosureConfigurationsPath: string
  channelDisclosureTextTemplatesPath: string
  channelDisclosurePlacementsPath: string
  channelContentManagementPath: string
  channelSettingsPath: string
}

type RawDisclosuresResponse = {
  channelDetails: {
    displayName: string | null
    paths: RawChannelPaths
    pushApiStatus: RawEmbeddedPushApiStatus | null
  }
  configurations: Record<string, RawConfigurationEntry>
  placements: Record<string, RawPlacementEntry>
  textTemplates: Record<string, RawTextTemplateEntry>
  pages: RawPage[]
}

type PushApiStatus = {
  configured: boolean
  enabled: boolean
  endpointUrl: string | null
  hasCredential: boolean
  secretStub: string | null
  lastPushAttemptAt: string | null
  lastPushAttemptStatus: 'SUCCESS' | 'FAILURE' | null
  lastPushAttemptStatusMessage: string | null
  lastSuccessfulPushAt: string | null
  lastSuccessfulPushMessage: string | null
  /** The real, fixed Bolt REST route pushes are received at (see PushApiReceivingRouteRegistrar) — always present, independent of `configured`/`endpointUrl`. */
  receivingUrl: string
}

type PushReceivedLogEntry = {
  id: number
  receivedAt: string
  instruction: string
  ref: string | null
  appliedSuccessfully: boolean
  errorMessage: string | null
}

export type PushReceivedLogPage = {
  content: PushReceivedLogEntry[]
  totalPages: number
  totalElements: number
  pageNumber: number
  pageSize: number
  first: boolean
  last: boolean
  numberOfElements: number
  empty: boolean
}

const EMPTY_PUSH_API_STATUS: PushApiStatus = {
  configured: false,
  enabled: false,
  endpointUrl: null,
  hasCredential: false,
  secretStub: null,
  lastPushAttemptAt: null,
  lastPushAttemptStatus: null,
  lastPushAttemptStatusMessage: null,
  lastSuccessfulPushAt: null,
  lastSuccessfulPushMessage: null,
  receivingUrl: '',
}

function dispatchSettingsUpdatedEvent(settings: SettingsResponse): void {
  window.dispatchEvent(
    new CustomEvent<SettingsResponse>('veratag:settings-updated', { detail: settings }),
  )
}

type Guard<T> = (value: unknown) => value is T
class AdminResponseError extends Error {}
function object(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}
const str = (v: unknown): v is string => typeof v === 'string'
const num = (v: unknown): v is number => typeof v === 'number' && Number.isFinite(v)
const bool = (v: unknown): v is boolean => typeof v === 'boolean'
function nullable<T>(guard: Guard<T>): Guard<T | null> {
  return (v): v is T | null => v === null || guard(v)
}
function list<T>(guard: Guard<T>): Guard<T[]> {
  return (v): v is T[] => Array.isArray(v) && v.every(guard)
}
function map<T>(guard: Guard<T>): Guard<Record<string, T>> {
  return (v): v is Record<string, T> => object(v) && Object.values(v).every(guard)
}
function json(v: unknown): boolean {
  return (
    v === null ||
    str(v) ||
    num(v) ||
    bool(v) ||
    (Array.isArray(v) ? v.every(json) : object(v) && Object.values(v).every(json))
  )
}
function language(v: unknown): v is ChannelVisitorDisclosureLanguageSettings {
  return (
    object(v) &&
    bool(v.hasBeenSynced) &&
    (v.hasBeenSynced
      ? (v.preferredMode === 'visitor_preferred' || v.preferredMode === 'server_preferred') &&
        SUPPORTED_DISCLOSURE_LANGUAGES.some((code) => code === v.fallbackLanguageBcp47)
      : v.preferredMode === '' && v.fallbackLanguageBcp47 === '')
  )
}
function compatibility(v: unknown): v is CompatibilityStatus {
  return (
    object(v) &&
    (v.status === 'ok' || v.status === 'update_required' || v.status === 'disabled') &&
    nullable(str)(v.message)
  )
}
function setupCheck(v: unknown): v is HostSetupCheck {
  return (
    object(v) &&
    str(v.id) &&
    str(v.label) &&
    str(v.detail) &&
    (v.state === 'ok' || v.state === 'warning' || v.state === 'action_required')
  )
}
function setup(v: unknown): v is HostSetupStatus {
  return (
    object(v) &&
    str(v.title) &&
    list(setupCheck)(v.checks) &&
    str(v.actionLabel) &&
    bool(v.actionRequired)
  )
}
function attempt(v: unknown): v is PullSynchronizationAttemptStatus {
  return (
    object(v) &&
    num(v.httpResponseCode) &&
    str(v.httpStatusText) &&
    str(v.message) &&
    bool(v.ok) &&
    nullable(num)(v.receivedDisclosureEntryCount) &&
    (v.statusSource === 'local-plugin' ||
      v.statusSource === 'remote-backend-response' ||
      v.statusSource === 'remote-http-protocol') &&
    str(v.updated_at)
  )
}
function settings(v: unknown): v is SettingsResponse {
  return (
    object(v) &&
    str(v.apiKey) &&
    str(v.channelDashboardUrl) &&
    str(v.channelDisplayName) &&
    language(v.channelVisitorDisclosureLanguageSettings) &&
    compatibility(v.compatibility) &&
    bool(v.hasConnectedSuccessfullyAtLeastOnce) &&
    (v.hostSetup === undefined || setup(v.hostSetup)) &&
    attempt(v.lastPullSynchronizationStatus) &&
    str(v.veratagDashboardBaseUrl)
  )
}
function verification(v: unknown): v is { verificationFile: VerificationFileState } {
  return (
    object(v) &&
    object(v.verificationFile) &&
    bool(v.verificationFile.exists) &&
    str(v.verificationFile.token) &&
    str(v.verificationFile.url)
  )
}
function pullStatus(v: unknown): v is PullSynchronizationStatusResponse {
  return (
    object(v) &&
    nullable(num)(v.entryCount) &&
    attempt(v.lastPullSynchronizationStatus) &&
    nullable(str)(v.nextPullSynchronizationAt) &&
    num(v.storedContentCount) &&
    nullable(str)(v.storedContentSynchronizedAt)
  )
}
function pullRun(v: unknown): v is PullSynchronizationRunResponse {
  return object(v) && nullable(num)(v.batchId) && str(v.message) && bool(v.ok) && pullStatus(v)
}
function issue(v: unknown): v is RawIssue {
  return (
    object(v) &&
    nullable(num)(v.id) &&
    str(v.reason) &&
    str(v.impact) &&
    str(v.message) &&
    nullable(str)(v.detectedAt)
  )
}
function slot(v: unknown): v is { templateRef: string } | { custom: string } {
  return (
    object(v) &&
    ((str(v.templateRef) && v.custom === undefined) ||
      (str(v.custom) && v.templateRef === undefined))
  )
}
function configuration(v: unknown): v is RawConfigurationEntry {
  return (
    object(v) &&
    str(v.name) &&
    list(issue)(v.issues) &&
    list(str)(v.placementRefs) &&
    map(map(slot))(v.slots)
  )
}
function placement(v: unknown): v is RawPlacementEntry {
  return (
    object(v) &&
    str(v.name) &&
    list(issue)(v.issues) &&
    object(v.schema) &&
    str(v.schema.schemaName) &&
    str(v.schema.schemaVersion) &&
    object(v.renderScript) &&
    str(v.renderScript.fileName) &&
    str(v.renderScript.scriptReleaseVersion) &&
    json(v.rawParams) &&
    map(str)(v.slotBindings)
  )
}
function template(v: unknown): v is RawTextTemplateEntry {
  return object(v) && str(v.name) && list(issue)(v.issues) && map(str)(v.texts)
}
function rawItem(v: unknown): v is RawContentItem {
  return (
    object(v) &&
    str(v.contentId) &&
    str(v.contentType) &&
    str(v.contentHtmlTag) &&
    json(v.contentDisplay) &&
    nullable(str)(v.disclosureType) &&
    nullable(str)(v.configurationRef) &&
    nullable(bool)(v.shouldBeDisclosed) &&
    list(issue)(v.issues)
  )
}
function rawPage(v: unknown): v is RawPage {
  return object(v) && str(v.pageUrl) && list(rawItem)(v.content)
}
function paths(v: unknown): v is RawChannelPaths {
  return (
    object(v) &&
    str(v.channelDashboardPath) &&
    str(v.channelDisclosureConfigurationsPath) &&
    str(v.channelDisclosureTextTemplatesPath) &&
    str(v.channelDisclosurePlacementsPath) &&
    str(v.channelContentManagementPath) &&
    str(v.channelSettingsPath)
  )
}
function embeddedPush(v: unknown): v is RawEmbeddedPushApiStatus {
  return (
    object(v) &&
    bool(v.configured) &&
    bool(v.enabled) &&
    bool(v.hasSecret) &&
    nullable(str)(v.secretStub) &&
    nullable(str)(v.lastPushAttemptAt) &&
    nullable(str)(v.lastPushAttemptStatus) &&
    nullable(str)(v.lastPushAttemptStatusMessage) &&
    nullable(str)(v.lastSuccessfulPushAt) &&
    nullable(str)(v.lastSuccessfulPushMessage)
  )
}
function rawDisclosures(v: unknown): v is RawDisclosuresResponse {
  return (
    object(v) &&
    object(v.channelDetails) &&
    nullable(str)(v.channelDetails.displayName) &&
    paths(v.channelDetails.paths) &&
    nullable(embeddedPush)(v.channelDetails.pushApiStatus) &&
    map(configuration)(v.configurations) &&
    map(placement)(v.placements) &&
    map(template)(v.textTemplates) &&
    list(rawPage)(v.pages)
  )
}
function overviewItem(v: unknown): v is ContentOverviewItem {
  return (
    object(v) &&
    str(v.id) &&
    str(v.pageUrl) &&
    str(v.contentType) &&
    str(v.contentHtmlTag) &&
    json(v.contentDisplay) &&
    nullable(str)(v.disclosureType) &&
    nullable(str)(v.configurationRef) &&
    nullable(str)(v.configurationName) &&
    nullable(bool)(v.isDisclosed) &&
    list(issue)(v.issues)
  )
}
function paging(v: Record<string, unknown>): boolean {
  return (
    num(v.totalPages) &&
    num(v.totalElements) &&
    num(v.pageNumber) &&
    num(v.pageSize) &&
    bool(v.first) &&
    bool(v.last) &&
    num(v.numberOfElements) &&
    bool(v.empty)
  )
}
function overview(v: unknown): v is ContentOverviewPage {
  return object(v) && paging(v) && list(overviewItem)(v.content)
}
function pageUrl(v: unknown): v is ContentOverviewPageUrlOption {
  return object(v) && str(v.pageUrl) && num(v.contentCount)
}
function pageUrls(v: unknown): v is { pageUrls: ContentOverviewPageUrlOption[] } {
  return object(v) && list(pageUrl)(v.pageUrls)
}
function renderer(v: unknown): v is RawRenderScriptStatus {
  return (
    object(v) &&
    str(v.fileName) &&
    str(v.requiredVersion) &&
    nullable(str)(v.cachedVersion) &&
    bool(v.lastFetchOk) &&
    nullable(str)(v.lastFetchErrorMessage) &&
    nullable(str)(v.lastFetchAt)
  )
}
function rendererStatus(v: unknown): v is RenderScriptSyncStatusResponse {
  return object(v) && bool(v.ok) && str(v.message) && list(renderer)(v.statuses)
}
function pushStatus(v: unknown): v is PushApiStatus {
  return (
    object(v) &&
    bool(v.configured) &&
    bool(v.enabled) &&
    nullable(str)(v.endpointUrl) &&
    bool(v.hasCredential) &&
    nullable(str)(v.secretStub) &&
    nullable(str)(v.lastPushAttemptAt) &&
    (v.lastPushAttemptStatus === null ||
      v.lastPushAttemptStatus === 'SUCCESS' ||
      v.lastPushAttemptStatus === 'FAILURE') &&
    nullable(str)(v.lastPushAttemptStatusMessage) &&
    nullable(str)(v.lastSuccessfulPushAt) &&
    nullable(str)(v.lastSuccessfulPushMessage) &&
    str(v.receivingUrl)
  )
}
function pushLogItem(v: unknown): v is PushReceivedLogEntry {
  return (
    object(v) &&
    num(v.id) &&
    str(v.receivedAt) &&
    str(v.instruction) &&
    nullable(str)(v.ref) &&
    bool(v.appliedSuccessfully) &&
    nullable(str)(v.errorMessage)
  )
}
function pushLog(v: unknown): v is PushReceivedLogPage {
  return object(v) && paging(v) && list(pushLogItem)(v.content)
}
function unregister(v: unknown): v is UnregisterFromChannelResult {
  return object(v) && bool(v.ok) && nullable(str)(v.backendRemovalWarning)
}

async function requestAdminUiBridge<TResponse>(
  path: string,
  guard: Guard<TResponse>,
  init: RequestInit,
): Promise<TResponse> {
  const config = loadVeratagAdminConfig()
  const response = await fetch(`${config.restApiBaseUrl}${path}`, {
    ...init,
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', [config.csrfHeaderName]: config.csrfToken },
  })
  const responseData: unknown = await response.json()
  if (!response.ok) {
    if (
      !object(responseData) ||
      !str(responseData.code) ||
      !str(responseData.message) ||
      !object(responseData.data) ||
      !num(responseData.data.status)
    ) {
      throw new AdminResponseError('Malformed administration error response.')
    }
    throw new AdminResponseError(responseData.message)
  }
  if (!guard(responseData))
    throw new AdminResponseError(`Malformed administration response: ${path}.`)
  return responseData
}

export async function loadAdminSettings(): Promise<SettingsResponse> {
  const response = await requestAdminUiBridge('settings', settings, { method: 'GET' })
  dispatchSettingsUpdatedEvent(response)
  return response
}

export async function updateAdminSettings(
  payload: SettingsUpdatePayload,
): Promise<SettingsResponse> {
  const response = await requestAdminUiBridge('settings', settings, {
    body: JSON.stringify(payload),
    method: 'POST',
  })
  dispatchSettingsUpdatedEvent(response)
  return response
}

export async function updateVisitorDisclosureLanguageSettings(
  preferredMode: ChannelVisitorDisclosureLanguageMode,
  fallbackLanguageBcp47: SupportedDisclosureLanguage,
): Promise<ChannelVisitorDisclosureLanguageSettings> {
  return requestAdminUiBridge('visitor-disclosure-language-settings', language, {
    body: JSON.stringify({ preferredMode, fallbackLanguageBcp47 }),
    method: 'PUT',
  })
}

/** Runs the host's one-click setup action and returns the refreshed checklist. */
export async function runHostSetup(): Promise<HostSetupStatus> {
  return requestAdminUiBridge('host-setup', setup, { body: JSON.stringify({}), method: 'POST' })
}

export async function loadVerificationFile(): Promise<{ verificationFile: VerificationFileState }> {
  return requestAdminUiBridge('verification-file', verification, { method: 'GET' })
}
export async function configureVerificationFile(
  verificationFileToken: string,
): Promise<{ verificationFile: VerificationFileState }> {
  return requestAdminUiBridge('verification-file', verification, {
    body: JSON.stringify({ verificationFileToken }),
    method: 'POST',
  })
}
export async function removeVerificationFile(): Promise<{
  verificationFile: VerificationFileState
}> {
  return requestAdminUiBridge('verification-file', verification, { method: 'DELETE' })
}

export async function runPullSynchronization(): Promise<PullSynchronizationRunResponse> {
  return requestAdminUiBridge('pull-synchronization/run', pullRun, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}
export async function loadPullSynchronizationStatus(): Promise<PullSynchronizationStatusResponse> {
  return requestAdminUiBridge('pull-synchronization/status', pullStatus, { method: 'GET' })
}
export async function loadRawDisclosures(): Promise<RawDisclosuresResponse> {
  return requestAdminUiBridge('raw-disclosures', rawDisclosures, { method: 'GET' })
}

function buildContentOverviewQueryString(query: ContentOverviewQuery): string {
  const params = new URLSearchParams()
  if (query.searchText.trim() !== '') params.set('searchText', query.searchText.trim())
  for (const contentType of query.contentTypes) params.append('contentType[]', contentType)
  for (const disclosureType of query.disclosureTypes)
    params.append('disclosureType[]', disclosureType)
  for (const pageUrl of query.pageUrls) params.append('pageUrl[]', pageUrl)
  if (query.isDisclosed !== null) params.set('isDisclosed', String(query.isDisclosed))
  for (const issueImpact of query.issueImpacts) params.append('issueImpact[]', issueImpact)
  if (query.sortBy !== null) {
    params.set('sortBy', query.sortBy)
    params.set('sortDir', query.sortDir)
  }
  params.set('pageNumber', String(query.pageNumber))
  params.set('pageSize', String(query.pageSize))
  return params.toString()
}

export async function loadContentOverviewPage(
  query: ContentOverviewQuery,
): Promise<ContentOverviewPage> {
  return requestAdminUiBridge(
    `content-overview?${buildContentOverviewQueryString(query)}`,
    overview,
    {
      method: 'GET',
    },
  )
}

export async function loadContentOverviewPageUrls(): Promise<{
  pageUrls: ContentOverviewPageUrlOption[]
}> {
  return requestAdminUiBridge('content-overview/page-urls', pageUrls, { method: 'GET' })
}

export async function loadRenderScriptSyncStatus(): Promise<RenderScriptSyncStatusResponse> {
  return requestAdminUiBridge('render-script-sync/status', rendererStatus, { method: 'GET' })
}
export async function runRenderScriptSync(): Promise<RenderScriptSyncStatusResponse> {
  return requestAdminUiBridge('render-script-sync/pull', rendererStatus, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}

export async function loadPushApiStatus(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', pushStatus, { method: 'GET' })
}
export async function configurePushApi(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', pushStatus, { body: JSON.stringify({}), method: 'PUT' })
}
export async function setPushApiEnabled(enabled: boolean): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api/enabled', pushStatus, {
    body: JSON.stringify({ enabled }),
    method: 'PATCH',
  })
}
export async function removePushApi(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', pushStatus, { method: 'DELETE' })
}

export type UnregisterFromChannelResult = {
  ok: boolean
  backendRemovalWarning: string | null
}

/**
 * Tells the backend to remove this channel's push API configuration, then
 * resets this extension's own local state back to exactly how it was on a
 * fresh install — same local reset an authenticated CHANNEL_DELETE push
 * from the backend would trigger. After this resolves, every other
 * settings/status value this admin UI holds is stale and the page should
 * reload or re-fetch everything from scratch.
 */
export async function unregisterFromChannel(): Promise<UnregisterFromChannelResult> {
  return requestAdminUiBridge('unregister-from-channel', unregister, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}
export async function loadPushReceivedLogPage(
  pageNumber: number,
  pageSize: number,
): Promise<PushReceivedLogPage> {
  return requestAdminUiBridge(
    `push-api/recent?pageNumber=${encodeURIComponent(String(pageNumber))}&pageSize=${encodeURIComponent(String(pageSize))}`,
    pushLog,
    { method: 'GET' },
  )
}
export async function loadPushReceivedLog(limit = 50): Promise<PushReceivedLogEntry[]> {
  const page = await loadPushReceivedLogPage(1, limit)
  return page.content
}

export { EMPTY_PUSH_API_STATUS, EMPTY_PULL_SYNCHRONIZATION_STATUS }
export type {
  PullSynchronizationStatusResponse,
  PushApiStatus,
  PushReceivedLogEntry,
  RawChannelPaths,
  RawConfigurationEntry,
  RawContentItem,
  RawDisclosuresResponse,
  RawEmbeddedPushApiStatus,
  RawIssue,
  RawPage,
  RawPlacementEntry,
  RawRenderScriptStatus,
  RawTextTemplateEntry,
  RenderScriptSyncStatusResponse,
  SettingsResponse,
  PullSynchronizationRunResponse,
  PullSynchronizationAttemptStatus,
  VerificationFileState,
}
