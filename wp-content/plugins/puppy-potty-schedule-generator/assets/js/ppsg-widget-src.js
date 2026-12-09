/**
 * Puppy Potty Schedule Generator — Multi-Instance WordPress Frontend Controller
 * Supports shortcode modes:
 * - mode="compact" : Beginner-friendly Homepage 3-period overview
 * - mode="full"    : In-post Deep-Dive 3-period planner (Morning open, Afternoon/Evening collapsible)
 * - mode="page"    : Full-width 2-column printable planner (All 3 periods open)
 */

import {
  buildCompactPeriodPreview,
  deriveDefaultFeedingTimes,
  generatePuppySchedule,
  getMealTitle,
  groupScheduleByPeriod,
  parseScheduleQuery,
  serializeScheduleQuery,
  validateScheduleInput
} from '../engine/index.js';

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
