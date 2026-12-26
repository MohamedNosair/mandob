import type { DraftCustomer } from './draft'
import type { MandoobDatabase } from '@/db/database'
import { searchable } from '@/shared/search'

const MAX_RESULTS = 50

/** Customers registered on this phone come first: the seller has just met them. */
export async function findCustomers(db: MandoobDatabase, text: string): Promise<DraftCustomer[]> {
  const wanted = searchable(text)
  const matches = ({ name }: { name: string }) => searchable(name).includes(wanted)
  const [added, known] = await Promise.all([
    db.new_customers.filter(matches).toArray(),
    db.customers.orderBy('name').filter(matches).limit(MAX_RESULTS).toArray(),
  ])

  return [
    ...added.map((details): DraftCustomer => ({ kind: 'new', name: details.name, details })),
    ...known.map(({ id, name }): DraftCustomer => ({ kind: 'known', id, name })),
  ]
}
