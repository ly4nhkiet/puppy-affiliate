/**
 * Block puppy/schedule-planner — tính lịch trên frontend.
 *
 * Markup (blocks/schedule-planner/render.php):
 * <div data-schedule-planner data-location="outdoor" data-strings="{…}">
 *   <form data-schedule-form> select[data-schedule-age], select[data-schedule-meals],
 *         input[data-schedule-wake], input[data-schedule-bed], [data-schedule-errors] </form>
 *   [data-schedule-note] [data-schedule-title] [data-schedule-badge] [data-schedule-callout]
 *   <ol data-schedule-list> … </ol>
 * </div>
 *
 * Khi submit: lấy giá trị form → engine (src/js/lib/potty-engine) → lọc các mốc chính
 * (thức dậy, từng bữa ăn, sau giấc ngủ ngày, đi ngủ) → vẽ lại danh sách.
 * Chuỗi hiển thị lấy từ data-strings (PHP, dịch được qua text domain `puppy`).
 */
import {
	AGE_GROUPS,
	deriveDefaultFeedingTimes,
	generatePuppySchedule,
	resolveAgeProfile,
} from '../lib/potty-engine/index.js';

const ERROR_MESSAGES = {
	BEDTIME_BEFORE_WAKEUP: 'errorOrder',
	ACTIVE_WINDOW_TOO_SHORT: 'errorShort',
	ACTIVE_WINDOW_TOO_LONG: 'errorLong',
	INVALID_TIME_FORMAT: 'errorTime',
};

/** Thay %s / %1$s… trong chuỗi. */
function format( template, ...values ) {
	let index = 0;
	return String( template ).replace( /%(?:(\d+)\$)?s/g, ( _, position ) => {
		const value = position ? values[ Number( position ) - 1 ] : values[ index++ ];
		return value === undefined ? '' : String( value );
	} );
}

/** "07:30" → "07:30 AM" (giữ số 0 đầu như thiết kế). */
function formatClock( hhmm ) {
	const [ hours, minutes ] = hhmm.split( ':' ).map( Number );
	const suffix = hours >= 12 ? 'PM' : 'AM';
	const h12 = hours % 12 === 0 ? 12 : hours % 12;
	return `${ String( h12 ).padStart( 2, '0' ) }:${ String( minutes ).padStart( 2, '0' ) } ${ suffix }`;
}

/** "07:30" → "7:30 AM" (dùng trong câu). */
function formatClockShort( hhmm ) {
	return formatClock( hhmm ).replace( /^0/, '' );
}

/** Nhóm tuổi của engine → [tuần đầu, tuần cuối]. */
function ageRange( ageWeeks ) {
	const profile = resolveAgeProfile( ageWeeks );
	const group = AGE_GROUPS.find( ( item ) => item.id === profile.groupId );
	return [ group.minWeeks, group.maxWeeksExclusive ?? group.maxWeeksInclusive ];
}

/**
 * Lọc lịch đầy đủ của engine thành các mốc chính để hiển thị.
 *
 * @param {object} result   Kết quả generatePuppySchedule().
 * @param {object} strings  Chuỗi hiển thị.
 * @param {string} location outdoor | indoor | both.
 * @return {Array<{time: string, text: string, tag: string}>}
 */
export function buildCheckpoints( result, strings, location ) {
	const { schedule, puppyProfile } = result;
	const meals = schedule.filter( ( event ) => event.type === 'feeding' );
	const mealNames = meals.length === 4 ? strings.mealNames4 : strings.mealNames;
	const offset = resolveAgeProfile( puppyProfile.ageWeeks ).postMealOffsetMinutes;
	const rows = [];

	schedule.forEach( ( event ) => {
		if ( event.type === 'wake_up' ) {
			rows.push( { time: event.time, text: strings.wake[ location ], tag: strings.tagWake } );
		} else if ( event.type === 'feeding' ) {
			const index = meals.indexOf( event );
			// 2 bữa: bữa thứ hai là bữa tối.
			const name = meals.length === 2 && index === 1 ? mealNames[ mealNames.length - 1 ] : mealNames[ index ];
			rows.push( {
				time: event.time,
				text: format( strings.meal, name || format( strings.tagMeal, index + 1 ), strings.place[ location ], offset ),
				tag: format( strings.tagMeal, index + 1 ),
			} );
		} else if ( event.trigger === 'post_nap' ) {
			rows.push( { time: event.time, text: strings.nap[ location ], tag: strings.tagNap } );
		} else if ( event.trigger === 'pre_bedtime' ) {
			rows.push( { time: event.time, text: strings.bedtime, tag: strings.tagBedtime } );
		}
	} );

	return rows;
}

function renderRows( list, rows ) {
	list.replaceChildren(
		...rows.map( ( row ) => {
			const item = document.createElement( 'li' );
			item.className = 'schedule-planner__row';

			[
				[ 'schedule-planner__time', formatClock( row.time ) ],
				[ 'schedule-planner__text', row.text ],
				[ 'schedule-planner__tag', row.tag ],
			].forEach( ( [ className, text ] ) => {
				const span = document.createElement( 'span' );
				span.className = className;
				span.textContent = text;
				item.append( span );
			} );

			return item;
		} )
	);
}

function showErrors( box, fields, errors, strings ) {
	const invalid = new Set( errors.map( ( error ) => error.field ) );

	fields.wake.setAttribute( 'aria-invalid', String( invalid.has( 'wakeUpTime' ) ) );
	fields.bed.setAttribute( 'aria-invalid', String( invalid.has( 'bedtime' ) ) );

	// Lỗi về giờ dậy/giờ ngủ kéo theo lỗi giờ ăn → chỉ hiện lỗi gốc; không nhận ra lỗi nào thì hiện thông báo chung.
	const known = errors.map( ( error ) => strings[ ERROR_MESSAGES[ error.code ] ] ).filter( Boolean );
	const messages = known.length ? [ ...new Set( known ) ] : [ strings.errorGeneric ];

	const title = document.createElement( 'p' );
	title.className = 'form-error-box__title';
	title.textContent = strings.errorTitle;

	const list = document.createElement( 'ul' );
	list.className = 'form-error-box__list';
	messages.forEach( ( message ) => {
		const item = document.createElement( 'li' );
		item.textContent = message;
		list.append( item );
	} );

	box.replaceChildren( title, list );
	box.setAttribute( 'role', 'alert' );
	box.hidden = false;

	[ fields.wake, fields.bed ].forEach( ( field ) => {
		if ( field.getAttribute( 'aria-invalid' ) === 'true' ) {
			field.setAttribute( 'aria-describedby', box.id );
		} else {
			field.removeAttribute( 'aria-describedby' );
		}
	} );
}

function clearErrors( box, fields ) {
	box.hidden = true;
	box.removeAttribute( 'role' );
	box.replaceChildren();
	[ fields.wake, fields.bed ].forEach( ( field ) => {
		field.removeAttribute( 'aria-invalid' );
		field.removeAttribute( 'aria-describedby' );
	} );
}

function initPlanner( root ) {
	let strings;
	try {
		strings = JSON.parse( root.dataset.strings || '{}' );
	} catch {
		return;
	}

	const form = root.querySelector( '[data-schedule-form]' );
	const list = root.querySelector( '[data-schedule-list]' );
	const errorBox = root.querySelector( '[data-schedule-errors]' );
	const fields = {
		age: root.querySelector( '[data-schedule-age]' ),
		meals: root.querySelector( '[data-schedule-meals]' ),
		wake: root.querySelector( '[data-schedule-wake]' ),
		bed: root.querySelector( '[data-schedule-bed]' ),
	};

	if ( ! form || ! list || ! errorBox || Object.values( fields ).some( ( field ) => ! field ) ) {
		return;
	}

	const location = [ 'outdoor', 'indoor', 'both' ].includes( root.dataset.location ) ? root.dataset.location : 'outdoor';

	form.addEventListener( 'submit', ( event ) => {
		event.preventDefault();

		const wakeUpTime = fields.wake.value;
		const bedtime = fields.bed.value;
		const puppyAgeWeeks = Number( fields.age.value );
		const mealsPerDay = Number( fields.meals.value );

		const input = {
			puppyAgeWeeks,
			wakeUpTime,
			bedtime,
			pottyLocation: location,
			mealsPerDay,
			feedingTimes: [],
		};

		// Giờ ăn mặc định chỉ tính được khi 2 ô giờ hợp lệ và giờ ngủ sau giờ dậy.
		if ( /^\d{2}:\d{2}$/.test( wakeUpTime ) && /^\d{2}:\d{2}$/.test( bedtime ) && bedtime > wakeUpTime ) {
			try {
				input.feedingTimes = deriveDefaultFeedingTimes( wakeUpTime, bedtime, mealsPerDay );
			} catch {
				input.feedingTimes = [];
			}
		}

		const result = generatePuppySchedule( input );

		if ( ! result.success ) {
			showErrors( errorBox, fields, result.errors, strings );
			return;
		}

		clearErrors( errorBox, fields );
		renderRows( list, buildCheckpoints( result, strings, location ) );

		const [ minWeeks, maxWeeks ] = ageRange( puppyAgeWeeks );
		const { min, max } = result.puppyProfile.referencePottyWindowMinutes;
		const offset = resolveAgeProfile( puppyAgeWeeks ).postMealOffsetMinutes;

		const title = root.querySelector( '[data-schedule-title]' );
		const badge = root.querySelector( '[data-schedule-badge]' );
		const callout = root.querySelector( '[data-schedule-callout]' );
		const note = root.querySelector( '[data-schedule-note]' );

		if ( title && strings.resultUpdated ) {
			title.textContent = strings.resultUpdated;
		}
		if ( badge ) {
			badge.textContent = format( strings.badge, minWeeks, maxWeeks );
		}
		if ( callout ) {
			callout.textContent = format( strings.callout, min, max, offset );
		}
		if ( note ) {
			note.textContent = format( strings.note, puppyAgeWeeks, formatClockShort( wakeUpTime ), formatClockShort( bedtime ) );
		}
	} );
}

export function initSchedulePlanner() {
	document.querySelectorAll( '[data-schedule-planner]' ).forEach( initPlanner );
}
