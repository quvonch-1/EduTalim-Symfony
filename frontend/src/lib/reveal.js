// v-reveal: element ekranga kirganda silliq paydo bo'ladi. v-reveal="120" — kechikish (ms).
let observer
const getObserver = () =>
  (observer ??= new IntersectionObserver(
    (entries) => {
      for (const e of entries) {
        if (e.isIntersecting) {
          e.target.classList.add('is-revealed')
          observer.unobserve(e.target)
        }
      }
    },
    { threshold: 0.12, rootMargin: '0px 0px -40px 0px' },
  ))

export const reveal = {
  mounted(el, binding) {
    el.classList.add('reveal')
    if (binding.value) el.style.transitionDelay = `${Number(binding.value)}ms`
    if (typeof IntersectionObserver === 'undefined') return el.classList.add('is-revealed')
    getObserver().observe(el)
  },
  unmounted(el) {
    observer?.unobserve(el)
  },
}
