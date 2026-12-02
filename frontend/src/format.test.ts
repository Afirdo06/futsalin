import { describe, expect, it } from 'vitest'
import { isoDate, rupiah } from './format'

describe('rupiah', () => {
  it('memakai titik sebagai pemisah ribuan', () => {
    expect(rupiah(1350000)).toBe('Rp 1.350.000')
  })

  it('menampilkan nol', () => {
    expect(rupiah(0)).toBe('Rp 0')
  })
})

describe('isoDate', () => {
  it('memakai tanggal lokal dengan angka nol di depan', () => {
    expect(isoDate(new Date(2026, 0, 5))).toBe('2026-01-05')
  })

  it('tidak bergeser ke hari lain di akhir hari', () => {
    // 23:59 waktu lokal; jika dihitung lewat UTC, tanggalnya bisa bergeser.
    expect(isoDate(new Date(2026, 11, 31, 23, 59))).toBe('2026-12-31')
  })
})
