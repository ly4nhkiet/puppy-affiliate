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

export const MIN_SUPPORTED_AGE_WEEKS = 8;
export const MAX_SUPPORTED_AGE_WEEKS = 32;

export const AGE_GROUPS = Object.freeze([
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
