/**
 * @module core/schedule-generator
 * Orchestrates validation, age classification, daily activity planning,
 * biological potty scheduling, chronological sorting, collision resolution,
 * and immutable JSON Output Schema construction.
 */

import {
  DEFAULT_DISCLAIMER,
  MEDICAL_ADVISORY,
  RULE_PROVENANCE
} from '../config/schedule-rules.js';
import { resolveTimelineCollisions, sortRawEvents } from '../utils/schedule-utils.js';
import { formatMinutesToTime } from '../utils/time-utils.js';
import { generateDailyActivities } from './activity-engine.js';
import { buildProfileAdvisories, resolveAgeProfile } from './age-engine.js';
import { generatePottyBreaks } from './potty-engine.js';
import { validateScheduleInput } from './validator.js';

export const ENGINE_VERSION = '1.0.0';

/**
 * Generates a complete, UI-independent daily puppy potty & routine schedule from raw JSON input.
 * Pure function: never mutates caller input, touches zero DOM/global state, and requires zero network calls.
 *
 * @param {unknown} rawInput
 * @returns {object} Frozen Output Schema object
 */
export function generatePuppySchedule(rawInput) {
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
