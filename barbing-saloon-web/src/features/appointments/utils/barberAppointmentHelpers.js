function cleanContact(value) {
  if (typeof value !== 'string') return '';
  const trimmed = value.trim();
  if (!trimmed || trimmed.toLowerCase() === 'n/a') return '';
  return trimmed;
}

export function formatStatusLabel(status) {
  const s = String(status || 'pending').trim().toLowerCase();
  if (!s) return 'Pending';
  return s
    .split('_')
    .filter(Boolean)
    .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
    .join(' ');
}

export function formatPaymentMethod(method) {
  const raw = String(method || '').trim().toLowerCase();
  if (!raw) return '';
  const map = {
    paystack: 'Paystack',
    manual_transfer: 'Bank Transfer',
    pay_at_venue: 'Pay at Venue',
    pos: 'POS',
    cash: 'Cash',
    transfer: 'Bank Transfer',
    card: 'Card',
  };
  if (map[raw]) return map[raw];
  return raw
    .split('_')
    .filter(Boolean)
    .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
    .join(' ');
}

export function getPaymentStatusMeta(paymentStatus) {
  const s = String(paymentStatus || '').trim().toLowerCase();
  if (['paid', 'verified', 'successful', 'approved'].includes(s)) {
    return {
      label: 'Paid',
      dotClass: 'bg-emerald-500',
      pillClass: 'border-emerald-500/25 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
    };
  }
  if (['awaiting_verification', 'under_review', 'receipt_uploaded'].includes(s)) {
    return {
      label: 'Awaiting Verification',
      dotClass: 'bg-amber-500',
      pillClass: 'border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-400',
    };
  }
  if (s === 'pending') {
    return {
      label: 'Pending Payment',
      dotClass: 'bg-amber-500',
      pillClass: 'border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-400',
    };
  }
  if (['refunded', 'partially_refunded', 'refund_pending'].includes(s)) {
    return {
      label: formatStatusLabel(s),
      dotClass: 'bg-sky-500',
      pillClass: 'border-sky-500/25 bg-sky-500/10 text-sky-700 dark:text-sky-400',
    };
  }
  if (['failed', 'rejected'].includes(s)) {
    return {
      label: formatStatusLabel(s),
      dotClass: 'bg-rose-500',
      pillClass: 'border-rose-500/25 bg-rose-500/10 text-rose-600 dark:text-rose-400',
    };
  }
  return {
    label: 'Unpaid',
    dotClass: 'bg-[var(--color-text-muted)]',
    pillClass: 'border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-[var(--color-text-muted)]',
  };
}

export function parseLocalDate(dateStr) {
  if (!dateStr) return null;
  const isoMatch = String(dateStr).trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (isoMatch) {
    const year = Number(isoMatch[1]);
    const month = Number(isoMatch[2]) - 1;
    const day = Number(isoMatch[3]);
    return new Date(year, month, day);
  }
  const parsed = new Date(dateStr);
  return Number.isNaN(parsed.getTime()) ? null : parsed;
}

export function isAppointmentToday(dateStr) {
  const date = parseLocalDate(dateStr);
  if (!date) return false;
  const now = new Date();
  return (
    date.getFullYear() === now.getFullYear() &&
    date.getMonth() === now.getMonth() &&
    date.getDate() === now.getDate()
  );
}

export function formatAppointmentDate(dateStr) {
  const date = parseLocalDate(dateStr);
  if (!date) return 'Scheduled';
  return date.toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
  });
}

export function normalizeAppointment(raw = {}) {
  const isWalkIn = Boolean(
    raw.is_walk_in || raw.booking_type === 'walk_in' || raw.source === 'walk_in'
  );
  const clientName =
    raw.client_name ||
    raw.customer?.name ||
    raw.customer_name ||
    (isWalkIn ? 'Walk-In Client' : 'Client');
  const clientPhone =
    cleanContact(raw.client_phone) ||
    cleanContact(raw.customer?.phone) ||
    cleanContact(raw.customer_phone) ||
    '';
  const clientEmail =
    cleanContact(raw.client_email) ||
    cleanContact(raw.customer?.email) ||
    cleanContact(raw.customer_email) ||
    '';
  const clientAvatar =
    raw.customer_avatar_url ||
    raw.customer_avatar ||
    raw.customer?.avatar_url ||
    raw.customer?.avatar ||
    '';
  const serviceName = raw.service?.name || raw.service_name || 'Grooming Service';
  const durationRaw =
    raw.total_duration_minutes ?? raw.service?.duration_minutes ?? raw.duration_minutes ?? 0;
  const durationMinutes = Number(durationRaw) > 0 ? Number(durationRaw) : null;
  const priceRaw = raw.grand_total ?? raw.total_price ?? raw.service?.price ?? raw.price ?? 0;
  const price = Number(priceRaw) || 0;
  const bookingReference = raw.booking_reference || (raw.id ? `CC-${raw.id}` : '');

  let channelLabel = 'Online';
  if (isWalkIn) {
    channelLabel = raw.walk_in_counter ? `Walk-In ${raw.walk_in_counter}` : 'Walk-In';
  } else if (raw.source === 'app') {
    channelLabel = 'Mobile App';
  }

  const dateIso = raw.appointment_date || '';
  const timeLabel = raw.appointment_time || raw.start_time || '';
  const endTime = raw.end_time || '';
  const status = String(raw.status || 'pending').toLowerCase();
  const paymentMethod = raw.payment_method || raw.payment?.payment_method || '';
  const paymentStatus = String(raw.payment_status || raw.payment?.status || '').toLowerCase();
  const receiptImage = raw.receipt_image || raw.receipt_url || raw.payment?.receipt_url || '';

  return {
    ...raw,
    clientName,
    clientPhone,
    clientEmail,
    clientAvatar,
    serviceName,
    durationMinutes,
    price,
    bookingReference,
    isWalkIn,
    channelLabel,
    isHomeService: raw.appointment_type === 'home_service',
    dateIso,
    timeLabel,
    endTime,
    status,
    paymentMethod,
    paymentStatus,
    receiptImage,
  };
}

export function matchesAppointmentQuery(normalized, query) {
  const q = String(query || '').trim().toLowerCase();
  if (!q) return true;
  const fields = [
    normalized.clientName,
    normalized.serviceName,
    normalized.bookingReference,
    normalized.clientPhone,
    normalized.clientEmail,
  ];
  return fields.some((val) => String(val || '').toLowerCase().includes(q));
}

export function buildReceiptBookingPayload(raw = {}) {
  const norm = raw.clientName ? raw : normalizeAppointment(raw);
  return {
    ...raw,
    booking_reference: norm.bookingReference,
    receipt_image: norm.receiptImage,
    customer: raw.customer || {
      name: norm.clientName,
      email: norm.clientEmail,
      phone: norm.clientPhone,
    },
    service: raw.service || {
      name: norm.serviceName,
      price: norm.price,
      duration_minutes: norm.durationMinutes,
    },
    barber: raw.barber || {
      name: 'You',
    },
  };
}
