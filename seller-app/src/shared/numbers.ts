const ARABIC_ZERO = '٠'.charCodeAt(0)

export const MINOR_PER_UNIT = 100
export const MILLI_PER_UNIT = 1000

/** Reads what a person types ("12.5", "12,5", "١٢٫٥") as an integer in 1/scale units. Null when it is not a number. */
export function parseScaled(text: string, scale: number): number | null {
  const normalized = text
    .trim()
    .replace(/[٠-٩]/g, (digit) => String(digit.charCodeAt(0) - ARABIC_ZERO))
    .replace(/[,٫]/, '.')
  const maxDecimals = String(scale).length - 1
  const match = /^(\d{1,9})(?:\.(\d*))?$/.exec(normalized)
  const decimals = match?.[2] ?? ''
  if (!match || decimals.length > maxDecimals) return null

  return Number(match[1]) * scale + Number(decimals.padEnd(maxDecimals, '0'))
}

export const formatScaled = (value: number, scale: number): string => String(value / scale)
