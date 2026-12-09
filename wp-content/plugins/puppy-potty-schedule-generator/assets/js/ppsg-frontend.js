/*! Puppy Potty Schedule Generator — WordPress Frontend Bundle v1.0.0 | Pure Vanilla JS, Zero Dependencies */
(function () {
  'use strict';

  /* --- assets/engine/utils/time-utils.js --- */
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
function isValidTimeString(value) {
  return typeof value === 'string' && TIME_24H_REGEX.test(value);
}

/**
 * Converts a valid "HH:MM" string into total minutes since 00:00 (0..1439).
 * Throws a TypeError if called with an invalid format.
 *
 * @param {string} timeStr
 * @returns {number}
 */
function parseTimeToMinutes(timeStr) {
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
function formatMinutesToTime(totalMinutes) {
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
function clampMinutes(value, minMinutes, maxMinutes) {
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
function intervalsOverlap(startA, endA, startB, endB) {
  return startA < endB && startB < endA;
}

  /* --- assets/engine/utils/schedule-utils.js --- */
/**
 * @module utils/schedule-utils
 * Pure helper functions for meal naming, event sorting, and collision resolution.
 */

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
function getMealTitle(index, totalMeals) {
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
function sortRawEvents(events) {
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
function resolveTimelineCollisions(sortedEvents, wakeUpMinutes, bedtimeMinutes) {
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

  /* --- assets/engine/config/age-groups.js --- */
/**
 * @module config/age-groups
 * Developmental age brackets (8–32 weeks) grounded in AKC, VCA Animal Hospitals,
 * and Merck Veterinary Manual house-training guidance.
 *
 * IMPORTANT BOUNDARY & CLINICAL NOTE:
 * - Voluntary sphincter control begins developing around 8 to 8.5 weeks (Merck Veterinary Manual).
 * - Interval numbers below are REFERENCE GUIDELINES for proactive outdoor/pad trips during
 *   awake hours—NEVER a "months + 1 hour" physiological guarantee.
 * - Boundary convention at 10 weeks (Technical System Assumption):
 *   * `8_10_weeks` covers [8, 10) weeks (e.g., 8 and 9 weeks old).
 *   * `10_12_weeks` covers [10, 12] weeks (e.g., 10, 11, and 12 weeks old).
 */
const MIN_SUPPORTED_AGE_WEEKS = 8;
const MAX_SUPPORTED_AGE_WEEKS = 32;
const AGE_GROUPS = Object.freeze([
  Object.freeze({
    id: '8_10_weeks',
    label: '8–10 weeks',
    stageName: 'Foundation & Immediate Transition Stage',
    minWeeks: 8,
    maxWeeksExclusive: 10,
    maxWeeksInclusive: null,
    // Reference awake potty range (AKC: every 30–60 mins while awake at 8–12w)
    daytimePottyRangeMinutes: Object.freeze({ min: 45, max: 60 }),
    // Technical ceiling before inserting a supplemental daytime potty check
    maxDaytimeGapMinutes: 60,
    // Postprandial gastrocolic reflex window (AKC/VCA/Merck: 5–30 mins after meals)
    postMealOffsetMinutes: 15,
    minPottySpacingMinutes: 25,
    playDurationMinutes: 20,
    napDurationMinutes: 90,
    recommendedSleepHoursPerDay: Object.freeze({ min: 18, max: 20 }),
    recommendedMealsRange: Object.freeze({ min: 3, max: 4 }),
    needsPostPlayPotty: true,
    overnightAdvisory:
      'At 8–10 weeks, most puppies cannot hold their bladder through an 8-hour night and typically need 1–2 calm, low-light overnight potty checks.'
  }),

  Object.freeze({
    id: '10_12_weeks',
    label: '10–12 weeks',
    stageName: 'Early Routine Consolidation Stage',
    minWeeks: 10,
    maxWeeksExclusive: null,
    maxWeeksInclusive: 12,
    daytimePottyRangeMinutes: Object.freeze({ min: 60, max: 90 }),
    maxDaytimeGapMinutes: 85,
    postMealOffsetMinutes: 15,
    minPottySpacingMinutes: 25,
    playDurationMinutes: 25,
    napDurationMinutes: 90,
    recommendedSleepHoursPerDay: Object.freeze({ min: 18, max: 20 }),
    recommendedMealsRange: Object.freeze({ min: 3, max: 4 }),
    needsPostPlayPotty: true,
    overnightAdvisory:
      'At 10–12 weeks, many puppies still require 1 quiet middle-of-the-night potty break depending on breed size and bedtime hour.'
  }),

  Object.freeze({
    id: '13_16_weeks',
    label: '13–16 weeks',
    stageName: 'Developing Sphincter Control Stage',
    minWeeks: 13,
    maxWeeksExclusive: null,
    maxWeeksInclusive: 16,
    daytimePottyRangeMinutes: Object.freeze({ min: 90, max: 120 }),
    maxDaytimeGapMinutes: 115,
    postMealOffsetMinutes: 20,
    minPottySpacingMinutes: 30,
    playDurationMinutes: 30,
    napDurationMinutes: 90,
    recommendedSleepHoursPerDay: Object.freeze({ min: 16, max: 18 }),
    recommendedMealsRange: Object.freeze({ min: 3, max: 3 }),
    needsPostPlayPotty: true,
    overnightAdvisory:
      'Between 13–16 weeks, bladder capacity gradually lengthens; many medium-to-large breeds begin phasing out middle-of-the-night trips, while toy breeds may still need one.'
  }),

  Object.freeze({
    id: '17_24_weeks',
    label: '17–24 weeks',
    stageName: 'Juvenile Habit Proofing Stage',
    minWeeks: 17,
    maxWeeksExclusive: null,
    maxWeeksInclusive: 24,
    daytimePottyRangeMinutes: Object.freeze({ min: 150, max: 180 }),
    maxDaytimeGapMinutes: 165,
    postMealOffsetMinutes: 20,
    minPottySpacingMinutes: 35,
    playDurationMinutes: 35,
    napDurationMinutes: 80,
    recommendedSleepHoursPerDay: Object.freeze({ min: 15, max: 17 }),
    recommendedMealsRange: Object.freeze({ min: 2, max: 3 }),
    needsPostPlayPotty: false,
    overnightAdvisory:
      'At 17–24 weeks, teething and increased household freedom can trigger temporary regressions—maintain consistent post-meal and post-nap outdoor cues.'
  }),

  Object.freeze({
    id: '25_32_weeks',
    label: '25–32 weeks',
    stageName: 'Adolescent Consistency Stage',
    minWeeks: 25,
    maxWeeksExclusive: null,
    maxWeeksInclusive: 32,
    daytimePottyRangeMinutes: Object.freeze({ min: 180, max: 240 }),
    maxDaytimeGapMinutes: 210,
    postMealOffsetMinutes: 25,
    minPottySpacingMinutes: 40,
    playDurationMinutes: 40,
    napDurationMinutes: 75,
    recommendedSleepHoursPerDay: Object.freeze({ min: 14, max: 16 }),
    recommendedMealsRange: Object.freeze({ min: 2, max: 3 }),
    needsPostPlayPotty: false,
    overnightAdvisory:
      'At 25–32 weeks, most healthy puppies sleep comfortably overnight, though adolescent distraction outdoors still requires confirming elimination before free indoor access.'
  })
]);

  /* --- assets/engine/config/schedule-rules.js --- */
/**
 * @module config/schedule-rules
 * Central configuration for potty locations, scheduling buffers, rule provenance,
 * hydration safety, and veterinary medical disclaimers.
 */
const VALID_POTTY_LOCATIONS = Object.freeze(['outdoor', 'indoor', 'both']);
const VALIDATION_LIMITS = Object.freeze({
  minAgeWeeks: 8,
  maxAgeWeeks: 32,
  minActiveDayMinutes: 360,   // At least 6 hours between wakeUpTime and bedtime
  maxActiveDayMinutes: 1140,  // At most 19 hours active window
  minMealsPerDay: 1,
  maxMealsPerDay: 6,
  minMealSpacingMinutes: 90   // Meals closer than 90 minutes disrupt digestive rhythm
});
const SCHEDULING_CONSTANTS = Object.freeze({
  mealDurationMinutes: 15,
  pottyDurationMinutes: 10,
  preBedtimeLeadMinutes: 10,        // Final potty trip 10 mins before bedtime
  minGapBeforeMealForNapMinutes: 20, // Wake puppy slightly before next meal if needed
  preBedtimeWindDownMinutes: 30     // Avoid starting vigorous play/naps right before bedtime
});

/**
 * Location-specific instructions aligned with substrate-preference principles
 * (Merck Veterinary Manual & AKC).
 */
const POTTY_LOCATION_COPY = Object.freeze({
  outdoor: Object.freeze({
    primaryAction:
      'Take your puppy on leash directly to the same quiet outdoor relief spot and reward within 3 seconds of finishing.',
    interimAction:
      'Walk or carry your puppy straight to their designated outdoor bathroom spot; stand calmly for up to 5 minutes and reward on the grass.',
    bedtimeAction:
      'Calm, low-interaction leashed trip to the outdoor relief spot right before settling into the sleeping crate.'
  }),
  indoor: Object.freeze({
    primaryAction:
      'Guide your puppy calmly to their designated indoor pad or real-grass tray station and reward immediately on the target surface.',
    interimAction:
      'Lead your puppy to the indoor potty station to reinforce consistent pad/turf targeting; reward the instant they finish.',
    bedtimeAction:
      'Quiet final visit to the indoor relief station before closing the crate or playpen for overnight sleep.'
  }),
  both: Object.freeze({
    primaryAction:
      'Prioritize a leashed trip to the outdoor relief spot when accessible, or use your consistent indoor grass/pad station during weather or transit delays.',
    interimAction:
      'Use your designated indoor relief station (or quick outdoor spot) to prevent mid-day holding stress; reward within 3 seconds.',
    bedtimeAction:
      'Calm final relief trip (outdoor spot preferred, or designated indoor station) right before overnight sleep.'
  })
});

/**
 * Explicit separation of Evidence-Based Rules, Reference Guidelines, and System Assumptions
 * (Required by Section 6 of specification).
 */
const RULE_PROVENANCE = Object.freeze({
  evidenceBased: Object.freeze([
    'Elimination urges in puppies are strongly triggered by waking from sleep/naps, eating/drinking (postprandial gastrocolic reflex, ~15–30 mins), active play, and pre-sleep transitions (AKC, VCA Animal Hospitals, Merck Veterinary Manual).',
    'Voluntary urethral and anal sphincter inhibition begins developing around 8 to 8.5 weeks of age and matures gradually over several months (Merck Veterinary Manual).',
    'Fresh water must remain freely available during the day; schedules must never force a puppy to hold waste or dehydrate a growing animal (VCA Animal Hospitals, Merck Veterinary Manual).',
    'Positive reinforcement must be delivered immediately at the elimination site rather than after returning indoors, and indoor accidents must never be punished (Merck Veterinary Manual, AKC, VCA).'
  ]),
  referenceGuidelines: Object.freeze([
    'Daytime awake potty windows (e.g., 45–60 mins at 8–10 weeks, 60–90 mins at 10–12 weeks, 90–120 mins at 13–16 weeks) are proactive management targets, NOT rigid physiological hold-time guarantees or "months + 1 hour" promises.',
    'Young puppies require roughly 16–20 hours of total daily sleep depending on age (AKC, VCA), supported via structured daytime rest blocks.',
    'Toy and miniature breeds typically have faster metabolisms and smaller bladders than large breeds of the exact same age, often needing outdoor trips 15–20 minutes sooner.'
  ]),
  systemAssumptions: Object.freeze([
    'Age bracket boundary between 8–10 weeks and 10–12 weeks treats [8, 10) weeks as "8_10_weeks" and [10, 12] weeks as "10_12_weeks" for deterministic classification.',
    'All generated daytime schedule events are constrained strictly within [wakeUpTime, bedtime] on a single calendar day; overnight needs are surfaced as advisory notes rather than out-of-window events.',
    'Potty events within minPottySpacingMinutes (25–40 mins by age) without an intervening meal or nap transition are merged into the higher-priority trigger to avoid redundant back-to-back trips.',
    'Final pre-bedtime potty break defaults to 10 minutes prior to bedtime (clamped within active hours).'
  ])
});
const MEDICAL_ADVISORY =
  'Veterinary Advisory: Keep fresh, clean water freely available throughout the day and never force a puppy to hold their bladder. If your puppy shows straining, pain, blood in urine, frequent tiny droplets, diarrhea, lethargy, or sudden loss of prior bladder control, consult a licensed veterinarian promptly to rule out urinary tract infections (UTIs), cystitis, or parasites rather than adjusting this schedule.';
const DEFAULT_DISCLAIMER =
  'This is a general reference puppy house-training schedule based on developmental guidelines, not a physiological guarantee or veterinary advice. Every puppy matures at a different pace depending on breed size, hydration, activity, and health—adjust trip frequency whenever your puppy shows restlessness, sniffing, or circling cues.';

  /* --- assets/engine/core/validator.js --- */
/**
 * @module core/validator
 * Pure, non-mutating input validator for Puppy Potty Schedule Engine V1.
 * Validates structure, types, 24h time strings, chronological ordering,
 * meal counts, duplicate/overlapping feeding times, and active-day boundaries.
 */


const REQUIRED_FIELDS = Object.freeze([
  'puppyAgeWeeks',
  'wakeUpTime',
  'bedtime',
  'pottyLocation',
  'mealsPerDay',
  'feedingTimes'
]);

/**
 * Validates raw schedule input without mutating or silently repairing invalid values.
 *
 * @param {unknown} input
 * @returns {{
 *   valid: boolean,
 *   errors: Array<{ code: string, field: string, message: string }>,
 *   parsed: null | {
 *     puppyAgeWeeks: number,
 *     wakeUpTime: string,
 *     bedtime: string,
 *     wakeUpMinutes: number,
 *     bedtimeMinutes: number,
 *     activeDayMinutes: number,
 *     pottyLocation: 'outdoor' | 'indoor' | 'both',
 *     mealsPerDay: number,
 *     feedingTimes: Array<string>,
 *     feedingMinutes: Array<number>
 *   }
 * }}
 */
function validateScheduleInput(input) {
  const errors = [];

  if (input === null || typeof input !== 'object' || Array.isArray(input)) {
    return {
      valid: false,
      errors: [
        {
          code: 'INVALID_INPUT_OBJECT',
          field: 'root',
          message: 'Input must be a non-null JSON object.'
        }
      ],
      parsed: null
    };
  }

  for (const field of REQUIRED_FIELDS) {
    if (!(field in input) || input[field] === undefined || input[field] === null) {
      errors.push({
        code: 'MISSING_REQUIRED_FIELD',
        field,
        message: `Required field "${field}" is missing.`
      });
    }
  }

  if (errors.length > 0) {
    return { valid: false, errors, parsed: null };
  }

  const {
    puppyAgeWeeks,
    wakeUpTime,
    bedtime,
    pottyLocation,
    mealsPerDay,
    feedingTimes
  } = input;

  // 1. Validate puppyAgeWeeks
  if (typeof puppyAgeWeeks !== 'number' || !Number.isFinite(puppyAgeWeeks)) {
    errors.push({
      code: 'INVALID_AGE_TYPE',
      field: 'puppyAgeWeeks',
      message: 'puppyAgeWeeks must be a finite number representing age in weeks.'
    });
  } else if (puppyAgeWeeks < VALIDATION_LIMITS.minAgeWeeks) {
    errors.push({
      code: 'AGE_BELOW_MINIMUM',
      field: 'puppyAgeWeeks',
      message: `puppyAgeWeeks must be at least ${VALIDATION_LIMITS.minAgeWeeks} weeks (received ${puppyAgeWeeks}). Puppies younger than 8 weeks have not yet developed voluntary sphincter control and require neonatal/veterinary guidance.`
    });
  } else if (puppyAgeWeeks > VALIDATION_LIMITS.maxAgeWeeks) {
    errors.push({
      code: 'AGE_ABOVE_MAXIMUM',
      field: 'puppyAgeWeeks',
      message: `puppyAgeWeeks must not exceed ${VALIDATION_LIMITS.maxAgeWeeks} weeks in V1 (received ${puppyAgeWeeks}).`
    });
  }

  // 2. Validate wakeUpTime & bedtime format and same-day chronological relationship
  const wakeValid = isValidTimeString(wakeUpTime);
  const bedValid = isValidTimeString(bedtime);

  if (!wakeValid) {
    errors.push({
      code: 'INVALID_TIME_FORMAT',
      field: 'wakeUpTime',
      message: `wakeUpTime must be a valid 24-hour "HH:MM" string such as "06:30" (received "${String(wakeUpTime)}").`
    });
  }

  if (!bedValid) {
    errors.push({
      code: 'INVALID_TIME_FORMAT',
      field: 'bedtime',
      message: `bedtime must be a valid 24-hour "HH:MM" string such as "21:30" (received "${String(bedtime)}").`
    });
  }

  let wakeUpMinutes = 0;
  let bedtimeMinutes = 0;

  if (wakeValid && bedValid) {
    wakeUpMinutes = parseTimeToMinutes(wakeUpTime);
    bedtimeMinutes = parseTimeToMinutes(bedtime);

    if (bedtimeMinutes <= wakeUpMinutes) {
      errors.push({
        code: 'BEDTIME_BEFORE_WAKEUP',
        field: 'bedtime',
        message: `bedtime ("${bedtime}") must be chronologically after wakeUpTime ("${wakeUpTime}") within the same day.`
      });
    } else {
      const activeSpan = bedtimeMinutes - wakeUpMinutes;
      if (activeSpan < VALIDATION_LIMITS.minActiveDayMinutes) {
        errors.push({
          code: 'ACTIVE_WINDOW_TOO_SHORT',
          field: 'bedtime',
          message: `Active daytime window between wakeUpTime and bedtime must be at least ${VALIDATION_LIMITS.minActiveDayMinutes / 60} hours.`
        });
      } else if (activeSpan > VALIDATION_LIMITS.maxActiveDayMinutes) {
        errors.push({
          code: 'ACTIVE_WINDOW_TOO_LONG',
          field: 'bedtime',
          message: `Active daytime window cannot exceed ${VALIDATION_LIMITS.maxActiveDayMinutes / 60} hours—young puppies require adequate overnight rest.`
        });
      }
    }
  }

  // 3. Validate pottyLocation
  if (typeof pottyLocation !== 'string' || !VALID_POTTY_LOCATIONS.includes(pottyLocation)) {
    errors.push({
      code: 'INVALID_POTTY_LOCATION',
      field: 'pottyLocation',
      message: `pottyLocation must be one of: ${VALID_POTTY_LOCATIONS.map((v) => `"${v}"`).join(', ')} (received "${String(pottyLocation)}").`
    });
  }

  // 4. Validate mealsPerDay
  const mealsCountValid =
    typeof mealsPerDay === 'number' &&
    Number.isInteger(mealsPerDay) &&
    mealsPerDay >= VALIDATION_LIMITS.minMealsPerDay &&
    mealsPerDay <= VALIDATION_LIMITS.maxMealsPerDay;

  if (typeof mealsPerDay !== 'number' || !Number.isInteger(mealsPerDay)) {
    errors.push({
      code: 'INVALID_MEALS_TYPE',
      field: 'mealsPerDay',
      message: 'mealsPerDay must be an integer.'
    });
  } else if (
    mealsPerDay < VALIDATION_LIMITS.minMealsPerDay ||
    mealsPerDay > VALIDATION_LIMITS.maxMealsPerDay
  ) {
    errors.push({
      code: 'INVALID_MEALS_RANGE',
      field: 'mealsPerDay',
      message: `mealsPerDay must be between ${VALIDATION_LIMITS.minMealsPerDay} and ${VALIDATION_LIMITS.maxMealsPerDay} (received ${mealsPerDay}).`
    });
  }

  // 5. Validate feedingTimes array, format, count match, duplicates, order, and active-day containment
  const feedingMinutes = [];

  if (!Array.isArray(feedingTimes)) {
    errors.push({
      code: 'INVALID_FEEDING_TIMES_TYPE',
      field: 'feedingTimes',
      message: 'feedingTimes must be an array of "HH:MM" time strings.'
    });
  } else {
    if (mealsCountValid && feedingTimes.length !== mealsPerDay) {
      errors.push({
        code: 'MEALS_COUNT_MISMATCH',
        field: 'feedingTimes',
        message: `feedingTimes length (${feedingTimes.length}) must match mealsPerDay (${mealsPerDay}).`
      });
    }

    const seenTimes = new Set();
    let allFeedingFormatsValid = true;

    for (let i = 0; i < feedingTimes.length; i += 1) {
      const t = feedingTimes[i];
      if (!isValidTimeString(t)) {
        allFeedingFormatsValid = false;
        errors.push({
          code: 'INVALID_FEEDING_TIME_FORMAT',
          field: `feedingTimes[${i}]`,
          message: `feedingTimes[${i}] must be a valid 24-hour "HH:MM" string (received "${String(t)}").`
        });
        continue;
      }

      if (seenTimes.has(t)) {
        errors.push({
          code: 'DUPLICATE_FEEDING_TIME',
          field: `feedingTimes[${i}]`,
          message: `Duplicate feeding time "${t}" is not allowed.`
        });
      }
      seenTimes.add(t);
      feedingMinutes.push(parseTimeToMinutes(t));
    }

    if (allFeedingFormatsValid && feedingMinutes.length > 0) {
      for (let i = 1; i < feedingMinutes.length; i += 1) {
        if (feedingMinutes[i] < feedingMinutes[i - 1]) {
          errors.push({
            code: 'UNSORTED_FEEDING_TIMES',
            field: 'feedingTimes',
            message: 'feedingTimes must be provided in chronological order from morning to evening.'
          });
          break;
        }
        if (
          feedingMinutes[i] > feedingMinutes[i - 1] &&
          feedingMinutes[i] - feedingMinutes[i - 1] < VALIDATION_LIMITS.minMealSpacingMinutes
        ) {
          errors.push({
            code: 'FEEDING_TIMES_TOO_CLOSE',
            field: `feedingTimes[${i}]`,
            message: `Meals "${feedingTimes[i - 1]}" and "${feedingTimes[i]}" are less than ${VALIDATION_LIMITS.minMealSpacingMinutes} minutes apart.`
          });
        }
      }

      if (wakeValid && bedValid && bedtimeMinutes > wakeUpMinutes) {
        for (let i = 0; i < feedingMinutes.length; i += 1) {
          if (feedingMinutes[i] < wakeUpMinutes || feedingMinutes[i] >= bedtimeMinutes) {
            errors.push({
              code: 'FEEDING_OUTSIDE_ACTIVE_HOURS',
              field: `feedingTimes[${i}]`,
              message: `Feeding time "${feedingTimes[i]}" must fall within active daytime hours (${wakeUpTime} to before ${bedtime}).`
            });
          }
        }
      }
    }
  }

  if (errors.length > 0) {
    return { valid: false, errors, parsed: null };
  }

  return {
    valid: true,
    errors: [],
    parsed: Object.freeze({
      puppyAgeWeeks,
      wakeUpTime,
      bedtime,
      wakeUpMinutes,
      bedtimeMinutes,
      activeDayMinutes: bedtimeMinutes - wakeUpMinutes,
      pottyLocation,
      mealsPerDay,
      feedingTimes: Object.freeze([...feedingTimes]),
      feedingMinutes: Object.freeze([...feedingMinutes])
    })
  };
}

  /* --- assets/engine/core/age-engine.js --- */
/**
 * @module core/age-engine
 * Classifies puppy age (8–32 weeks) into evidence-informed developmental brackets
 * and builds age-appropriate behavioral advisories without applying rigid
 * "months + 1 hour" hold-time formulas.
 */

/**
 * Resolves the developmental age bracket and reference rules for a validated puppy age.
 *
 * Brackets:
 * - [8, 10)   -> 8_10_weeks ("8–10 weeks")
 * - [10, 12]  -> 10_12_weeks ("10–12 weeks")
 * - [13, 16]  -> 13_16_weeks ("13–16 weeks")
 * * Note: fractional ages in (12, 13), (16, 17), (24, 25) map cleanly to the next developmental bracket.
 * - [17, 24]  -> 17_24_weeks ("17–24 weeks")
 * - [25, 32]  -> 25_32_weeks ("25–32 weeks")
 *
 * @param {number} puppyAgeWeeks
 * @returns {object}
 */
function resolveAgeProfile(puppyAgeWeeks) {
  if (
    typeof puppyAgeWeeks !== 'number' ||
    !Number.isFinite(puppyAgeWeeks) ||
    puppyAgeWeeks < MIN_SUPPORTED_AGE_WEEKS ||
    puppyAgeWeeks > MAX_SUPPORTED_AGE_WEEKS
  ) {
    throw new RangeError(
      `puppyAgeWeeks must be between ${MIN_SUPPORTED_AGE_WEEKS} and ${MAX_SUPPORTED_AGE_WEEKS} (received ${String(puppyAgeWeeks)}).`
    );
  }

  let matched = null;

  if (puppyAgeWeeks < 10) {
    matched = AGE_GROUPS[0];
  } else if (puppyAgeWeeks <= 12) {
    matched = AGE_GROUPS[1];
  } else if (puppyAgeWeeks <= 16) {
    matched = AGE_GROUPS[2];
  } else if (puppyAgeWeeks <= 24) {
    matched = AGE_GROUPS[3];
  } else {
    matched = AGE_GROUPS[4];
  }

  return Object.freeze({
    puppyAgeWeeks,
    groupId: matched.id,
    ageRangeLabel: matched.label,
    stageName: matched.stageName,
    daytimePottyRangeMinutes: matched.daytimePottyRangeMinutes,
    maxDaytimeGapMinutes: matched.maxDaytimeGapMinutes,
    postMealOffsetMinutes: matched.postMealOffsetMinutes,
    minPottySpacingMinutes: matched.minPottySpacingMinutes,
    playDurationMinutes: matched.playDurationMinutes,
    napDurationMinutes: matched.napDurationMinutes,
    recommendedSleepHoursPerDay: matched.recommendedSleepHoursPerDay,
    recommendedMealsRange: matched.recommendedMealsRange,
    needsPostPlayPotty: matched.needsPostPlayPotty,
    overnightAdvisory: matched.overnightAdvisory
  });
}

/**
 * Generates contextual developmental & feeding notes for a puppy profile.
 *
 * @param {object} ageProfile
 * @param {{ mealsPerDay: number, pottyLocation: string, bedtimeMinutes: number, feedingMinutes: ReadonlyArray<number> }} parsedInput
 * @returns {Array<string>}
 */
function buildProfileAdvisories(ageProfile, parsedInput) {
  const notes = [];

  notes.push(
    `Reference Interval (${ageProfile.ageRangeLabel}): Aim for proactive awake potty opportunities roughly every ${ageProfile.daytimePottyRangeMinutes.min}–${ageProfile.daytimePottyRangeMinutes.max} minutes, plus immediately after waking, meals, and active play. Treat this as a flexible reference guide rather than a guaranteed hold time.`
  );

  notes.push(ageProfile.overnightAdvisory);

  if (parsedInput.mealsPerDay < ageProfile.recommendedMealsRange.min) {
    notes.push(
      `Feeding Note: Veterinary guidelines (AKC / VCA) typically recommend ${ageProfile.recommendedMealsRange.min}–${ageProfile.recommendedMealsRange.max} smaller scheduled meals per day at ${ageProfile.ageRangeLabel} to support steady digestion and energy.`
    );
  }

  const lastMealMinutes = parsedInput.feedingMinutes[parsedInput.feedingMinutes.length - 1];
  if (parsedInput.bedtimeMinutes - lastMealMinutes < 120) {
    notes.push(
      'Evening Timing Note: Your final meal is scheduled within 2 hours of bedtime. Offering the final meal 2.5–3 hours before bedtime gives your puppy more time to digest and empty their bowels before overnight rest.'
    );
  }

  if (parsedInput.pottyLocation === 'indoor') {
    notes.push(
      'Indoor Surface Note: Keep indoor pads or real-grass trays in one consistent location away from sleeping bedding and food bowls, and keep soft bath mats picked up to reduce surface confusion.'
    );
  } else if (parsedInput.pottyLocation === 'both') {
    notes.push(
      'Hybrid (Outdoor + Indoor) Note: Using a real-grass balcony/indoor tray rather than quilted paper pads makes transitioning to outdoor grass significantly clearer for your puppy.'
    );
  }

  notes.push(
    'Hydration Safety: Keep fresh, clean water freely available throughout the day. Never restrict daytime water or force your puppy to hold waste.'
  );

  return notes;
}

  /* --- assets/engine/core/activity-engine.js --- */
/**
 * @module core/activity-engine
 * Pure activity scheduling engine for Puppy Potty Schedule Engine V1.
 * Creates realistic daily anchor events (Wake-Up, exact user-specified Meals,
 * structured Playtime, restorative Nap blocks, and Bedtime) without adding
 * unauthorized meals or creating overlapping activities.
 */



/**
 * Generates non-potty daily routine activities bounded strictly within [wakeUpMinutes, bedtimeMinutes].
 *
 * @param {{
 *   puppyAgeWeeks: number,
 *   wakeUpMinutes: number,
 *   bedtimeMinutes: number,
 *   mealsPerDay: number,
 *   feedingMinutes: ReadonlyArray<number>
 * }} parsedInput
 * @param {{
 *   groupId: string,
 *   ageRangeLabel: string,
 *   postMealOffsetMinutes: number,
 *   playDurationMinutes: number,
 *   napDurationMinutes: number,
 *   needsPostPlayPotty: boolean
 * }} ageProfile
 * @returns {{
 *   activities: Array<object>,
 *   activityNotes: Array<string>
 * }}
 */
function generateDailyActivities(parsedInput, ageProfile) {
  const {
    wakeUpMinutes,
    bedtimeMinutes,
    mealsPerDay,
    feedingMinutes
  } = parsedInput;

  const activities = [];
  const activityNotes = [];

  // 1. Morning Wake-Up Anchor (Mandatory)
  activities.push({
    timeMinutes: wakeUpMinutes,
    endMinutes: wakeUpMinutes + 5,
    type: 'wake_up',
    category: 'routine',
    title: 'Morning Wake-Up',
    description:
      'Open the crate or sleeping area calmly with leash or indoor station ready before excitement builds.',
    priority: 'high',
    requirement: 'mandatory',
    isMandatory: true,
    durationMinutes: 5,
    trigger: 'daily_anchor',
    ruleBasis: 'evidence_based'
  });

  // 2. User-Specified Meals ONLY (Mandatory — never adds extra meals)
  const scheduledMeals = [];
  for (let i = 0; i < mealsPerDay; i += 1) {
    const requestedMinutes = feedingMinutes[i];
    const mealTitle = getMealTitle(i, mealsPerDay);

    // Ensure Wake-Up (+5m) and Morning Potty (+5m) precede the very first meal if requested right at wakeUpTime
    const effectiveMinutes =
      i === 0 ? Math.max(requestedMinutes, wakeUpMinutes + 10) : requestedMinutes;

    if (effectiveMinutes !== requestedMinutes) {
      activityNotes.push(
        `Morning Sequence Adjustment: ${mealTitle} (${formatMinutesToTime(requestedMinutes)}) was placed at ${formatMinutesToTime(effectiveMinutes)} so Morning Wake-Up and the immediate Morning Potty Break happen before feeding.`
      );
    }

    const durationMinutes = Math.min(
      SCHEDULING_CONSTANTS.mealDurationMinutes,
      Math.max(5, bedtimeMinutes - 5 - effectiveMinutes)
    );

    const mealEvent = {
      timeMinutes: effectiveMinutes,
      endMinutes: effectiveMinutes + durationMinutes,
      originalRequestedMinutes: requestedMinutes,
      mealIndex: i,
      type: 'feeding',
      category: 'feeding',
      title: mealTitle,
      description:
        'Serve measured portion in a calm area, keep fresh drinking water freely available, and pick up uneaten food after 15–20 minutes.',
      priority: 'high',
      requirement: 'mandatory',
      isMandatory: true,
      durationMinutes,
      trigger: 'scheduled_meal',
      ruleBasis: 'evidence_based'
    };

    scheduledMeals.push(mealEvent);
    activities.push(mealEvent);
  }

  // Helper to append a realistic Play + optional Nap block inside a free window [winStart, winEnd]
  const schedulePlayAndNapInWindow = (winStart, winEnd, contextLabel, allowNap) => {
    const available = winEnd - winStart;
    if (available < 25) {
      return;
    }

    const playDuration = Math.min(
      ageProfile.playDurationMinutes,
      allowNap ? Math.max(15, available - 55) : available
    );
    const actualPlayDuration = Math.max(15, Math.min(playDuration, available));
    const playEnd = winStart + actualPlayDuration;

    activities.push({
      timeMinutes: winStart,
      endMinutes: playEnd,
      playContext: contextLabel,
      type: 'play',
      category: 'activity',
      title:
        contextLabel === 'evening'
          ? 'Evening Play & Calm Enrichment'
          : 'Supervised Play & Socialization',
      description:
        contextLabel === 'evening'
          ? 'Gentle interactive play, sniffing games, or chew enrichment to expend mental energy before winding down for bed.'
          : 'Short, age-appropriate play, gentle tug/fetch, or 3–5 minute positive cue training under full visual supervision.',
      priority: 'normal',
      requirement: 'suggested',
      isMandatory: false,
      durationMinutes: actualPlayDuration,
      trigger: 'activity_cycle',
      ruleBasis: 'reference_guideline'
    });

    if (!allowNap) {
      return;
    }

    // Leave 10 minutes after play so post-play relief and calm settling can happen before sleep
    const napStart = playEnd + 10;
    const maxNapRoom = winEnd - napStart;

    if (maxNapRoom >= 45) {
      const napDuration = Math.min(ageProfile.napDurationMinutes, maxNapRoom);
      activities.push({
        timeMinutes: napStart,
        endMinutes: napStart + napDuration,
        type: 'nap',
        category: 'rest',
        title: 'Structured Crate / Pen Nap',
        description:
          'Quiet, uninterrupted daytime rest in a crate or playpen—growing puppies need 15–20 hours of daily sleep to prevent overtired biting and accidents.',
        priority: 'normal',
        requirement: 'suggested',
        isMandatory: false,
        durationMinutes: napDuration,
        trigger: 'rest_cycle',
        ruleBasis: 'reference_guideline'
      });
    }
  };

  // 3A. Optional Early-Morning Segment (only when first meal is >= 2 hours after wakeUpTime)
  const firstMeal = scheduledMeals[0];
  const preBreakfastRawSpan = firstMeal.timeMinutes - wakeUpMinutes;
  if (preBreakfastRawSpan >= 120) {
    const preStart = wakeUpMinutes + 20;
    const preEnd = firstMeal.timeMinutes - SCHEDULING_CONSTANTS.minGapBeforeMealForNapMinutes;
    schedulePlayAndNapInWindow(preStart, preEnd, 'early_morning', preBreakfastRawSpan >= 165);
  }

  // 3B. Inter-Meal Segments (age-independent sub-slot count for deterministic age consistency)
  for (let i = 0; i < scheduledMeals.length - 1; i += 1) {
    const currentMeal = scheduledMeals[i];
    const nextMeal = scheduledMeals[i + 1];
    const rawMealToMealSpan = nextMeal.timeMinutes - currentMeal.timeMinutes;

    // Start play after meal + post-meal potty break (+15 min settling buffer)
    const freeStart = currentMeal.timeMinutes + ageProfile.postMealOffsetMinutes + 15;
    const freeEnd = nextMeal.timeMinutes - SCHEDULING_CONSTANTS.minGapBeforeMealForNapMinutes;

    if (freeEnd - freeStart < 30) {
      continue;
    }

    // If two meals are >= 7 hours (420 mins) apart (e.g., 2-meal schedule), split into 2 rest cycles
    const cycleCount = rawMealToMealSpan >= 420 ? 2 : 1;
    const sliceSpan = Math.floor((freeEnd - freeStart) / cycleCount);

    for (let c = 0; c < cycleCount; c += 1) {
      const subStart = freeStart + c * sliceSpan + (c > 0 ? 15 : 0);
      const subEnd = c === cycleCount - 1 ? freeEnd : freeStart + (c + 1) * sliceSpan;
      schedulePlayAndNapInWindow(subStart, subEnd, 'daytime', true);
    }
  }

  // 3C. Post-Final-Meal / Evening Segment
  const lastMeal = scheduledMeals[scheduledMeals.length - 1];
  const rawEveningSpan = bedtimeMinutes - lastMeal.timeMinutes;
  const eveningStart = lastMeal.timeMinutes + ageProfile.postMealOffsetMinutes + 15;
  const eveningEnd = bedtimeMinutes - SCHEDULING_CONSTANTS.preBedtimeWindDownMinutes;

  if (eveningEnd - eveningStart >= 25) {
    if (rawEveningSpan >= 360) {
      // Very early final meal (6+ hours before bedtime): 1 afternoon rest cycle + 1 evening play session
      const midPoint = eveningStart + Math.floor((eveningEnd - eveningStart) * 0.62);
      schedulePlayAndNapInWindow(eveningStart, midPoint, 'daytime', true);
      schedulePlayAndNapInWindow(midPoint + 15, eveningEnd, 'evening', false);
    } else if (rawEveningSpan >= 270) {
      // Early dinner (4.5–6 hours before bed): allow an early-evening catnap ending well before bedtime
      const cappedEveningEnd = bedtimeMinutes - 60;
      schedulePlayAndNapInWindow(eveningStart, cappedEveningEnd, 'evening', true);
    } else {
      // Standard evening window: supervised play & calm enrichment without a late nap right before bed
      schedulePlayAndNapInWindow(eveningStart, eveningEnd, 'evening', false);
    }
  }

  // 4. Bedtime Anchor (Mandatory)
  activities.push({
    timeMinutes: bedtimeMinutes,
    endMinutes: bedtimeMinutes,
    type: 'bedtime',
    category: 'rest',
    title: 'Bedtime & Overnight Rest',
    description:
      'Settle your puppy into a quiet crate or sleeping area right after their final pre-bedtime potty break.',
    priority: 'high',
    requirement: 'mandatory',
    isMandatory: true,
    durationMinutes: 0,
    trigger: 'daily_anchor',
    ruleBasis: 'evidence_based'
  });

  return {
    activities,
    activityNotes
  };
}

  /* --- assets/engine/core/potty-engine.js --- */
/**
 * @module core/potty-engine
 * Pure biological & developmental potty-break engine for Puppy Potty Schedule Engine V1.
 *
 * Generates potty events from 6 distinct triggers:
 * 1. Post-wake (after morning wake-up)
 * 2. Post-meal (gastrocolic reflex after each scheduled meal)
 * 3. Post-nap (immediately upon waking from daytime naps)
 * 4. Post-play (after active play / excitement transitions)
 * 5. Pre-bedtime (final last-call relief trip before overnight rest)
 * 6. Age-guided supplemental checks (only across long awake stretches exceeding age reference ceiling)
 *
 * Explicitly avoids uniform day division, avoids waking sleeping puppies mid-nap,
 * prevents post-bedtime overflow, and deduplicates closely clustered trips when
 * no meal or nap transition occurred between them.
 */


/**
 * Subtracts a list of sleep/nap intervals from a single [start, end] range,
 * returning only the awake sub-intervals.
 *
 * @param {number} rangeStart
 * @param {number} rangeEnd
 * @param {Array<{ timeMinutes: number, endMinutes: number }>} naps
 * @returns {Array<{ start: number, end: number }>}
 */
function computeAwakeSubIntervals(rangeStart, rangeEnd, naps) {
  let segments = [{ start: rangeStart, end: rangeEnd }];

  for (const nap of naps) {
    const napStart = nap.timeMinutes;
    const napEnd = nap.endMinutes;
    const nextSegments = [];

    for (const seg of segments) {
      if (napEnd <= seg.start || napStart >= seg.end) {
        nextSegments.push(seg);
        continue;
      }
      if (napStart > seg.start) {
        nextSegments.push({ start: seg.start, end: napStart });
      }
      if (napEnd < seg.end) {
        nextSegments.push({ start: napEnd, end: seg.end });
      }
    }
    segments = nextSegments;
  }

  return segments.filter((s) => s.end > s.start);
}

/**
 * Checks whether a meal or nap completion occurs strictly between two timestamps,
 * giving a biological reason to keep two potty breaks even when relatively close.
 *
 * @param {number} timeA
 * @param {number} timeB
 * @param {Array<object>} meals
 * @param {Array<object>} naps
 * @returns {boolean}
 */
function hasBiologicalTransitionBetween(timeA, timeB, meals, naps) {
  const low = Math.min(timeA, timeB);
  const high = Math.max(timeA, timeB);

  const mealBetween = meals.some(
    (m) => m.timeMinutes >= low && m.timeMinutes < high
  );
  if (mealBetween) return true;

  const napWakeBetween = naps.some(
    (n) => n.endMinutes > low && n.endMinutes <= high && n.timeMinutes >= low
  );
  return napWakeBetween;
}

/**
 * Merges two proximate potty events, preserving the higher-priority event's timing
 * (and pinning pre-bedtime trips to right before bedtime).
 *
 * @param {object} earlier
 * @param {object} later
 * @returns {object}
 */
function mergeProximatePottyEvents(earlier, later) {
  if (later.trigger === 'pre_bedtime') {
    return {
      ...later,
      description: `${later.description} (Combined with nearby ${earlier.title.toLowerCase()} to avoid back-to-back trips right before bed.)`
    };
  }
  if (earlier.trigger === 'post_wake') {
    return earlier;
  }
  if (earlier.triggerRank <= later.triggerRank) {
    return earlier;
  }
  return later;
}

/**
 * Generates deduplicated, biologically grounded potty breaks for the day.
 *
 * @param {{
 *   wakeUpMinutes: number,
 *   bedtimeMinutes: number,
 *   pottyLocation: 'outdoor' | 'indoor' | 'both'
 * }} parsedInput
 * @param {{
 *   groupId: string,
 *   ageRangeLabel: string,
 *   daytimePottyRangeMinutes: { min: number, max: number },
 *   maxDaytimeGapMinutes: number,
 *   postMealOffsetMinutes: number,
 *   minPottySpacingMinutes: number,
 *   needsPostPlayPotty: boolean
 * }} ageProfile
 * @param {Array<object>} activities
 * @returns {{
 *   pottyEvents: Array<object>,
 *   pottyNotes: Array<string>
 * }}
 */
function generatePottyBreaks(parsedInput, ageProfile, activities) {
  const { wakeUpMinutes, bedtimeMinutes, pottyLocation } = parsedInput;
  const locationCopy = POTTY_LOCATION_COPY[pottyLocation];
  const pottyNotes = [];

  const meals = activities.filter((a) => a.type === 'feeding');
  const naps = activities.filter((a) => a.type === 'nap');
  const plays = activities.filter((a) => a.type === 'play');

  const preBedtimeMinutes = Math.max(
    wakeUpMinutes + 10,
    bedtimeMinutes - SCHEDULING_CONSTANTS.preBedtimeLeadMinutes
  );

  const candidates = [];

  // 1. Trigger: Post-Wake (Mandatory)
  const postWakeMinutes = Math.min(wakeUpMinutes + 5, bedtimeMinutes - 5);
  candidates.push({
    timeMinutes: postWakeMinutes,
    type: 'potty',
    category: 'potty',
    title: 'Morning Potty Break',
    description: `Immediately upon waking—puppies wake with a full bladder. ${locationCopy.primaryAction}`,
    priority: 'high',
    requirement: 'mandatory',
    isMandatory: true,
    durationMinutes: SCHEDULING_CONSTANTS.pottyDurationMinutes,
    trigger: 'post_wake',
    triggerRank: 1,
    ruleBasis: 'evidence_based'
  });

  // 2. Trigger: Post-Meal (Mandatory — Gastrocolic Reflex)
  let lateMealMergedIntoPreBed = null;
  for (const meal of meals) {
    const rawPostMeal = meal.timeMinutes + ageProfile.postMealOffsetMinutes;

    if (rawPostMeal >= bedtimeMinutes - 5) {
      lateMealMergedIntoPreBed = meal;
      pottyNotes.push(
        `Late Meal Adjustment: Because ${meal.title} (${formatMinutesToTime(meal.timeMinutes)}) is very close to bedtime (${formatMinutesToTime(bedtimeMinutes)}), its post-meal potty trip was merged into the Final Pre-Bedtime Potty Break so no event exceeds bedtime.`
      );
      continue;
    }

    candidates.push({
      timeMinutes: rawPostMeal,
      mealStartMinutes: meal.timeMinutes,
      type: 'potty',
      category: 'potty',
      title: `Post-Meal Potty Break (${meal.title})`,
      description: `Scheduled ${ageProfile.postMealOffsetMinutes} minutes after ${meal.title.toLowerCase()} to catch the natural gastrocolic reflex. ${locationCopy.primaryAction}`,
      priority: 'high',
      requirement: 'mandatory',
      isMandatory: true,
      durationMinutes: SCHEDULING_CONSTANTS.pottyDurationMinutes,
      trigger: 'post_meal',
      triggerRank: 2,
      ruleBasis: 'evidence_based'
    });
  }

  // 3. Trigger: Post-Nap (Mandatory)
  for (const nap of naps) {
    if (nap.endMinutes >= bedtimeMinutes - 5) {
      continue;
    }

    // Avoid landing directly on top of an upcoming meal start
    let targetMinute = nap.endMinutes;
    const collidingMeal = meals.find(
      (m) => Math.abs(m.timeMinutes - targetMinute) < 5
    );
    if (collidingMeal) {
      targetMinute = Math.max(nap.timeMinutes + 30, collidingMeal.timeMinutes - 8);
    }

    candidates.push({
      timeMinutes: targetMinute,
      type: 'potty',
      category: 'potty',
      title: 'Post-Nap Potty Break',
      description: `Take your puppy straight to their relief spot the instant they wake from their nap. ${locationCopy.primaryAction}`,
      priority: 'high',
      requirement: 'mandatory',
      isMandatory: true,
      durationMinutes: SCHEDULING_CONSTANTS.pottyDurationMinutes,
      trigger: 'post_nap',
      triggerRank: 2,
      ruleBasis: 'evidence_based'
    });
  }

  // 4. Trigger: Post-Play (Evidence-based transition; frequency adapts by developmental bracket)
  for (const play of plays) {
    // Include post-play breaks for all young brackets (8–16w), and after evening/active sessions at 17–24w
    const includePostPlay =
      ageProfile.needsPostPlayPotty ||
      (ageProfile.groupId === '17_24_weeks' && play.playContext === 'evening');

    if (!includePostPlay) {
      continue;
    }

    if (play.endMinutes >= bedtimeMinutes - 8) {
      continue;
    }

    candidates.push({
      timeMinutes: play.endMinutes,
      type: 'potty',
      category: 'potty',
      title: 'Post-Play Potty Break',
      description: `Physical movement and excitement stimulate bladder urges—offer a quick relief trip right as play wraps up. ${locationCopy.interimAction}`,
      priority: ageProfile.needsPostPlayPotty ? 'high' : 'normal',
      requirement: 'suggested',
      isMandatory: false,
      durationMinutes: SCHEDULING_CONSTANTS.pottyDurationMinutes,
      trigger: 'post_play',
      triggerRank: 4,
      ruleBasis: 'evidence_based'
    });
  }

  // 5. Trigger: Pre-Bedtime (Mandatory Last Call)
  const finalPreBedMinutes = lateMealMergedIntoPreBed
    ? Math.min(
        bedtimeMinutes - 2,
        Math.max(lateMealMergedIntoPreBed.timeMinutes + 5, preBedtimeMinutes)
      )
    : preBedtimeMinutes;

  candidates.push({
    timeMinutes: finalPreBedMinutes,
    type: 'potty',
    category: 'potty',
    title: 'Final Pre-Bedtime Potty Break',
    description: lateMealMergedIntoPreBed
      ? `Combined post-dinner and final pre-bedtime relief trip before overnight sleep. ${locationCopy.bedtimeAction}`
      : locationCopy.bedtimeAction,
    priority: 'high',
    requirement: 'mandatory',
    isMandatory: true,
    durationMinutes: SCHEDULING_CONSTANTS.pottyDurationMinutes,
    trigger: 'pre_bedtime',
    triggerRank: 1,
    ruleBasis: 'evidence_based'
  });

  // Sort primary transition triggers chronologically (higher-priority rank wins ties)
  const sortedPrimary = [...candidates].sort((a, b) => {
    if (a.timeMinutes !== b.timeMinutes) {
      return a.timeMinutes - b.timeMinutes;
    }
    return a.triggerRank - b.triggerRank;
  });

  // Proximity deduplication pass on transition-driven potty events
  const deduplicatedPrimary = [];
  for (const current of sortedPrimary) {
    if (deduplicatedPrimary.length === 0) {
      deduplicatedPrimary.push(current);
      continue;
    }

    const previous = deduplicatedPrimary[deduplicatedPrimary.length - 1];
    const gap = current.timeMinutes - previous.timeMinutes;

    if (gap === 0) {
      deduplicatedPrimary[deduplicatedPrimary.length - 1] = mergeProximatePottyEvents(
        previous,
        current
      );
      continue;
    }

    if (
      gap < ageProfile.minPottySpacingMinutes &&
      !hasBiologicalTransitionBetween(previous.timeMinutes, current.timeMinutes, meals, naps)
    ) {
      deduplicatedPrimary[deduplicatedPrimary.length - 1] = mergeProximatePottyEvents(
        previous,
        current
      );
      continue;
    }

    deduplicatedPrimary.push(current);
  }

  // 6. Trigger: Age-Guided Supplemental Checks across long AWAKE stretches
  const supplemental = [];

  for (let i = 0; i < deduplicatedPrimary.length - 1; i += 1) {
    const prevPotty = deduplicatedPrimary[i];
    const nextPotty = deduplicatedPrimary[i + 1];

    const awakeSubIntervals = computeAwakeSubIntervals(
      prevPotty.timeMinutes,
      nextPotty.timeMinutes,
      naps
    );

    for (const seg of awakeSubIntervals) {
      const awakeSpan = seg.end - seg.start;
      if (awakeSpan <= ageProfile.maxDaytimeGapMinutes) {
        continue;
      }

      const neededCount = Math.ceil(awakeSpan / ageProfile.maxDaytimeGapMinutes) - 1;
      const step = awakeSpan / (neededCount + 1);
      let lastPlacedMinute = seg.start;

      for (let k = 1; k <= neededCount; k += 1) {
        const rawTarget = seg.start + step * k;
        const snappedToFive = Math.round(rawTarget / 5) * 5;
        let target =
          snappedToFive > lastPlacedMinute && snappedToFive < seg.end
            ? snappedToFive
            : Math.round(rawTarget);

        // If a meal occurs near the end of this awake stretch, keep pre-meal potty >= 10 mins before eating
        for (const meal of meals) {
          if (target >= meal.timeMinutes - 8 && target <= meal.timeMinutes + 12) {
            target = meal.timeMinutes - 10;
          }
        }

        // Respect minimum spacing and active-day bounds
        const minGap = Math.min(20, ageProfile.minPottySpacingMinutes);
        if (
          target - lastPlacedMinute < minGap ||
          seg.end - target < minGap ||
          target <= wakeUpMinutes ||
          target >= bedtimeMinutes - 5
        ) {
          continue;
        }

        // Never place inside a nap interval
        const insideNap = naps.some(
          (n) => target > n.timeMinutes && target < n.endMinutes
        );
        if (insideNap) {
          continue;
        }

        supplemental.push({
          timeMinutes: target,
          type: 'potty',
          category: 'potty',
          title: 'Age-Guided Potty Check',
          description: `Proactive awake relief check based on the ${ageProfile.ageRangeLabel} reference guideline (${ageProfile.daytimePottyRangeMinutes.min}–${ageProfile.daytimePottyRangeMinutes.max} min target). ${locationCopy.interimAction}`,
          priority: 'normal',
          requirement: 'suggested',
          isMandatory: false,
          durationMinutes: SCHEDULING_CONSTANTS.pottyDurationMinutes,
          trigger: 'age_interval',
          triggerRank: 5,
          ruleBasis: 'reference_guideline'
        });

        lastPlacedMinute = target;
      }
    }
  }

  const allPottyEvents = [...deduplicatedPrimary, ...supplemental].sort(
    (a, b) => a.timeMinutes - b.timeMinutes
  );

  return {
    pottyEvents: allPottyEvents,
    pottyNotes
  };
}

  /* --- assets/engine/core/schedule-generator.js --- */
/**
 * @module core/schedule-generator
 * Orchestrates validation, age classification, daily activity planning,
 * biological potty scheduling, chronological sorting, collision resolution,
 * and immutable JSON Output Schema construction.
 */
const ENGINE_VERSION = '1.0.0';

/**
 * Generates a complete, UI-independent daily puppy potty & routine schedule from raw JSON input.
 * Pure function: never mutates caller input, touches zero DOM/global state, and requires zero network calls.
 *
 * @param {unknown} rawInput
 * @returns {object} Frozen Output Schema object
 */
function generatePuppySchedule(rawInput) {
  const validation = validateScheduleInput(rawInput);

  if (!validation.valid || !validation.parsed) {
    return Object.freeze({
      success: false,
      engineVersion: ENGINE_VERSION,
      errors: Object.freeze(validation.errors.map((err) => Object.freeze({ ...err }))),
      puppyProfile: null,
      summary: null,
      schedule: Object.freeze([]),
      notes: Object.freeze([]),
      ruleClassification: RULE_PROVENANCE,
      medicalAdvisory: MEDICAL_ADVISORY,
      disclaimer: DEFAULT_DISCLAIMER
    });
  }

  const parsedInput = validation.parsed;
  const ageProfile = resolveAgeProfile(parsedInput.puppyAgeWeeks);

  // Generate non-potty routine activities & biological potty breaks
  const { activities, activityNotes } = generateDailyActivities(parsedInput, ageProfile);
  const { pottyEvents, pottyNotes } = generatePottyBreaks(
    parsedInput,
    ageProfile,
    activities
  );

  // Combine, sort chronologically, and resolve any exact-minute collisions within [wakeUpTime, bedtime]
  const combinedRaw = sortRawEvents([...activities, ...pottyEvents]);
  const { events: resolvedEvents, collisionNotes } = resolveTimelineCollisions(
    combinedRaw,
    parsedInput.wakeUpMinutes,
    parsedInput.bedtimeMinutes
  );

  // Format final public schedule items
  const schedule = Object.freeze(
    resolvedEvents.map((evt, idx) => {
      const time = formatMinutesToTime(evt.timeMinutes);
      const compactTime = time.replace(':', '');
      const seq = String(idx + 1).padStart(2, '0');

      return Object.freeze({
        id: `evt_${seq}_${evt.type}_${compactTime}`,
        time,
        type: evt.type,
        title: evt.title,
        description: evt.description,
        category: evt.category,
        priority: evt.priority,
        requirement: evt.requirement,
        isMandatory: Boolean(evt.isMandatory),
        durationMinutes: evt.durationMinutes,
        trigger: evt.trigger,
        ruleBasis: evt.ruleBasis
      });
    })
  );

  // Compute summary metrics
  const pottyItems = schedule.filter((item) => item.type === 'potty');
  const mandatoryPottyCount = pottyItems.filter((item) => item.isMandatory).length;
  const mandatoryEventsCount = schedule.filter((item) => item.isMandatory).length;

  const summary = Object.freeze({
    totalEvents: schedule.length,
    pottyBreaksCount: pottyItems.length,
    mandatoryPottyCount,
    suggestedPottyCount: pottyItems.length - mandatoryPottyCount,
    mealsCount: schedule.filter((item) => item.type === 'feeding').length,
    napSessionsCount: schedule.filter((item) => item.type === 'nap').length,
    playSessionsCount: schedule.filter((item) => item.type === 'play').length,
    mandatoryEventsCount,
    suggestedEventsCount: schedule.length - mandatoryEventsCount
  });

  const puppyProfile = Object.freeze({
    ageWeeks: parsedInput.puppyAgeWeeks,
    ageGroupId: ageProfile.groupId,
    ageRangeLabel: ageProfile.ageRangeLabel,
    developmentalStage: ageProfile.stageName,
    pottyLocation: parsedInput.pottyLocation,
    wakeUpTime: parsedInput.wakeUpTime,
    bedtime: parsedInput.bedtime,
    activeDayMinutes: parsedInput.activeDayMinutes,
    mealsPerDay: parsedInput.mealsPerDay,
    feedingTimes: parsedInput.feedingTimes,
    referencePottyWindowMinutes: ageProfile.daytimePottyRangeMinutes,
    recommendedDailySleepHours: ageProfile.recommendedSleepHoursPerDay
  });

  const profileAdvisories = buildProfileAdvisories(ageProfile, parsedInput);
  const notes = Object.freeze([
    ...activityNotes,
    ...pottyNotes,
    ...collisionNotes,
    ...profileAdvisories
  ]);

  return Object.freeze({
    success: true,
    engineVersion: ENGINE_VERSION,
    errors: Object.freeze([]),
    puppyProfile,
    summary,
    schedule,
    notes,
    ruleClassification: RULE_PROVENANCE,
    medicalAdvisory: MEDICAL_ADVISORY,
    disclaimer: DEFAULT_DISCLAIMER
  });
}

  /* --- assets/engine/utils/period-utils.js --- */
/**
 * @module utils/period-utils
 * Pure, UI-independent utilities for:
 * 1. Grouping daily schedule events into 3 time-of-day periods (Morning, Afternoon, Evening)
 * 2. Building a synchronized Compact/Basic 3-period summary for homepage widgets
 * 3. Deriving deterministic default feeding times from (wakeUpTime, bedtime, mealsPerDay)
 * 4. Serializing & parsing URL query strings for lossless Basic <-> Deep-Dive synchronization
 */
const DAY_PERIODS = Object.freeze([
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
function groupScheduleByPeriod(scheduleEvents) {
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
function buildCompactPeriodPreview(scheduleResult) {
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
function deriveDefaultFeedingTimes(wakeUpTime, bedtime, mealsPerDay) {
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
function serializeScheduleQuery(input) {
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
function parseScheduleQuery(queryString) {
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

  /* --- assets/js/ppsg-widget-src.js --- */
/**
 * Puppy Potty Schedule Generator — Multi-Instance WordPress Frontend Controller
 * Supports shortcode modes:
 * - mode="compact" : Beginner-friendly Homepage 3-period overview
 * - mode="full"    : In-post Deep-Dive 3-period planner (Morning open, Afternoon/Evening collapsible)
 * - mode="page"    : Full-width 2-column printable planner (All 3 periods open)
 */

const STORAGE_KEY = 'ppt_schedule_state_v1';

const DEFAULT_INPUT = Object.freeze({
  puppyAgeWeeks: 10,
  wakeUpTime: '06:30',
  bedtime: '21:30',
  pottyLocation: 'outdoor',
  mealsPerDay: 3,
  feedingTimes: ['07:00', '12:00', '18:00']
});

const LOCATION_LABELS = Object.freeze({
  outdoor: 'Outdoor grass/yard',
  indoor: 'Indoor pads / grass tray',
  both: 'Outdoor + Indoor pads'
});

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function formatAgeWithMonths(weeks) {
  const w = Number(weeks);
  if (!Number.isFinite(w)) return '';
  if (w <= 9) return `${w} weeks (~2 mos)`;
  if (w <= 11) return `${w} weeks (~2.5 mos)`;
  if (w <= 13) return `${w} weeks (~3 mos)`;
  if (w <= 15) return `${w} weeks (~3.5 mos)`;
  if (w <= 17) return `${w} weeks (~4 mos)`;
  if (w <= 19) return `${w} weeks (~4.5 mos)`;
  if (w <= 22) return `${w} weeks (~5 mos)`;
  if (w <= 24) return `${w} weeks (~5.5 mos)`;
  if (w <= 26) return `${w} weeks (~6 mos)`;
  if (w <= 29) return `${w} weeks (~6.5 mos)`;
  return `${w} weeks (~7.5 mos)`;
}

function formatClock12h(hhmm) {
  if (!/^\d{2}:\d{2}$/.test(hhmm)) return hhmm;
  const [hStr, mStr] = hhmm.split(':');
  const h = Number(hStr);
  const period = h >= 12 ? 'PM' : 'AM';
  const h12 = h % 12 === 0 ? 12 : h % 12;
  return `${h12}:${mStr} ${period}`;
}

function loadSharedState(defaultAgeOverride, configDefaults = {}) {
  const fromQuery = parseScheduleQuery(window.location.search);
  if (fromQuery && validateScheduleInput(fromQuery).valid) {
    saveSharedState(fromQuery);
    return fromQuery;
  }

  try {
    const raw = window.localStorage.getItem(STORAGE_KEY);
    if (raw) {
      const parsed = JSON.parse(raw);
      if (validateScheduleInput(parsed).valid) {
        return parsed;
      }
    }
  } catch {
    // Storage restricted
  }

  const baseAge =
    Number.isFinite(Number(defaultAgeOverride)) &&
    Number(defaultAgeOverride) >= 8 &&
    Number(defaultAgeOverride) <= 32
      ? Number(defaultAgeOverride)
      : DEFAULT_INPUT.puppyAgeWeeks;

  const base = {
    ...DEFAULT_INPUT,
    puppyAgeWeeks: baseAge,
    feedingTimes: [...DEFAULT_INPUT.feedingTimes]
  };

  // Form defaults configured in WP Admin → Puppy Schedule → Schedule Forms (data-default-* attributes).
  const timeRegex = /^([01]\d|2[0-3]):[0-5]\d$/;
  const defaults = configDefaults || {};
  if (timeRegex.test(defaults.defaultWake || '')) base.wakeUpTime = defaults.defaultWake;
  if (timeRegex.test(defaults.defaultBed || '')) base.bedtime = defaults.defaultBed;
  if (['outdoor', 'indoor', 'both'].includes(defaults.defaultLocation)) {
    base.pottyLocation = defaults.defaultLocation;
  }
  if ([2, 3, 4].includes(Number(defaults.defaultMeals))) base.mealsPerDay = Number(defaults.defaultMeals);

  if (
    base.wakeUpTime !== DEFAULT_INPUT.wakeUpTime ||
    base.bedtime !== DEFAULT_INPUT.bedtime ||
    base.mealsPerDay !== DEFAULT_INPUT.mealsPerDay
  ) {
    try {
      base.feedingTimes = deriveDefaultFeedingTimes(base.wakeUpTime, base.bedtime, base.mealsPerDay);
    } catch {
      // Keep the built-in feeding times.
    }
  }

  return base;
}

function saveSharedState(input) {
  if (!validateScheduleInput(input).valid) return;
  try {
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(input));
  } catch {
    // Storage restricted
  }
}

function appendQueryToUrl(baseUrl, queryString) {
  if (!baseUrl) return '';
  const [beforeHash, hashPart] = baseUrl.split('#');
  const sep = beforeHash.includes('?') ? '&' : '?';
  const hashSuffix = hashPart ? `#${hashPart}` : '';
  return `${beforeHash}${sep}${queryString}${hashSuffix}`;
}

function ensureSelectOption(selectEl, value, labelText) {
  if (!selectEl) return;
  const strVal = String(value);
  const exists = Array.from(selectEl.options).some((opt) => opt.value === strVal);
  if (!exists) {
    const opt = document.createElement('option');
    opt.value = strVal;
    opt.textContent = labelText;
    selectEl.appendChild(opt);
  }
  selectEl.value = strVal;
}

function printCleanSchedule(rootEl) {
  const clone = rootEl.cloneNode(true);
  clone.classList.add('ppsg-print-clone');
  clone.querySelectorAll('.ppsg-period').forEach((d) => {
    d.open = true;
  });
  document.body.appendChild(clone);
  document.body.classList.add('ppsg-is-printing');

  const cleanup = () => {
    document.body.classList.remove('ppsg-is-printing');
    if (clone.parentNode) clone.parentNode.removeChild(clone);
    window.removeEventListener('afterprint', cleanup);
  };

  window.addEventListener('afterprint', cleanup);
  window.print();
  setTimeout(cleanup, 1200);
}

/* ==========================================================================
   INITIALIZER A: COMPACT MODE ([puppy_potty_schedule mode="compact"])
   ========================================================================== */
function initCompactInstance(rootEl) {
  const ageSelect = rootEl.querySelector('[data-ppsg="age-select"]');
  const locSelect = rootEl.querySelector('[data-ppsg="loc-select"]');
  const mealsSelect = rootEl.querySelector('[data-ppsg="meals-select"]');
  const wakeSelect = rootEl.querySelector('[data-ppsg="wake-select"]');
  const bedSelect = rootEl.querySelector('[data-ppsg="bed-select"]');

  const titleEl = rootEl.querySelector('[data-ppsg="compact-title"]');
  const badgeEl = rootEl.querySelector('[data-ppsg="compact-badge"]');
  const calloutEl = rootEl.querySelector('[data-ppsg="compact-callout"]');
  const timelineEl = rootEl.querySelector('[data-ppsg="compact-timeline"]');
  const outputBox = rootEl.querySelector('[data-ppsg="compact-output"]');
  const statusEl = rootEl.querySelector('[data-ppsg="compact-status"]');
  const detailLink = rootEl.querySelector('[data-ppsg="detail-link"]');
  const printLink = rootEl.querySelector('[data-ppsg="print-link"]');

  const baseDetailUrl = rootEl.dataset.detailUrl || '';
  const basePrintUrl = rootEl.dataset.printUrl || '';
  let activeState = loadSharedState(rootEl.dataset.defaultAge, rootEl.dataset);
  let flashTimer = null;

  ensureSelectOption(ageSelect, activeState.puppyAgeWeeks, formatAgeWithMonths(activeState.puppyAgeWeeks));
  ensureSelectOption(locSelect, activeState.pottyLocation, activeState.pottyLocation);
  ensureSelectOption(mealsSelect, activeState.mealsPerDay, `${activeState.mealsPerDay} meals a day`);
  ensureSelectOption(wakeSelect, activeState.wakeUpTime, formatClock12h(activeState.wakeUpTime));
  ensureSelectOption(bedSelect, activeState.bedtime, formatClock12h(activeState.bedtime));

  function updateCompact(highlight = false, recomputeMeals = false) {
    const puppyAgeWeeks = Number(ageSelect.value);
    const pottyLocation = locSelect.value;
    const mealsPerDay = Number(mealsSelect.value);
    const wakeUpTime = wakeSelect.value;
    const bedtime = bedSelect.value;

    const feedingTimes =
      recomputeMeals || activeState.feedingTimes.length !== mealsPerDay
        ? deriveDefaultFeedingTimes(wakeUpTime, bedtime, mealsPerDay)
        : activeState.feedingTimes;

    const payload = {
      puppyAgeWeeks,
      wakeUpTime,
      bedtime,
      pottyLocation,
      mealsPerDay,
      feedingTimes
    };

    let result = generatePuppySchedule(payload);
    if (!result.success) {
      payload.feedingTimes = deriveDefaultFeedingTimes(wakeUpTime, bedtime, mealsPerDay);
      result = generatePuppySchedule(payload);
    }
    if (!result.success) {
      if (statusEl) statusEl.textContent = result.errors[0]?.message || 'Check wake-up and bedtime hours.';
      return;
    }

    activeState = payload;
    saveSharedState(payload);

    const preview = buildCompactPeriodPreview(result);
    const { puppyProfile, summary, periods } = preview;
    const qs = serializeScheduleQuery(payload);

    if (titleEl) titleEl.textContent = `${formatAgeWithMonths(puppyProfile.ageWeeks)} Core Rhythm`;
    if (badgeEl) badgeEl.textContent = `${summary.mandatoryPottyCount} Must-Do Trips`;
    if (calloutEl) {
      calloutEl.innerHTML =
        `<strong>When awake &amp; playing:</strong> Offer a quick potty check every <strong>${puppyProfile.referencePottyWindowMinutes.min}–${puppyProfile.referencePottyWindowMinutes.max} mins</strong> (never wake a sleeping puppy during daytime naps).`;
    }

    if (timelineEl) {
      timelineEl.innerHTML = `
        <div class="ppsg-compact-periods">
          ${periods
            .map(
              (p) => `
            <div class="ppsg-compact-group">
              <div class="ppsg-compact-group__head">
                <span class="ppsg-compact-group__title">${escapeHtml(p.fullTitle)}</span>
                <span class="ppsg-compact-group__meta">${p.pottyCount} potty checks</span>
              </div>
              <div class="ppsg-compact-rows">
                ${p.highlights
                  .map(
                    (evt) => `
                  <div class="ppsg-compact-row">
                    <span class="ppsg-compact-row__time">${escapeHtml(formatClock12h(evt.time))}</span>
                    <span class="ppsg-compact-row__title">${escapeHtml(evt.title)}</span>
                    <span class="ppsg-compact-row__tag">${evt.type === 'feeding' ? 'Meal' : 'Must-do'}</span>
                  </div>
                `
                  )
                  .join('')}
              </div>
            </div>
          `
            )
            .join('')}
        </div>
      `;
    }

    if (detailLink && baseDetailUrl) {
      detailLink.href = appendQueryToUrl(baseDetailUrl, qs);
    }
    if (printLink && basePrintUrl) {
      printLink.href = appendQueryToUrl(basePrintUrl, qs);
    }
    if (statusEl) {
      statusEl.textContent = `Updates automatically • Includes ${summary.mealsCount} meals & ${summary.napSessionsCount} daytime crate naps.`;
    }

    if (highlight && outputBox) {
      outputBox.classList.add('is-updated');
      if (flashTimer) clearTimeout(flashTimer);
      flashTimer = setTimeout(() => outputBox.classList.remove('is-updated'), 450);
    }
  }

  updateCompact(false, false);

  ageSelect?.addEventListener('change', () => updateCompact(true, false));
  locSelect?.addEventListener('change', () => updateCompact(true, false));
  mealsSelect?.addEventListener('change', () => updateCompact(true, true));
  wakeSelect?.addEventListener('change', () => updateCompact(true, true));
  bedSelect?.addEventListener('change', () => updateCompact(true, true));
}

/* ==========================================================================
   INITIALIZER B: FULL / PAGE MODE ([puppy_potty_schedule mode="full" | "page"])
   ========================================================================== */
function initFullInstance(rootEl) {
  const uid = rootEl.dataset.instanceId || '1';
  const mode = rootEl.dataset.mode || 'full';
  const isPostEmbed = mode !== 'page';
  const basePrintUrl = rootEl.dataset.printUrl || '';

  const ageRange = rootEl.querySelector('[data-ppsg="age-range"]');
  const ageBadge = rootEl.querySelector('[data-ppsg="age-badge"]');
  const wakeInput = rootEl.querySelector('[data-ppsg="wake-input"]');
  const bedInput = rootEl.querySelector('[data-ppsg="bed-input"]');
  const mealsSelect = rootEl.querySelector('[data-ppsg="meals-select"]');
  const mealsDrawer = rootEl.querySelector('[data-ppsg="meals-drawer"]');
  const mealsSummaryText = rootEl.querySelector('[data-ppsg="meals-summary"]');
  const mealsGrid = rootEl.querySelector('[data-ppsg="meals-grid"]');
  const errorBox = rootEl.querySelector('[data-ppsg="error-box"]');
  const errorList = rootEl.querySelector('[data-ppsg="error-list"]');

  const sheetTitle = rootEl.querySelector('[data-ppsg="sheet-title"]');
  const sheetMeta = rootEl.querySelector('[data-ppsg="sheet-meta"]');
  const copyBtn = rootEl.querySelector('[data-ppsg="copy-btn"]');
  const copyLabel = rootEl.querySelector('[data-ppsg="copy-label"]');
  const printBtn = rootEl.querySelector('[data-ppsg="print-btn"]');
  const standaloneLink = rootEl.querySelector('[data-ppsg="standalone-link"]');

  const pillarMustVal = rootEl.querySelector('[data-ppsg="pillar-must-val"]');
  const pillarMustDesc = rootEl.querySelector('[data-ppsg="pillar-must-desc"]');
  const pillarAwakeVal = rootEl.querySelector('[data-ppsg="pillar-awake-val"]');
  const pillarMealsVal = rootEl.querySelector('[data-ppsg="pillar-meals-val"]');

  const filterBtns = Array.from(rootEl.querySelectorAll('[data-ppsg-filter]'));
  const togglePeriodsBtn = rootEl.querySelector('[data-ppsg="toggle-periods"]');
  const periodsContainer = rootEl.querySelector('[data-ppsg="periods-container"]');
  const notesList = rootEl.querySelector('[data-ppsg="notes-list"]');
  const medicalBox = rootEl.querySelector('[data-ppsg="medical-box"]');
  const disclaimerEl = rootEl.querySelector('[data-ppsg="disclaimer"]');

  let currentResult = null;
  let activeFilter = 'key';
  let allPeriodsExpanded = !isPostEmbed;

  function isKeyMilestone(evt) {
    return evt.isMandatory || evt.type === 'nap';
  }

  function updateMealsSummaryLabel(times) {
    if (!mealsSummaryText || !Array.isArray(times)) return;
    mealsSummaryText.textContent = `Meals at ${times.map(formatClock12h).join(', ')}`;
  }

  function renderMealSlots(mealsCount, timesArray) {
    if (!mealsGrid) return;
    const wVal = wakeInput?.value || '06:30';
    const bVal = bedInput?.value || '21:30';
    const fallback = deriveDefaultFeedingTimes(wVal, bVal, mealsCount);
    const values =
      Array.isArray(timesArray) && timesArray.length === mealsCount ? timesArray : fallback;

    mealsGrid.innerHTML = values
      .map((val, idx) => {
        const label = getMealTitle(idx, mealsCount);
        const slotId = `ppsg_${uid}_meal_${idx}`;
        return `
          <div class="ppsg-meal-slot">
            <label for="${slotId}" class="ppsg-meal-slot__label">${escapeHtml(label)}</label>
            <input
              type="time"
              id="${slotId}"
              data-ppsg="meal-input"
              data-meal-index="${idx}"
              class="ppsg-input"
              value="${escapeHtml(val)}"
              required
            />
          </div>
        `;
      })
      .join('');

    updateMealsSummaryLabel(values);

    mealsGrid.querySelectorAll('[data-ppsg="meal-input"]').forEach((el) => {
      el.addEventListener('change', () => {
        const updated = Array.from(mealsGrid.querySelectorAll('[data-ppsg="meal-input"]')).map(
          (inp) => inp.value
        );
        updateMealsSummaryLabel(updated);
        runEngine();
      });
    });
  }

  function collectPayload() {
    const locChecked = rootEl.querySelector('input[type="radio"]:checked');
    const mealInputs = Array.from(rootEl.querySelectorAll('[data-ppsg="meal-input"]'));
    return {
      puppyAgeWeeks: Number(ageRange?.value),
      wakeUpTime: String(wakeInput?.value || '').trim(),
      bedtime: String(bedInput?.value || '').trim(),
      pottyLocation: locChecked ? locChecked.value : 'outdoor',
      mealsPerDay: Number(mealsSelect?.value),
      feedingTimes: mealInputs.map((el) => String(el.value || '').trim())
    };
  }

  function renderEventRow(evt) {
    const displayTime = formatClock12h(evt.time);
    const reqClass = evt.isMandatory ? 'is-mandatory' : 'is-suggested';

    let badgeHtml = '';
    if (evt.type === 'feeding') {
      badgeHtml = '<span class="ppsg-badge ppsg-badge--meal">Meal</span>';
    } else if (evt.type === 'nap') {
      badgeHtml = `<span class="ppsg-badge ppsg-badge--suggested">${evt.durationMinutes}m nap</span>`;
    } else if (evt.isMandatory) {
      badgeHtml = '<span class="ppsg-badge ppsg-badge--mandatory">Must-do</span>';
    } else if (evt.type === 'potty') {
      badgeHtml = '<span class="ppsg-badge ppsg-badge--suggested">If awake</span>';
    }

    return `
      <li class="ppsg-event ppsg-event--${escapeHtml(evt.type)} ${reqClass}">
        <div class="ppsg-event__time">${escapeHtml(displayTime)}</div>
        <div class="ppsg-event__rail" aria-hidden="true">
          <span class="ppsg-event__dot"></span>
        </div>
        <div class="ppsg-event__body">
          <div class="ppsg-event__head">
            <span class="ppsg-event__title">${escapeHtml(evt.title)}</span>
            ${badgeHtml}
          </div>
          <p class="ppsg-event__desc">${escapeHtml(evt.description)}</p>
        </div>
      </li>
    `;
  }

  function updateToggleText() {
    if (!togglePeriodsBtn) return;
    const detailsEls = Array.from(rootEl.querySelectorAll('.ppsg-period'));
    const everyOpen = detailsEls.length > 0 && detailsEls.every((d) => d.open);
    togglePeriodsBtn.textContent = everyOpen ? 'Collapse periods' : 'Expand all 3 periods';
  }

  function renderPeriods(result) {
    if (!periodsContainer || !result || !result.success) return;

    const filtered = result.schedule.filter((evt) =>
      activeFilter === 'key' ? isKeyMilestone(evt) : true
    );
    const groups = groupScheduleByPeriod(filtered).filter((g) => g.totalCount > 0);

    periodsContainer.innerHTML = groups
      .map((g, idx) => {
        const shouldOpen = allPeriodsExpanded || !isPostEmbed || idx === 0;
        const rangeText =
          g.startTime && g.endTime
            ? `${formatClock12h(g.startTime)} – ${formatClock12h(g.endTime)}`
            : g.windowHint;

        return `
          <details class="ppsg-period" ${shouldOpen ? 'open' : ''}>
            <summary class="ppsg-period__summary">
              <div class="ppsg-period__left">
                <span class="ppsg-period__title">${escapeHtml(g.fullTitle)}</span>
                <span class="ppsg-period__range">${escapeHtml(rangeText)}</span>
              </div>
              <div class="ppsg-period__right">
                <span class="ppsg-period__pill">${g.pottyCount} potty trips</span>
                <svg class="ppsg-period__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
              </div>
            </summary>
            <div class="ppsg-period__body">
              <ol class="ppsg-timeline">
                ${g.events.map(renderEventRow).join('')}
              </ol>
            </div>
          </details>
        `;
      })
      .join('');

    updateToggleText();
  }

  function runEngine() {
    rootEl.querySelectorAll('.has-error').forEach((el) => el.classList.remove('has-error'));
    const payload = collectPayload();
    const result = generatePuppySchedule(payload);

    if (!result.success) {
      if (errorBox && errorList) {
        errorList.innerHTML = result.errors
          .map((err) => `<li>${escapeHtml(err.message)}</li>`)
          .join('');
        errorBox.classList.add('is-visible');
      }
      for (const err of result.errors) {
        if (err.field === 'wakeUpTime') wakeInput?.classList.add('has-error');
        else if (err.field === 'bedtime') bedInput?.classList.add('has-error');
        else if (err.field.startsWith('feedingTimes[')) {
          if (mealsDrawer) mealsDrawer.open = true;
          const m = err.field.match(/\[(\d+)\]/);
          if (m) rootEl.querySelector(`[data-meal-index="${m[1]}"]`)?.classList.add('has-error');
        }
      }
      return;
    }

    errorBox?.classList.remove('is-visible');
    currentResult = result;
    saveSharedState(payload);
    updateMealsSummaryLabel(payload.feedingTimes);

    if (standaloneLink && basePrintUrl) {
      standaloneLink.href = appendQueryToUrl(basePrintUrl, serializeScheduleQuery(payload));
    }

    const { puppyProfile, summary, notes, medicalAdvisory, disclaimer } = result;

    if (sheetTitle) {
      sheetTitle.textContent = `Your ${formatAgeWithMonths(puppyProfile.ageWeeks)} Daily Plan`;
    }
    if (sheetMeta) {
      const locLabel = LOCATION_LABELS[puppyProfile.pottyLocation] || puppyProfile.pottyLocation;
      sheetMeta.textContent = `${formatClock12h(puppyProfile.wakeUpTime)} – ${formatClock12h(puppyProfile.bedtime)} • ${locLabel}`;
    }

    if (pillarMustVal) pillarMustVal.textContent = `${summary.mandatoryPottyCount} must-do trips`;
    if (pillarMustDesc) {
      pillarMustDesc.textContent = `After sleep & meals (+${summary.suggestedPottyCount} optional if awake)`;
    }
    if (pillarAwakeVal) {
      pillarAwakeVal.textContent = `Every ${puppyProfile.referencePottyWindowMinutes.min}–${puppyProfile.referencePottyWindowMinutes.max}m`;
    }
    if (pillarMealsVal) {
      pillarMealsVal.textContent = `${summary.mealsCount} meals • ${summary.napSessionsCount} naps`;
    }

    const keyCount = result.schedule.filter(isKeyMilestone).length;
    filterBtns.forEach((btn) => {
      if (btn.dataset.ppsgFilter === 'key') {
        btn.textContent = `Key routine (${keyCount})`;
      } else if (btn.dataset.ppsgFilter === 'all') {
        btn.textContent = `Include extra awake checks (${summary.totalEvents})`;
      }
    });

    renderPeriods(result);

    if (notesList) {
      notesList.innerHTML = notes.map((n) => `<li>${escapeHtml(n)}</li>`).join('');
    }
    if (medicalBox) medicalBox.textContent = medicalAdvisory;
    if (disclaimerEl) disclaimerEl.textContent = disclaimer;
  }

  // Hydrate initial state
  const initData = loadSharedState(rootEl.dataset.defaultAge, rootEl.dataset);
  if (ageRange) ageRange.value = String(Math.round(initData.puppyAgeWeeks));
  if (ageBadge) ageBadge.textContent = formatAgeWithMonths(initData.puppyAgeWeeks);
  if (wakeInput) wakeInput.value = initData.wakeUpTime;
  if (bedInput) bedInput.value = initData.bedtime;
  ensureSelectOption(mealsSelect, initData.mealsPerDay, `${initData.mealsPerDay} meals a day`);

  const locRadio = rootEl.querySelector(
    `input[type="radio"][value="${initData.pottyLocation}"]`
  );
  if (locRadio) locRadio.checked = true;

  renderMealSlots(initData.mealsPerDay, initData.feedingTimes);
  runEngine();

  // Listeners
  ageRange?.addEventListener('input', () => {
    if (ageBadge) ageBadge.textContent = formatAgeWithMonths(ageRange.value);
    runEngine();
  });

  const onHoursChanged = () => {
    const count = Number(mealsSelect?.value || 3);
    if (!mealsDrawer?.open) {
      renderMealSlots(
        count,
        deriveDefaultFeedingTimes(wakeInput?.value || '06:30', bedInput?.value || '21:30', count)
      );
    }
    runEngine();
  };

  wakeInput?.addEventListener('change', onHoursChanged);
  bedInput?.addEventListener('change', onHoursChanged);

  rootEl.querySelectorAll('input[type="radio"]').forEach((r) => {
    r.addEventListener('change', runEngine);
  });

  mealsSelect?.addEventListener('change', () => {
    const count = Number(mealsSelect.value);
    renderMealSlots(
      count,
      deriveDefaultFeedingTimes(wakeInput?.value || '06:30', bedInput?.value || '21:30', count)
    );
    runEngine();
  });

  filterBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      activeFilter = btn.dataset.ppsgFilter || 'key';
      filterBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
      if (currentResult) renderPeriods(currentResult);
    });
  });

  togglePeriodsBtn?.addEventListener('click', () => {
    const detailsEls = Array.from(rootEl.querySelectorAll('.ppsg-period'));
    const everyOpen = detailsEls.length > 0 && detailsEls.every((d) => d.open);
    allPeriodsExpanded = !everyOpen;
    detailsEls.forEach((d) => {
      d.open = allPeriodsExpanded;
    });
    updateToggleText();
  });

  periodsContainer?.addEventListener('toggle', updateToggleText, true);

  copyBtn?.addEventListener('click', async () => {
    if (!currentResult || !currentResult.success) return;
    const { puppyProfile, schedule, notes, disclaimer } = currentResult;
    const groups = groupScheduleByPeriod(schedule).filter((g) => g.totalCount > 0);
    const lines = [
      `PUPPY DAILY POTTY & FEEDING PLAN (${formatAgeWithMonths(puppyProfile.ageWeeks)})`,
      `Hours: ${formatClock12h(puppyProfile.wakeUpTime)} - ${formatClock12h(puppyProfile.bedtime)} | Setup: ${puppyProfile.pottyLocation}`,
      '========================================================================'
    ];
    for (const g of groups) {
      lines.push(`\n[ ${g.fullTitle.toUpperCase()} — ${g.pottyCount} potty trips ]`);
      for (const evt of g.events) {
        const t = formatClock12h(evt.time).padEnd(9, ' ');
        const tag = evt.isMandatory ? '[Must-do]' : '[If awake]';
        lines.push(`  ${t} ${tag.padEnd(11, ' ')} ${evt.title} — ${evt.description}`);
      }
    }
    lines.push('\nNotes:', ...notes.map((n) => `- ${n}`), '', disclaimer);

    try {
      await navigator.clipboard.writeText(lines.join('\n'));
      if (copyLabel) {
        copyLabel.textContent = 'Copied!';
        setTimeout(() => {
          copyLabel.textContent = 'Copy schedule';
        }, 2000);
      }
    } catch {
      // Clipboard fallback
    }
  });

  printBtn?.addEventListener('click', () => {
    printCleanSchedule(rootEl);
  });
}

function bootAllInstances() {
  // data-mode="checkpoints" is handled by ppsg-checkpoints.js.
  document.querySelectorAll('.ppsg-wp-root:not([data-ppsg-ready]):not([data-mode="checkpoints"])').forEach((rootEl) => {
    rootEl.setAttribute('data-ppsg-ready', '1');
    if (rootEl.dataset.mode === 'compact') {
      initCompactInstance(rootEl);
    } else {
      initFullInstance(rootEl);
    }
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', bootAllInstances);
} else {
  bootAllInstances();
}
})();
