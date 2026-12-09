/**
 * @module puppy-potty-engine
 * Public ES Module entry point for Puppy Potty Schedule Logic Engine V1.
 *
 * UI-independent, zero external dependencies, pure JavaScript ES Modules.
 * Ready for browser `<script type="module">`, bundlers, WordPress theme/plugin scripts, or Node.js.
 */

export {
  AGE_GROUPS,
  MAX_SUPPORTED_AGE_WEEKS,
  MIN_SUPPORTED_AGE_WEEKS
} from './config/age-groups.js';

export {
  DEFAULT_DISCLAIMER,
  MEDICAL_ADVISORY,
  POTTY_LOCATION_COPY,
  RULE_PROVENANCE,
  SCHEDULING_CONSTANTS,
  VALID_POTTY_LOCATIONS,
  VALIDATION_LIMITS
} from './config/schedule-rules.js';

export { validateScheduleInput } from './core/validator.js';
export { buildProfileAdvisories, resolveAgeProfile } from './core/age-engine.js';
export { generateDailyActivities } from './core/activity-engine.js';
export { generatePottyBreaks } from './core/potty-engine.js';
export { ENGINE_VERSION, generatePuppySchedule } from './core/schedule-generator.js';

export {
  clampMinutes,
  formatMinutesToTime,
  intervalsOverlap,
  isValidTimeString,
  parseTimeToMinutes
} from './utils/time-utils.js';

export {
  getMealTitle,
  resolveTimelineCollisions,
  sortRawEvents
} from './utils/schedule-utils.js';

export {
  DAY_PERIODS,
  buildCompactPeriodPreview,
  deriveDefaultFeedingTimes,
  groupScheduleByPeriod,
  parseScheduleQuery,
  serializeScheduleQuery
} from './utils/period-utils.js';

