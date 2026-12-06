/**
 * @module utils/time-utils
 * Pure, zero-dependency 24-hour ("HH:MM") time parsing, formatting, and range utilities.
 */

const TIME_24H_REGEX = /^([01]\d|2[0-3]):([0-5]\d)$/;

/**
 * Checks whether a value is a strict 24-hour "HH:MM" string (e.g. "06:30", "21:45").
 * Does NOT silently accept single-digit hours like "6:30".
 *
 * @param {unknown} value
 * @returns {boolean}
 */
export function isValidTimeString(value) {
  return typeof value === 'string' && TIME_24H_REGEX.test(value);
}

/**
 * Converts a valid "HH:MM" string into total minutes since 00:00 (0..1439).
 * Throws a TypeError if called with an invalid format.
 *
 * @param {string} timeStr
 * @returns {number}
 */
export function parseTimeToMinutes(timeStr) {
  if (!isValidTimeString(timeStr)) {
    throw new TypeError(`Invalid 24-hour HH:MM time string: "${String(timeStr)}"`);
  }
  const [hoursStr, minutesStr] = timeStr.split(':');
  return Number(hoursStr) * 60 + Number(minutesStr);
}

/**
 * Formats integer minutes from midnight (clamped or wrapped within 0..1439) to "HH:MM".
 *
 * @param {number} totalMinutes
 * @returns {string}
 */
export function formatMinutesToTime(totalMinutes) {
  const rounded = Math.round(totalMinutes);
  if (rounded < 0 || rounded >= 1440) {
    throw new RangeError(`Minutes out of single-day [0, 1439] bounds: ${rounded}`);
  }
  const hours = Math.floor(rounded / 60);
  const minutes = rounded % 60;
  return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}`;
}

/**
 * Clamps a numeric minute value strictly inside [minMinutes, maxMinutes].
 *
 * @param {number} value
 * @param {number} minMinutes
 * @param {number} maxMinutes
 * @returns {number}
 */
export function clampMinutes(value, minMinutes, maxMinutes) {
  return Math.min(Math.max(Math.round(value), minMinutes), maxMinutes);
}

/**
 * Checks whether two time intervals [startA, endA) and [startB, endB) overlap.
 *
 * @param {number} startA
 * @param {number} endA
 * @param {number} startB
 * @param {number} endB
 * @returns {boolean}
 */
export function intervalsOverlap(startA, endA, startB, endB) {
  return startA < endB && startB < endA;
}
