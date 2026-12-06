import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'
import App from './App.tsx'
import { ErrorPage } from './app/ui-components/shared/error-page/ErrorPage'
import { loadVeratagAdminConfig } from './app/config/loadVeratagAdminConfig'

const rootElement = document.getElementById('veratag-admin-root')

if (rootElement !== null) {
  const root = createRoot(rootElement)
  try {
    loadVeratagAdminConfig()
    root.render(
      <StrictMode>
        <App />
      </StrictMode>,
    )
  } catch (error) {
    root.render(
      <ErrorPage
        title="Administration configuration unavailable"
        message={error instanceof Error ? error.message : 'Invalid administration configuration.'}
      />,
    )
  }
}
