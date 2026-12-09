/**
 * @module core/activity-engine
 * Pure activity scheduling engine for Puppy Potty Schedule Engine V1.
 * Creates realistic daily anchor events (Wake-Up, exact user-specified Meals,
 * structured Playtime, restorative Nap blocks, and Bedtime) without adding
 * unauthorized meals or creating overlapping activities.
 */

import { SCHEDULING_CONSTANTS } from '../config/schedule-rules.js';
import { getMealTitle } from '../utils/schedule-utils.js';
import { formatMinutesToTime } from '../utils/time-utils.js';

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
export function generateDailyActivities(parsedInput, ageProfile) {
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
