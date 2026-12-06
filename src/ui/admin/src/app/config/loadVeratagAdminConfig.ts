export type VeratagAdminPage = 'general' | 'disclosures' | 'synchronization' | 'settings'

export type VeratagAdminConfig = {
  channelDashboardUrl: string
  currentUserDisplayName: string
  currentPage: VeratagAdminPage
  formIcons: { selectChevron: string; server: string; userRound: string }
  iconsBaseUrl: string
  restApiBaseUrl: string
  csrfToken: string
  csrfHeaderName: string
  assetBaseUrl: string
  cmsDisplayName: string
  integrationKind: string
  userLanguage: string
  settingsPageUrl: string
  statusIcons: { failure: string; success: string }
  wordmarkUrl: string
}

declare global {
  interface Window {
    veratagAdminConfig?: unknown
  }
}

export class AdminConfigurationError extends Error {}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}

function record(value: unknown): Record<string, unknown> {
  if (!isRecord(value)) {
    throw new AdminConfigurationError('Invalid administration configuration object.')
  }
  return value
}

function field(value: Record<string, unknown>, key: string, allowEmpty = false): string {
  const entry = value[key]
  if (typeof entry !== 'string' || (!allowEmpty && entry.trim() === '')) {
    throw new AdminConfigurationError(`Invalid administration configuration field: ${key}.`)
  }
  return entry
}

export function loadVeratagAdminConfig(): VeratagAdminConfig {
  if (window.veratagAdminConfig === undefined) {
    const element = document.getElementById('veratag-admin-config')
    if (
      !(element instanceof HTMLScriptElement) ||
      element.type !== 'application/json' ||
      element.textContent === null
    ) {
      throw new AdminConfigurationError('Administration configuration is missing.')
    }
    try {
      window.veratagAdminConfig = JSON.parse(element.textContent)
    } catch {
      throw new AdminConfigurationError('Administration configuration is malformed.')
    }
  }
  const value = record(window.veratagAdminConfig)
  const currentPage = field(value, 'currentPage')
  if (
    currentPage !== 'general' &&
    currentPage !== 'disclosures' &&
    currentPage !== 'synchronization' &&
    currentPage !== 'settings'
  ) {
    throw new AdminConfigurationError('Invalid administration page.')
  }
  const form = record(value.formIcons)
  const status = record(value.statusIcons)
  const restApiBaseUrl = field(value, 'restApiBaseUrl')
  const assetBaseUrl = field(value, 'assetBaseUrl')
  const iconsBaseUrl = field(value, 'iconsBaseUrl')
  for (const url of [restApiBaseUrl, assetBaseUrl, iconsBaseUrl]) {
    if (
      !url.endsWith('/') ||
      new URL(url, window.location.href).origin !== window.location.origin
    ) {
      throw new AdminConfigurationError('Invalid same-origin base URL.')
    }
  }
  return {
    currentPage,
    restApiBaseUrl,
    assetBaseUrl,
    iconsBaseUrl,
    channelDashboardUrl: field(value, 'channelDashboardUrl', true),
    currentUserDisplayName: field(value, 'currentUserDisplayName'),
    csrfToken: field(value, 'csrfToken'),
    csrfHeaderName: field(value, 'csrfHeaderName'),
    cmsDisplayName: field(value, 'cmsDisplayName'),
    integrationKind: field(value, 'integrationKind'),
    userLanguage: field(value, 'userLanguage'),
    settingsPageUrl: field(value, 'settingsPageUrl'),
    wordmarkUrl: field(value, 'wordmarkUrl'),
    formIcons: {
      selectChevron: field(form, 'selectChevron'),
      server: field(form, 'server'),
      userRound: field(form, 'userRound'),
    },
    statusIcons: { failure: field(status, 'failure'), success: field(status, 'success') },
  }
}
