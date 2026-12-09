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

import { POTTY_LOCATION_COPY, SCHEDULING_CONSTANTS } from '../config/schedule-rules.js';
import { formatMinutesToTime } from '../utils/time-utils.js';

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
export function generatePottyBreaks(parsedInput, ageProfile, activities) {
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
