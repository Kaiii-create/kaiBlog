import { resolveAssetUrl } from '../api'

function ensureLink(rel) {
  let link = document.head.querySelector(`link[rel="${rel}"]`)
  if (!link) {
    link = document.createElement('link')
    link.setAttribute('rel', rel)
    document.head.appendChild(link)
  }
  return link
}

function appendCacheBuster(url = '') {
  if (!url) return ''
  const separator = url.includes('?') ? '&' : '?'
  return `${url}${separator}v=${Date.now()}`
}

export function applySiteBranding(config = {}) {
  const site = config?.site || {}
  const title = site.name || config?.title || 'KaiBlog'
  const favicon = site.favicon ? appendCacheBuster(resolveAssetUrl(site.favicon)) : '/favicon.svg'

  document.title = title
  ensureLink('icon').setAttribute('href', favicon)
  ensureLink('shortcut icon').setAttribute('href', favicon)
  ensureLink('apple-touch-icon').setAttribute('href', favicon)
}
