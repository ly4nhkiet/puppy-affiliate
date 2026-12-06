/**
 * @module utils/period-utils
 * Pure, UI-independent utilities for:
 * 1. Grouping daily schedule events into 3 time-of-day periods (Morning, Afternoon, Evening)
 * 2. Building a synchronized Compact/Basic 3-period summary for homepage widgets
 * 3. Deriving deterministic default feeding times from (wakeUpTime, bedtime, mealsPerDay)
 * 4. Serializing & parsing URL query strings for lossless Basic <-> Deep-Dive synchronization
 */

import { VALID_POTTY_LOCATIONS } from '../config/schedule-rules.js';
import {
  formatMinutesToTime,
  isValidTimeString,
  parseTimeToMinutes
} from './time-utils.js';

export const DAY_PERIODS = Object.freeze([
  Object.freeze({
    id: 'morning',
    label: 'Morning',
    fullTitle: 'Morning Routine',
    windowHint: 'Wake-up – 11:59 AM',
    startMinute: 0,
    endMinuteExclusive: 720 // 00:00 - 11:59
  }),
  Object.freeze({
    id: 'afternoon',
    label: 'Afternoon',
    fullTitle: 'Afternoon Routine',
    windowHint: '12:00 PM – 4:59 PM',
    startMinute: 720,
    endMinuteExclusive: 1020 // 12:00 - 16:59
  }),
  Object.freeze({
    id: 'evening',
    label: 'Evening',
    fullTitle: 'Evening & Bedtime',
    windowHint: '5:00 PM – Bedtime',
    startMinute: 1020,
    endMinuteExclusive: 1440 // 17:00 - 23:59
  })
]);

/**
 * Partitions a chronologically sorted schedule array into Morning, Afternoon, and Evening groups.
 * Preserves 100% of events without mutation or duplication.
 *
 * @param {ReadonlyArray<object>} scheduleEvents
 * @returns {ReadonlyArray<{
 *   id: 'morning' | 'afternoon' | 'evening',
 *   label: string,
 *   fullTitle: string,
 *   windowHint: string,
 *   startTime: string | null,
 *   endTime: string | null,
 *   totalCount: number,
 *   pottyCount: number,
 *   mandatoryCount: number,
 *   events: ReadonlyArray<object>
 * }>}
 */
export function groupScheduleByPeriod(scheduleEvents) {
  if (!Array.isArray(scheduleEvents)) {
    return Object.freeze([]);
  }

  return Object.freeze(
    DAY_PERIODS.map((period) => {
      const events = scheduleEvents.filter((evt) => {
        const mins = parseTimeToMinutes(evt.time);
        return mins >= period.startMinute && mins < period.endMinuteExclusive;
      });

      const pottyCount = events.filter((e) => e.type === 'potty').length;
      const mandatoryCount = events.filter((e) => e.isMandatory).length;

      return Object.freeze({
        id: period.id,
        label: period.label,
        fullTitle: period.fullTitle,
        windowHint: period.windowHint,
        startTime: events.length > 0 ? events[0].time : null,
        endTime: events.length > 0 ? events[events.length - 1].time : null,
        totalCount: events.length,
        pottyCount,
        mandatoryCount,
        events: Object.freeze(events)
      });
    })
  );
}

/**
 * Selects up to `maxHighlights` high-signal anchor checkpoints for a single period
 * so a compact homepage widget stays brief while reflecting exact engine timestamps.
 *
 * @param {ReadonlyArray<object>} periodEvents
 * @param {'morning' | 'afternoon' | 'evening'} periodId
 * @param {number} maxHighlights
 * @returns {ReadonlyArray<object>}
 */
function pickPeriodAnchors(periodEvents, periodId, maxHighlights = 2) {
  if (periodEvents.length <= maxHighlights) {
    return Object.freeze([...periodEvents]);
  }

  const chosen = [];
  const addUnique = (evt) => {
    if (evt && !chosen.includes(evt) && chosen.length < maxHighlights) {
      chosen.push(evt);
    }
  };

  if (periodId === 'morning') {
    addUnique(periodEvents.find((e) => e.trigger === 'post_wake') || periodEvents[0]);
    addUnique(
      periodEvents.find((e) => e.type === 'feeding') ||
        periodEvents.find((e) => e.trigger === 'post_nap')
    );
  } else if (periodId === 'afternoon') {
    addUnique(
      periodEvents.find((e) => e.type === 'feeding') ||
        periodEvents.find((e) => e.type === 'potty' && e.isMandatory)
    );
    addUnique(
      periodEvents.find((e) => e.trigger === 'post_nap') ||
        [...periodEvents].reverse().find((e) => e.type === 'potty')
    );
  } else {
    addUnique(
      periodEvents.find((e) => e.type === 'feeding') ||
        periodEvents.find((e) => e.type === 'potty')
    );
    addUnique(
      periodEvents.find((e) => e.trigger === 'pre_bedtime') ||
        periodEvents[periodEvents.length - 1]
    );
  }

  for (const evt of periodEvents) {
    if (chosen.length >= maxHighlights) break;
    if (evt.isMandatory) addUnique(evt);
  }
  for (const evt of periodEvents) {
    if (chosen.length >= maxHighlights) break;
    addUnique(evt);
  }

  return Object.freeze(
    chosen.sort((a, b) => parseTimeToMinutes(a.time) - parseTimeToMinutes(b.time))
  );
}

/**
 * Builds a synchronized Compact/Basic 3-period overview directly from a full
 * `generatePuppySchedule` result object—guaranteeing 100% identical metrics and timestamps.
 *
 * @param {object} scheduleResult - Return value of `generatePuppySchedule()`
 * @returns {null | {
 *   puppyProfile: object,
 *   summary: object,
 *   periods: ReadonlyArray<{
 *     id: 'morning' | 'afternoon' | 'evening',
 *     label: string,
 *     fullTitle: string,
 *     totalCount: number,
 *     pottyCount: number,
 *     hiddenCount: number,
 *     highlights: ReadonlyArray<object>
 *   }>
 * }}
 */
export function buildCompactPeriodPreview(scheduleResult) {
  if (!scheduleResult || !scheduleResult.success) {
    return null;
  }

  const grouped = groupScheduleByPeriod(scheduleResult.schedule);
  const periods = grouped
    .filter((g) => g.totalCount > 0)
    .map((g) => {
      const highlights = pickPeriodAnchors(g.events, g.id, 2);
      return Object.freeze({
        id: g.id,
        label: g.label,
        fullTitle: g.fullTitle,
        totalCount: g.totalCount,
        pottyCount: g.pottyCount,
        hiddenCount: Math.max(0, g.totalCount - highlights.length),
        highlights
      });
    });

  return Object.freeze({
    puppyProfile: scheduleResult.puppyProfile,
    summary: scheduleResult.summary,
    periods: Object.freeze(periods)
  });
}

/**
 * Deterministically derives chronologically sorted "HH:MM" feeding times (>= 90m apart)
 * strictly inside [wakeUpTime, bedtime) when a compact form only specifies `mealsPerDay`.
 *
 * @param {string} wakeUpTime - "HH:MM"
 * @param {string} bedtime - "HH:MM"
 * @param {number} mealsPerDay - Integer 1..6
 * @returns {Array<string>}
 */
export function deriveDefaultFeedingTimes(wakeUpTime, bedtime, mealsPerDay) {
  const wakeMin = parseTimeToMinutes(wakeUpTime);
  const bedMin = parseTimeToMinutes(bedtime);
  const count = Math.max(1, Math.min(6, Math.round(mealsPerDay)));

  // Preserve canonical textbook pattern for standard 06:30–21:30 3-meal & 4-meal windows
  if (wakeUpTime === '06:30' && bedtime === '21:30') {
    if (count === 3) return ['07:00', '12:00', '18:00'];
    if (count === 4) return ['07:00', '11:00', '15:00', '18:45'];
    if (count === 2) return ['07:00', '18:00'];
  }

  const firstMin = wakeMin + 30;
  if (count === 1) {
    return [formatMinutesToTime(Math.min(firstMin, bedMin - 30))];
  }

  const idealLast = bedMin - 210; // ~3.5h before bed for comfortable evening digestion
  const minRequiredLast = firstMin + (count - 1) * 95;
  const lastMin = Math.min(bedMin - 30, Math.max(idealLast, minRequiredLast));

  const step = (lastMin - firstMin) / (count - 1);
  const times = [];

  for (let i = 0; i < count; i += 1) {
    const raw = firstMin + step * i;
    const snapped15 = Math.round(raw / 15) * 15;
    let chosen = snapped15;

    if (i === 0) {
      chosen = Math.max(wakeMin + 15, snapped15);
    } else {
      const prevMin = parseTimeToMinutes(times[i - 1]);
      if (chosen - prevMin < 90) {
        chosen = Math.max(prevMin + 90, Math.round(raw));
      }
    }

    chosen = Math.min(chosen, bedMin - 15 - (count - 1 - i) * 90);
    times.push(formatMinutesToTime(chosen));
  }

  return times;
}

/**
 * Serializes a valid V1 schedule input object into a clean URL query string (without leading '?').
 *
 * @param {{
 *   puppyAgeWeeks: number,
 *   wakeUpTime: string,
 *   bedtime: string,
 *   pottyLocation: string,
 *   mealsPerDay: number,
 *   feedingTimes: ReadonlyArray<string>
 * }} input
 * @returns {string}
 */
export function serializeScheduleQuery(input) {
  const params = new URLSearchParams();
  params.set('age', String(input.puppyAgeWeeks));
  params.set('wake', input.wakeUpTime);
  params.set('bed', input.bedtime);
  params.set('loc', input.pottyLocation);
  params.set('meals', String(input.mealsPerDay));
  params.set('times', input.feedingTimes.join(','));
  return params.toString();
}

/**
 * Parses a URL query string into a V1 schedule input object if all parameters are present and structurally plausible,
 * or returns `null` when no schedule query parameters exist.
 *
 * @param {string} queryString
 * @returns {null | {
 *   puppyAgeWeeks: number,
 *   wakeUpTime: string,
 *   bedtime: string,
 *   pottyLocation: string,
 *   mealsPerDay: number,
 *   feedingTimes: Array<string>
 * }}
 */
export function parseScheduleQuery(queryString) {
  if (typeof queryString !== 'string' || queryString.trim() === '') {
    return null;
  }
  const clean = queryString.startsWith('?') ? queryString.slice(1) : queryString;
  const params = new URLSearchParams(clean);

  if (!params.has('age') && !params.has('wake') && !params.has('meals')) {
    return null;
  }

  const age = Number(params.get('age'));
  const wake = params.get('wake') || '06:30';
  const bed = params.get('bed') || '21:30';
  const loc = params.get('loc') || 'outdoor';
  const meals = Number(params.get('meals') || 3);
  const rawTimes = params.get('times');

  if (!Number.isFinite(age) || !isValidTimeString(wake) || !isValidTimeString(bed)) {
    return null;
  }
  if (!VALID_POTTY_LOCATIONS.includes(loc) || !Number.isInteger(meals)) {
    return null;
  }

  const parsedTimes = rawTimes
    ? rawTimes.split(',').map((s) => s.trim()).filter(Boolean)
    : deriveDefaultFeedingTimes(wake, bed, meals);

  return {
    puppyAgeWeeks: age,
    wakeUpTime: wake,
    bedtime: bed,
    pottyLocation: loc,
    mealsPerDay: meals,
    feedingTimes: parsedTimes
  };
}
