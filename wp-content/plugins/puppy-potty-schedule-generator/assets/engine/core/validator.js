/**
 * @module core/validator
 * Pure, non-mutating input validator for Puppy Potty Schedule Engine V1.
 * Validates structure, types, 24h time strings, chronological ordering,
 * meal counts, duplicate/overlapping feeding times, and active-day boundaries.
 */

import { VALID_POTTY_LOCATIONS, VALIDATION_LIMITS } from '../config/schedule-rules.js';
import { isValidTimeString, parseTimeToMinutes } from '../utils/time-utils.js';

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
export function validateScheduleInput(input) {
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
