const months = ['yan', 'fev', 'mar', 'apr', 'may', 'iyun', 'iyul', 'avg', 'sen', 'okt', 'noy', 'dek']

const parse = (v) => (v instanceof Date ? v : new Date(String(v).replace(' ', 'T')))

export function date(v) {
  if (!v) return '—'
  const d = parse(v)
  return `${d.getDate()}-${months[d.getMonth()]}, ${d.getFullYear()}`
}

export function dateTime(v) {
  if (!v) return '—'
  const d = parse(v)
  return `${d.getDate()}-${months[d.getMonth()]}, ${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`
}

export function relative(v) {
  if (!v) return ''
  const diff = (parse(v).getTime() - Date.now()) / 1000
  const abs = Math.abs(diff)
  const fmt = (n, u) => (diff < 0 ? `${n} ${u} oldin` : `${n} ${u}dan so‘ng`)
  if (abs < 60) return diff < 0 ? 'hozirgina' : 'hozir'
  if (abs < 3600) return fmt(Math.round(abs / 60), 'daqiqa')
  if (abs < 86400) return fmt(Math.round(abs / 3600), 'soat')
  if (abs < 86400 * 30) return fmt(Math.round(abs / 86400), 'kun')
  return date(v)
}

export const money = (v) => (Number(v) > 0 ? new Intl.NumberFormat('ru-RU').format(Number(v)) + ' so‘m' : 'Bepul')
export const soum = (v) => new Intl.NumberFormat('ru-RU').format(Number(v || 0)) + ' so‘m'
export const num = (v) => new Intl.NumberFormat('ru-RU').format(Number(v || 0))
export const initials = (name = '') => name.split(' ').filter(Boolean).slice(0, 2).map((s) => s[0]).join('').toUpperCase()

export const roleLabel = { student: 'Talaba', teacher: 'O‘qituvchi', admin: 'Administrator', super_admin: 'Super admin' }
export const statusLabel = {
  active: 'Faol', pending: 'Kutilmoqda', blocked: 'Bloklangan', approved: 'Tasdiqlangan', rejected: 'Rad etilgan',
  draft: 'Qoralama', closed: 'Yopilgan', published: 'E’lon qilingan', hidden: 'Yashirin', completed: 'Yakunlangan',
  cancelled: 'Bekor qilingan', paid: 'To‘langan', failed: 'Muvaffaqiyatsiz', refunded: 'Qaytarilgan',
  submitted: 'Yuborilgan', reviewed: 'Baholangan', late: 'Kechikkan', accepted: 'Qabul qilingan', declined: 'Rad etilgan',
  scheduled: 'Rejalashtirilgan',
}
export const statusTone = {
  active: 'green', approved: 'green', published: 'green', paid: 'green', reviewed: 'green', completed: 'green', accepted: 'blue',
  pending: 'amber', draft: 'gray', submitted: 'blue', scheduled: 'blue', hidden: 'gray',
  blocked: 'red', rejected: 'red', failed: 'red', late: 'red', cancelled: 'gray', closed: 'gray', declined: 'red', refunded: 'gray',
}

// Avatar uchun ismga bog'liq barqaror rang
const palette = ['#6366f1', '#8b5cf6', '#ec4899', '#f59e0b', '#10b981', '#06b6d4', '#3b82f6', '#ef4444']
export const colorFor = (s = '') => palette[[...s].reduce((a, c) => a + c.charCodeAt(0), 0) % palette.length]
