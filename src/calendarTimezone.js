/**
 * Site timezone helpers for Hub calendar display (storage remains UTC).
 *
 * @package KennelFlow
 */

/**
 * IANA timezone from PHP (`kfCalendarSettings.site_timezone`).
 *
 * @return {string}
 */
export function getSiteTimezone() {
	const settings =
		typeof window !== 'undefined' && window.kfCalendarSettings
			? window.kfCalendarSettings
			: {};
	const tz =
		settings.site_timezone && 'string' === typeof settings.site_timezone
			? settings.site_timezone.trim()
			: '';
	return tz || 'UTC';
}

/**
 * Short label for toolbar / popovers (e.g. "EST" or "America/New_York").
 *
 * @return {string}
 */
export function getSiteTimezoneLabel() {
	const tz = getSiteTimezone();
	if ( 'UTC' === tz ) {
		return 'UTC';
	}
	try {
		const parts = new Intl.DateTimeFormat( undefined, {
			timeZone: tz,
			timeZoneName: 'short',
		} ).formatToParts( new Date() );
		const name = parts.find( ( p ) => 'timeZoneName' === p.type );
		if ( name && name.value ) {
			return name.value;
		}
	} catch ( e ) {
		void e;
	}
	return tz;
}

/**
 * Offset (ms) of `timeZone` at instant `date` (local − UTC).
 *
 * @param {Date} date
 * @param {string} timeZone
 * @return {number}
 */
function getTimeZoneOffsetMs( date, timeZone ) {
	const dtf = new Intl.DateTimeFormat( 'en-US', {
		timeZone,
		year: 'numeric',
		month: '2-digit',
		day: '2-digit',
		hour: '2-digit',
		minute: '2-digit',
		second: '2-digit',
		hourCycle: 'h23',
	} );
	const parts = dtf.formatToParts( date );
	const map = {};
	parts.forEach( ( p ) => {
		if ( 'literal' !== p.type ) {
			map[ p.type ] = p.value;
		}
	} );
	const asUtc = Date.UTC(
		Number( map.year ),
		Number( map.month ) - 1,
		Number( map.day ),
		Number( map.hour ),
		Number( map.minute ),
		Number( map.second )
	);
	return asUtc - date.getTime();
}

/**
 * Convert a site-local calendar day (Y-m-d) at 00:00:00 into a UTC Date.
 *
 * @param {string} ymd Y-m-d in site timezone.
 * @param {string} [timeZone] IANA zone; defaults to site timezone.
 * @return {Date}
 */
export function localYmdMidnightToUtcDate( ymd, timeZone ) {
	const tz = timeZone || getSiteTimezone();
	const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec( String( ymd || '' ).trim() );
	if ( ! m ) {
		return new Date( 0 );
	}
	const y = Number( m[ 1 ] );
	const mo = Number( m[ 2 ] );
	const d = Number( m[ 3 ] );
	let utcMs = Date.UTC( y, mo - 1, d, 0, 0, 0 );
	const offset1 = getTimeZoneOffsetMs( new Date( utcMs ), tz );
	utcMs = Date.UTC( y, mo - 1, d, 0, 0, 0 ) - offset1;
	const offset2 = getTimeZoneOffsetMs( new Date( utcMs ), tz );
	utcMs = Date.UTC( y, mo - 1, d, 0, 0, 0 ) - offset2;
	return new Date( utcMs );
}

/**
 * Current Mon–Sun week as Y-m-d strings in the site timezone.
 *
 * @return {{ start: string, end: string }}
 */
export function currentWeekRangeYmdInSiteTimezone() {
	const tz = getSiteTimezone();
	const now = new Date();
	let localYmd;
	try {
		localYmd = new Intl.DateTimeFormat( 'en-CA', {
			timeZone: tz,
			year: 'numeric',
			month: '2-digit',
			day: '2-digit',
		} ).format( now );
	} catch ( e ) {
		void e;
		localYmd = now.toISOString().slice( 0, 10 );
	}
	const noonUtc = localYmdMidnightToUtcDate( localYmd, tz );
	noonUtc.setUTCHours( noonUtc.getUTCHours() + 12 );
	const dowParts = new Intl.DateTimeFormat( 'en-US', {
		timeZone: tz,
		weekday: 'short',
	} ).formatToParts( noonUtc );
	const wd = ( dowParts.find( ( p ) => 'weekday' === p.type ) || {} ).value || 'Mon';
	const map = { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6, Sun: 7 };
	const n = map[ wd ] || 1;
	const monday = new Date( noonUtc.getTime() - ( n - 1 ) * 86400000 );
	const formatYmd = ( date ) =>
		new Intl.DateTimeFormat( 'en-CA', {
			timeZone: tz,
			year: 'numeric',
			month: '2-digit',
			day: '2-digit',
		} ).format( date );
	const start = formatYmd( monday );
	const sunday = new Date( monday.getTime() + 6 * 86400000 );
	const end = formatYmd( sunday );
	return { start, end };
}

/**
 * @param {string} mysqlUtc MySQL datetime UTC.
 * @param {Intl.DateTimeFormatOptions} [options]
 * @return {string}
 */
export function formatUtcMysqlInSiteTimezone( mysqlUtc, options = {} ) {
	if ( ! mysqlUtc || 'string' !== typeof mysqlUtc ) {
		return '—';
	}
	const t = mysqlUtc.includes( 'T' ) ? mysqlUtc : mysqlUtc.replace( ' ', 'T' );
	const d = new Date( t.endsWith( 'Z' ) ? t : `${ t }Z` );
	if ( Number.isNaN( d.getTime() ) ) {
		return '—';
	}
	const tz = getSiteTimezone();
	try {
		return d.toLocaleString( undefined, {
			...options,
			timeZone: tz,
		} );
	} catch ( e ) {
		void e;
		return d.toLocaleString( undefined, options );
	}
}
