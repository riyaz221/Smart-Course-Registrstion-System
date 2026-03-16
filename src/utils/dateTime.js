const DATE_KEYS = ['date', '_at'];
const TIME_KEYS = ['time', 'start_time', 'end_time'];
const BROWSER_LOCALE = typeof navigator !== 'undefined' && navigator.language ? navigator.language : 'en-US';

function pad(value) {
  return String(value).padStart(2, '0');
}

function parseDateTime(value) {
  if (typeof value !== 'string') {
    return null;
  }

  const normalized = value.trim().replace(' ', 'T');
  if (!normalized) {
    return null;
  }

  const date = new Date(normalized);
  return Number.isNaN(date.getTime()) ? null : date;
}

function format12HourTime(value) {
  if (typeof value !== 'string') {
    return value;
  }

  const match = value.trim().match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
  if (!match) {
    return value;
  }

  const hours = Number(match[1]);
  const minutes = match[2];
  if (Number.isNaN(hours) || hours > 23) {
    return value;
  }

  const suffix = hours >= 12 ? 'PM' : 'AM';
  const twelveHour = hours % 12 || 12;
  return `${pad(twelveHour)}:${minutes} ${suffix}`;
}

export function formatDateTime(value) {
  const date = parseDateTime(value);
  if (!date) {
    return value;
  }

  return new Intl.DateTimeFormat(BROWSER_LOCALE, {
    year: 'numeric',
    month: 'short',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true
  }).format(date);
}

export function formatDateOnly(value) {
  const date = parseDateTime(value);
  if (!date) {
    return value;
  }

  return new Intl.DateTimeFormat(BROWSER_LOCALE, {
    year: 'numeric',
    month: 'short',
    day: '2-digit'
  }).format(date);
}

export function formatTimeOnly(value) {
  return format12HourTime(value);
}

export function formatCurrentDateTime(value = new Date()) {
  return new Intl.DateTimeFormat(BROWSER_LOCALE, {
    year: 'numeric',
    month: 'short',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hour12: true
  }).format(value);
}

export function formatDisplayValue(key, value) {
  if (value === null || value === undefined || value === '') {
    return value;
  }

  const normalizedKey = String(key || '').toLowerCase();

  if (TIME_KEYS.some((token) => normalizedKey.includes(token)) && typeof value === 'string' && /^\d{1,2}:\d{2}(:\d{2})?$/.test(value.trim())) {
    return formatTimeOnly(value);
  }

  if (DATE_KEYS.some((token) => normalizedKey.includes(token)) && typeof value === 'string') {
    return value.includes(':') ? formatDateTime(value) : formatDateOnly(value);
  }

  return value;
}
