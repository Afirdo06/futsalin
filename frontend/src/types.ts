export type Role = 'admin' | 'customer'

export interface User {
  id: number
  name: string
  email: string
  phone: string | null
  role: Role
}

export interface Court {
  id: number
  name: string
  description: string | null
  price_per_hour: number
  open_hour: number
  close_hour: number
  is_active: boolean
}

export interface Slot {
  start: string // "19:00"
  end: string
  available: boolean
}

export type BookingStatus = 'pending' | 'paid' | 'cancelled'

export interface Booking {
  id: number
  court: Court
  customer?: { id: number; name: string; phone: string | null }
  starts_at: string
  ends_at: string
  total_price: number
  status: BookingStatus
  pay_before: string | null
  paid_at: string | null
  cancelled_at: string | null
}

export interface Report {
  from: string
  to: string
  total_bookings: number
  total_revenue: number
  per_court: { court_id: number; court: string; bookings: number; revenue: number }[]
}
