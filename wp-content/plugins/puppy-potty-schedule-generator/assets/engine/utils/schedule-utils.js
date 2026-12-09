/**
 * @module utils/schedule-utils
 * Pure helper functions for meal naming, event sorting, and collision resolution.
 */

import { clampMinutes, formatMinutesToTime } from './time-utils.js';

const TYPE_PRECEDENCE = Object.freeze({
  wake_up: 1,
  potty: 2,
  feeding: 3,
  play: 4,
  nap: 5,
  bedtime: 6
});

/**
 * Generates human-friendly meal titles strictly matching the number of meals provided.
 *
 * @param {number} index - Zero-based meal index
 * @param {number} totalMeals - Total meals per day
 * @returns {string}
 */
export function getMealTitle(index, totalMeals) {
  if (totalMeals === 1) return 'Daily Meal';
  if (totalMeals === 2) return index === 0 ? 'Breakfast' : 'Evening Dinner';
  if (totalMeals === 3) {
    return ['Breakfast', 'Midday Lunch', 'Evening Dinner'][index];
  }
  if (totalMeals === 4) {
    return ['Breakfast', 'Late-Morning Meal', 'Afternoon Meal', 'Evening Dinner'][index];
  }
  return `Scheduled Meal ${index + 1}`;
}

/**
 * Deterministically sorts internal raw events by timeMinutes, then by biological type precedence.
 * Does NOT mutate the input array.
 *
 * @param {Array<object>} events
 * @returns {Array<object>}
 */
export function sortRawEvents(events) {
  return [...events].sort((a, b) => {
    if (a.timeMinutes !== b.timeMinutes) {
      return a.timeMinutes - b.timeMinutes;
    }
    const rankA = TYPE_PRECEDENCE[a.type] ?? 99;
    const rankB = TYPE_PRECEDENCE[b.type] ?? 99;
    return rankA - rankB;
  });
}

/**
 * Resolves exact-minute collisions among sorted events while keeping all events
 * strictly inside [wakeUpMinutes, bedtimeMinutes] and preserving biological order
 * (e.g., Wake-Up -> Potty -> Feeding; Pre-Bedtime Potty -> Bedtime).
 *
 * Returns a new array of resolved events plus any transparency notes generated.
 *
 * @param {Array<object>} sortedEvents
 * @param {number} wakeUpMinutes
 * @param {number} bedtimeMinutes
 * @returns {{ events: Array<object>, collisionNotes: Array<string> }}
 */
export function resolveTimelineCollisions(sortedEvents, wakeUpMinutes, bedtimeMinutes) {
  const resolved = sortedEvents.map((evt) => ({
    ...evt,
    timeMinutes: clampMinutes(evt.timeMinutes, wakeUpMinutes, bedtimeMinutes)
  }));
  const collisionNotes = [];

  // Forward pass: separate identical-minute events cleanly without exceeding bedtimeMinutes
  for (let i = 1; i < resolved.length; i += 1) {
    const prev = resolved[i - 1];
    const curr = resolved[i];

    if (curr.timeMinutes <= prev.timeMinutes) {
      // Never push bedtime past bedtimeMinutes
      if (curr.type === 'bedtime') {
        curr.timeMinutes = bedtimeMinutes;
        if (prev.timeMinutes >= bedtimeMinutes) {
          prev.timeMinutes = Math.max(wakeUpMinutes, bedtimeMinutes - 5);
        }
        continue;
      }

      const step = curr.type === 'potty' && prev.type === 'wake_up' ? 5 : 5;
      const candidate = Math.min(bedtimeMinutes - 2, prev.timeMinutes + step);

      if (curr.type === 'feeding' && curr.originalRequestedMinutes === prev.timeMinutes) {
        collisionNotes.push(
          `${curr.title} (${formatMinutesToTime(curr.originalRequestedMinutes)}) coincided with an earlier priority event and was scheduled at ${formatMinutesToTime(candidate)} so your puppy can relieve their bladder before eating.`
        );
      }

      curr.timeMinutes = candidate;
      curr.collisionAdjusted = true;
    }
  }

  // Backward safety pass near bedtime: ensure bedtime stays at bedtimeMinutes and pre-bed events stay strictly before it
  for (let i = resolved.length - 2; i >= 0; i -= 1) {
    const next = resolved[i + 1];
    const curr = resolved[i];
    if (curr.timeMinutes >= next.timeMinutes && curr.type !== 'wake_up') {
      curr.timeMinutes = Math.max(wakeUpMinutes, next.timeMinutes - 2);
      curr.collisionAdjusted = true;
    }
  }

  return {
    events: sortRawEvents(resolved),
    collisionNotes
  };
}
