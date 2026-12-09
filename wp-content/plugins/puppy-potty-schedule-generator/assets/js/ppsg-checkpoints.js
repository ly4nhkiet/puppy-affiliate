/**
 * Puppy Potty Schedule Generator — "checkpoints" layout controller (ES module).
 *
 * Markup: PPSG_Schedule_Plugin::render_checkpoints_markup()
 * <div class="ppsg-wp-root ppsg-cp-root" data-mode="checkpoints" data-location="outdoor" data-strings="{…}">
 *   <form data-ppsg-cp="form"> select[data-ppsg-cp="age"], select[data-ppsg-cp="meals"],
 *         input[data-ppsg-cp="wake"], input[data-ppsg-cp="bed"], [data-ppsg-cp="errors"] </form>
 *   [data-ppsg-cp="note"] [data-ppsg-cp="title"] [data-ppsg-cp="badge"] [data-ppsg-cp="callout"]
 *   <ol data-ppsg-cp="list"> … </ol>
 * </div>
 *
 * On submit: form values → engine (../engine) → keep the key checkpoints
 * (wake-up, every meal, after daytime naps, bedtime) → redraw the list.
 * Display strings come from data-strings (PHP, translatable).
 */
import {
	AGE_GROUPS,
	deriveDefaultFeedingTimes,
	generatePuppySchedule,
	resolveAgeProfile,
} from '../engine/index.js';

const ERROR_MESSAGES = {
	BEDTIME_BEFORE_WAKEUP: 'errorOrder',
	ACTIVE_WINDOW_TOO_SHORT: 'errorShort',
	ACTIVE_WINDOW_TOO_LONG: 'errorLong',
	INVALID_TIME_FORMAT: 'errorTime',
};

/** Replace %s / %1$s… placeholders. */
function format( template, ...values ) {
	let index = 0;
	return String( template ).replace( /%(?:(\d+)\$)?s/g, ( _, position ) => {
		const value = position ? values[ Number( position ) - 1 ] : values[ index++ ];
		return value === undefined ? '' : String( value );
	} );
}

/** "07:30" → "07:30 AM" (leading zero kept, as in the design). */
function formatClock( hhmm ) {
	const [ hours, minutes ] = hhmm.split( ':' ).map( Number );
	const suffix = hours >= 12 ? 'PM' : 'AM';
	const h12 = hours % 12 === 0 ? 12 : hours % 12;
	return `${ String( h12 ).padStart( 2, '0' ) }:${ String( minutes ).padStart( 2, '0' ) } ${ suffix }`;
}

/** "07:30" → "7:30 AM" (inside sentences). */
function formatClockShort( hhmm ) {
	return formatClock( hhmm ).replace( /^0/, '' );
}

/** Engine age group → [first week, last week]. */
function ageRange( ageWeeks ) {
	const profile = resolveAgeProfile( ageWeeks );
	const group = AGE_GROUPS.find( ( item ) => item.id === profile.groupId );
	return [ group.minWeeks, group.maxWeeksExclusive ?? group.maxWeeksInclusive ];
}

/**
 * Reduce the engine's full schedule to the key checkpoints.
 *
 * @param {object} result   generatePuppySchedule() result.
 * @param {object} strings  Display strings.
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
			// 2 meals: the second one is dinner.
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
			item.className = 'ppsg-cp__row';

			[
				[ 'ppsg-cp__time', formatClock( row.time ) ],
				[ 'ppsg-cp__text', row.text ],
				[ 'ppsg-cp__tag', row.tag ],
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

	// Wake/bed errors cascade into feeding-time errors → show root causes only; unknown → generic message.
	const known = errors.map( ( error ) => strings[ ERROR_MESSAGES[ error.code ] ] ).filter( Boolean );
	const messages = known.length ? [ ...new Set( known ) ] : [ strings.errorGeneric ];

	const title = document.createElement( 'div' );
	title.className = 'ppsg-error-box__title';
	title.textContent = strings.errorTitle;

	const list = document.createElement( 'ul' );
	list.className = 'ppsg-error-box__list';
	messages.forEach( ( message ) => {
		const item = document.createElement( 'li' );
		item.textContent = message;
		list.append( item );
	} );

	box.replaceChildren( title, list );
	box.setAttribute( 'role', 'alert' );
	box.classList.add( 'is-visible' );

	[ fields.wake, fields.bed ].forEach( ( field ) => {
		if ( field.getAttribute( 'aria-invalid' ) === 'true' ) {
			field.setAttribute( 'aria-describedby', box.id );
		} else {
			field.removeAttribute( 'aria-describedby' );
		}
	} );
}

function clearErrors( box, fields ) {
	box.classList.remove( 'is-visible' );
	box.removeAttribute( 'role' );
	box.replaceChildren();
	[ fields.wake, fields.bed ].forEach( ( field ) => {
		field.removeAttribute( 'aria-invalid' );
		field.removeAttribute( 'aria-describedby' );
	} );
}

function initCheckpoints( root ) {
	let strings;
	try {
		strings = JSON.parse( root.dataset.strings || '{}' );
	} catch {
		return;
	}

	const part = ( name ) => root.querySelector( `[data-ppsg-cp="${ name }"]` );
	const form = part( 'form' );
	const list = part( 'list' );
	const errorBox = part( 'errors' );
	const fields = {
		age: part( 'age' ),
		meals: part( 'meals' ),
		wake: part( 'wake' ),
		bed: part( 'bed' ),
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

		// Default feeding times only exist when both times are valid and bedtime is after wake-up.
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

		const title = part( 'title' );
		const badge = part( 'badge' );
		const callout = part( 'callout' );
		const note = part( 'note' );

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

function bootCheckpoints() {
	document.querySelectorAll( '.ppsg-wp-root[data-mode="checkpoints"]:not([data-ppsg-ready])' ).forEach( ( root ) => {
		root.setAttribute( 'data-ppsg-ready', '1' );
		initCheckpoints( root );
	} );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', bootCheckpoints );
} else {
	bootCheckpoints();
}
