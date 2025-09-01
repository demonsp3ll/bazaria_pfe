const prefersReduced = () =>
  window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches

function setupParallax(el, enable) {
  if (!enable) return
  const onScroll = () => {
    const r = el.getBoundingClientRect()
    if (r.bottom < 0 || r.top > window.innerHeight) return
    // -8px..+8px based on vertical progress
    const progress = (r.top + r.height / 2) / window.innerHeight // 0..1
    const offset = (progress - 0.5) * -16 // center = 0
    el.style.translate = `0 ${offset.toFixed(1)}px`
  }
  el.__revealParallax__ = onScroll
  window.addEventListener('scroll', onScroll, { passive: true })
  onScroll()
}

export default {
  mounted(el, binding) {
    const side = (binding?.value || 'right').toLowerCase() // 'left' | 'right'
    const parallax = binding?.modifiers?.parallax === true

    if (prefersReduced()) {
      el.style.opacity = 1
      el.style.transform = 'none'
      return
    }

    const x = side === 'left' ? -40 : 40
    el.style.opacity = '0'
    el.style.transform = `translate3d(${x}px, 0, 0)`
    el.style.willChange = 'transform, opacity'
    el.style.transition = 'transform 700ms cubic-bezier(.22,.61,.36,1), opacity 700ms ease'

    const obs = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          el.style.opacity = '1'
          el.style.transform = 'translate3d(0, 0, 0)'
          setupParallax(el, parallax)
          obs.unobserve(el)
        }
      })
    }, { rootMargin: '0px 0px -10% 0px', threshold: 0.1 })

    obs.observe(el)
    el.__revealObserver__ = obs
  },
  unmounted(el) {
    if (el.__revealObserver__) el.__revealObserver__.disconnect()
    if (el.__revealParallax__) window.removeEventListener('scroll', el.__revealParallax__)
    delete el.__revealObserver__
    delete el.__revealParallax__
  },
}
