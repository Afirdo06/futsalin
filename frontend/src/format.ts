/** "Rp 1.350.000" */
export function rupiah(n: number): string {
  return 'Rp ' + n.toLocaleString('id-ID')
}

/** Tanggal lokal sebagai YYYY-MM-DD (bukan UTC), untuk input type="date". */
export function isoDate(d: Date): string {
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${d.getFullYear()}-${m}-${day}`
}

export function formatWaktu(iso: string): string {
  return new Date(iso).toLocaleString('id-ID', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  })
}

export function jamSaja(iso: string): string {
  return new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
}
