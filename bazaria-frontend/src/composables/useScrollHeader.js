import { ref, onMounted, onBeforeUnmount } from 'vue'

export function useScrollHeader(options = {}) {
  const {
    solidAfter = 8,
    hideAfter = 80,
    minDelta = 6,
    target = typeof window !== 'undefined' ? window : null,
    blocked = null,
  } = options

  const isHidden = ref(false)
  const isSolid  = ref(false)

  const prefersReduced = () =>
    typeof window !== 'undefined' &&
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches

  const getY = () => {
    if (!target) return 0
    return target === window
      ? (window.scrollY || window.pageYOffset || 0)
      : (target.scrollTop || 0)
  }

  let lastY = 0
  let ticking = false

  const reveal = () => { isHidden.value = false; lastY = getY() }
  const hide   = () => { if (!(blocked?.value) && !prefersReduced()) isHidden.value = true }

  const onScroll = () => {
    if (ticking) return
    ticking = true
    requestAnimationFrame(() => {
      const y = Math.max(0, getY())
      isSolid.value = y > solidAfter


      if (prefersReduced() || (blocked?.value)) {
        isHidden.value = false
        lastY = y
        ticking = false
        return
      }

      const dy = y - lastY

      if (y > hideAfter && dy > minDelta) {
        isHidden.value = true
      } else if (dy < -minDelta) {
        isHidden.value = false
      }

      lastY = y
      ticking = false
    })
  }

  onMounted(() => {
    if (!target) return
    lastY = getY()
    target.addEventListener('scroll', onScroll, { passive: true })
  })

  onBeforeUnmount(() => {
    if (!target) return
    target.removeEventListener('scroll', onScroll)
  })

  return { isHidden, isSolid, reveal, hide }
}
