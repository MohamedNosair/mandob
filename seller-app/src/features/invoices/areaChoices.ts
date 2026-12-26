import type { MandoobDatabase } from '@/db/database'
import { searchable } from '@/shared/search'

/** The id is null for an area that a seller typed and the server does not know yet. */
export interface AreaChoice {
  id: number | null
  name: string
}

/** The company's areas, then those typed on this phone for customers that are still waiting to be sent. */
export async function areaChoices(db: MandoobDatabase): Promise<AreaChoice[]> {
  const [areas, waiting] = await Promise.all([db.areas.orderBy('name').toArray(), db.new_customers.toArray()])
  const choices = new Map<string, AreaChoice>(areas.map(({ id, name }) => [searchable(name), { id, name }]))

  for (const { area_name: name } of waiting) {
    if (name && !choices.has(searchable(name))) choices.set(searchable(name), { id: null, name })
  }

  return [...choices.values()]
}

export function matchingAreas(areas: AreaChoice[], text: string): AreaChoice[] {
  return areas.filter((area) => searchable(area.name).includes(searchable(text)))
}

/** What adding the text would create, or null when it is empty or only another spelling of a listed area. */
export function areaToAdd(areas: AreaChoice[], text: string): AreaChoice | null {
  const name = text.trim().replace(/\s+/g, ' ')

  return name === '' || areas.some((area) => searchable(area.name) === searchable(name)) ? null : { id: null, name }
}
