import type { Company } from '@/services/records'

const SOON_DAYS = 7

export type SubscriptionState = 'stopped' | 'ended' | 'soon' | 'running'

export function stateOf({ is_active, days_left }: Pick<Company, 'is_active' | 'days_left'>): SubscriptionState {
  if (!is_active) return 'stopped'
  if (days_left === null) return 'running'
  if (days_left < 0) return 'ended'
  return days_left <= SOON_DAYS ? 'soon' : 'running'
}

/** One month after the current end, or after today once it ended. The 31st becomes the last day of a shorter month. */
export function nextMonth(endsOn: string | null, today: string): string {
  const from = endsOn !== null && endsOn > today ? endsOn : today
  const [year = 0, month = 1, day = 1] = from.split('-').map(Number)
  const lastDay = new Date(Date.UTC(year, month + 1, 0)).getUTCDate()
  return new Date(Date.UTC(year, month, Math.min(day, lastDay))).toISOString().slice(0, 10)
}

export function localToday(now = new Date()): string {
  const pad = (value: number) => String(value).padStart(2, '0')
  return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`
}
