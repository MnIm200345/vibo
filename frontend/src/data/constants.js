// Static UI constants (not mock data — these stay in the frontend)

// Filterkategorien für Chips
export const FILTERS = [
  { label: 'Alle', icon: null },
  { label: 'Yoga', icon: 'yoga' },
  { label: 'Musik', icon: 'music' },
  { label: 'Kunst', icon: 'art' },
  { label: 'Sport', icon: 'sport' },
  { label: 'Fußball', icon: 'football' },
  { label: 'Fotografie', icon: 'foto' },
  { label: 'Kochen', icon: 'cooking' },
  { label: 'Gaming', icon: 'gaming' },
  { label: 'Natur', icon: 'nature' },
]

// Auswählbare Hobbys (Profil)
export const HOBBIES = [
  { label: 'Yoga', icon: 'yoga' },
  { label: 'Musik', icon: 'music' },
  { label: 'Kunst', icon: 'art' },
  { label: 'Sport', icon: 'sport' },
  { label: 'Fußball', icon: 'football' },
  { label: 'Kochen', icon: 'cooking' },
  { label: 'Fotografie', icon: 'foto' },
  { label: 'Gaming', icon: 'gaming' },
  { label: 'Natur', icon: 'nature' },
  { label: 'Lesen', icon: 'reading' },
  { label: 'Radfahren', icon: 'cycling' },
  { label: 'Tanzen', icon: 'dancing' },
  { label: 'Klettern', icon: 'climbing' },
]

// Hobby-Label -> lucide-Icon-Name
export const HOBBY_ICON = {
  'Yoga': 'yoga', 'Musik': 'music', 'Kunst': 'art', 'Sport': 'sport', 'Fußball': 'football',
  'Fotografie': 'foto', 'Foto': 'foto', 'Kochen': 'cooking', 'Gaming': 'gaming',
  'Natur': 'nature', 'Lesen': 'reading', 'Radfahren': 'cycling',
  'Tanzen': 'dancing', 'Klettern': 'climbing'
}

export function hobbyIcon(label) {
  return HOBBY_ICON[label] || 'sparkles'
}
