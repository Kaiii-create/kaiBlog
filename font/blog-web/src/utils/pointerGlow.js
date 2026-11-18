export function initPointerGlow() {
  if (typeof window === 'undefined' || typeof document === 'undefined') return () => {}

  const finePointer = window.matchMedia('(pointer: fine)')
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)')

  if (!finePointer.matches || reducedMotion.matches) {
    return () => {}
  }

  const selector = [
    '.glass-card',
    '.article-card',
    '.featured-card',
    '.category-item',
    '.tutorial-item',
    '.theme-toggle',
    '.user-entry',
    '.tag-pill',
    '.filter-chip',
    '.gradient-btn',
    '.el-button',
  ].join(', ')

  let activeElement = null
  let rafId = 0
  let lastX = 0
  let lastY = 0
  let ambientX = window.innerWidth * 0.5
  let ambientY = window.innerHeight * 0.3

  const clearActive = () => {
    if (!activeElement) return
    activeElement.classList.remove('pointer-glow-active')
    activeElement = null
  }

  const flushPosition = () => {
    rafId = 0
    document.documentElement.style.setProperty('--pointer-x', `${ambientX}px`)
    document.documentElement.style.setProperty('--pointer-y', `${ambientY}px`)

    if (!activeElement) return
    activeElement.style.setProperty('--glow-x', `${lastX}px`)
    activeElement.style.setProperty('--glow-y', `${lastY}px`)
  }

  const syncPosition = (event, target) => {
    ambientX = event.clientX
    ambientY = event.clientY
    const rect = target.getBoundingClientRect()
    lastX = event.clientX - rect.left
    lastY = event.clientY - rect.top

    if (!rafId) {
      rafId = window.requestAnimationFrame(flushPosition)
    }
  }

  const handlePointerOver = (event) => {
    const target = event.target instanceof Element ? event.target.closest(selector) : null
    if (!target) {
      clearActive()
      return
    }

    if (activeElement !== target) {
      clearActive()
      activeElement = target
      activeElement.classList.add('pointer-glow-active')
    }

    syncPosition(event, target)
  }

  const handlePointerMove = (event) => {
    ambientX = event.clientX
    ambientY = event.clientY

    const currentTarget = event.target instanceof Element ? event.target.closest(selector) : null
    if (currentTarget && currentTarget === activeElement) {
      syncPosition(event, activeElement)
      return
    }

    if (!rafId) {
      rafId = window.requestAnimationFrame(flushPosition)
    }
  }

  const handlePointerOut = (event) => {
    if (!activeElement) return
    const related = event.relatedTarget
    if (related instanceof Element && activeElement.contains(related)) {
      return
    }
    clearActive()
  }

  document.addEventListener('pointerover', handlePointerOver, { passive: true })
  document.addEventListener('pointermove', handlePointerMove, { passive: true })
  document.addEventListener('pointerout', handlePointerOut, { passive: true })
  document.documentElement.style.setProperty('--pointer-x', `${ambientX}px`)
  document.documentElement.style.setProperty('--pointer-y', `${ambientY}px`)

  return () => {
    document.removeEventListener('pointerover', handlePointerOver)
    document.removeEventListener('pointermove', handlePointerMove)
    document.removeEventListener('pointerout', handlePointerOut)
    if (rafId) {
      window.cancelAnimationFrame(rafId)
    }
    clearActive()
  }
}
