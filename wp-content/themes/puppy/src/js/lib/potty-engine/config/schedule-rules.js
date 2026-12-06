/**
 * @module config/schedule-rules
 * Central configuration for potty locations, scheduling buffers, rule provenance,
 * hydration safety, and veterinary medical disclaimers.
 */

export const VALID_POTTY_LOCATIONS = Object.freeze(['outdoor', 'indoor', 'both']);

export const VALIDATION_LIMITS = Object.freeze({
  minAgeWeeks: 8,
  maxAgeWeeks: 32,
  minActiveDayMinutes: 360,   // At least 6 hours between wakeUpTime and bedtime
  maxActiveDayMinutes: 1140,  // At most 19 hours active window
  minMealsPerDay: 1,
  maxMealsPerDay: 6,
  minMealSpacingMinutes: 90   // Meals closer than 90 minutes disrupt digestive rhythm
});

export const SCHEDULING_CONSTANTS = Object.freeze({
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
export const POTTY_LOCATION_COPY = Object.freeze({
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
export const RULE_PROVENANCE = Object.freeze({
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

export const MEDICAL_ADVISORY =
  'Veterinary Advisory: Keep fresh, clean water freely available throughout the day and never force a puppy to hold their bladder. If your puppy shows straining, pain, blood in urine, frequent tiny droplets, diarrhea, lethargy, or sudden loss of prior bladder control, consult a licensed veterinarian promptly to rule out urinary tract infections (UTIs), cystitis, or parasites rather than adjusting this schedule.';

export const DEFAULT_DISCLAIMER =
  'This is a general reference puppy house-training schedule based on developmental guidelines, not a physiological guarantee or veterinary advice. Every puppy matures at a different pace depending on breed size, hydration, activity, and health—adjust trip frequency whenever your puppy shows restlessness, sniffing, or circling cues.';
