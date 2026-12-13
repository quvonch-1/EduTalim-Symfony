// Kutubxonasiz yengil konfetti: muvaffaqiyatli natijada ekranga rangli qog'ozchalar sochiladi.
const COLORS = ['#6366f1', '#8b5cf6', '#06b6d4', '#10b981', '#f59e0b', '#ec4899', '#f43f5e']

export function confetti({ count = 140, duration = 2800 } = {}) {
  if (typeof document === 'undefined' || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return
  const layer = document.createElement('div')
  layer.className = 'confetti-layer'
  for (let i = 0; i < count; i++) {
    const p = document.createElement('i')
    const size = 6 + Math.random() * 8
    p.style.cssText = [
      `left:${Math.random() * 100}vw`,
      `width:${size}px`,
      `height:${size * (0.4 + Math.random() * 0.8)}px`,
      `background:${COLORS[i % COLORS.length]}`,
      `--dx:${(Math.random() - 0.5) * 260}px`,
      `--rot:${(Math.random() - 0.5) * 1440}deg`,
      `animation-delay:${Math.random() * 400}ms`,
      `animation-duration:${duration * (0.6 + Math.random() * 0.5)}ms`,
      `border-radius:${Math.random() > 0.6 ? '50%' : '2px'}`,
    ].join(';')
    layer.appendChild(p)
  }
  document.body.appendChild(layer)
  setTimeout(() => layer.remove(), duration + 800)
}
