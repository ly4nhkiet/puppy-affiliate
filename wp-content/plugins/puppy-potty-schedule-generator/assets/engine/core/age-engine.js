/**
 * @module core/age-engine
 * Classifies puppy age (8–32 weeks) into evidence-informed developmental brackets
 * and builds age-appropriate behavioral advisories without applying rigid
 * "months + 1 hour" hold-time formulas.
 */

import {
  AGE_GROUPS,
  MAX_SUPPORTED_AGE_WEEKS,
  MIN_SUPPORTED_AGE_WEEKS
} from '../config/age-groups.js';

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
export function resolveAgeProfile(puppyAgeWeeks) {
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
export function buildProfileAdvisories(ageProfile, parsedInput) {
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
