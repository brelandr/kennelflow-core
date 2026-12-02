import React from 'react';
import { createPortal } from 'react-dom';
import { createRoot } from 'react-dom/client';

import './booking-wizard.css';

const BIO_PREVIEW_MAX = 100;

/**
 * Plain-text preview from sanitized HTML bio; truncate for card display.
 *
 * @param {string} html Bio HTML from API.
 * @return {{ preview: string, truncated: boolean, hasHtml: boolean }}
 */
function getClinicianBioPreview( html ) {
	if ( typeof html !== 'string' || ! html.trim() ) {
		return { preview: '', truncated: false, hasHtml: false };
	}
	const trimmed = html.trim();
	const hasHtml = /<[a-z][\s\S]*>/i.test( trimmed );
	let plain = '';
	if ( typeof document !== 'undefined' ) {
		const div = document.createElement( 'div' );
		div.innerHTML = trimmed;
		plain = ( div.textContent || div.innerText || '' )
			.replace( /\s+/g, ' ' )
			.trim();
	} else {
		plain = trimmed
			.replace( /<[^>]+>/g, ' ' )
			.replace( /\s+/g, ' ' )
			.trim();
	}
	if ( ! plain ) {
		return { preview: '', truncated: false, hasHtml };
	}
	const truncated = plain.length > BIO_PREVIEW_MAX;
	const preview = truncated
		? plain.slice( 0, BIO_PREVIEW_MAX ) + '…'
		: plain;
	return { preview, truncated, hasHtml };
}

function localToUtcMysql( localDatetimeValue ) {
	if ( ! localDatetimeValue ) {
		return null;
	}
	const d = new Date( localDatetimeValue );
	if ( isNaN( d.getTime() ) ) {
		return null;
	}
	return d.toISOString().slice( 0, 19 ).replace( 'T', ' ' );
}

const COMPLIANCE_MAX_BYTES = 5242880;

/**
 * Logged-out gate: login CTA + optional KennelFlow registration form.
 *
 * @param {object} props Props.
 * @return {JSX.Element}
 */
function LoggedOutBookingGate( { cfg, i18n, kfRest } ) {
	const [ firstName, setFirstName ] = React.useState( '' );
	const [ lastName, setLastName ] = React.useState( '' );
	const [ email, setEmail ] = React.useState( '' );
	const [ password, setPassword ] = React.useState( '' );
	const [ trap, setTrap ] = React.useState( '' );
	const [ regErr, setRegErr ] = React.useState( '' );
	const [ regOk, setRegOk ] = React.useState( '' );
	const [ regLoading, setRegLoading ] = React.useState( false );

	const submitRegister = async ( e ) => {
		e.preventDefault();
		setRegErr( '' );
		setRegOk( '' );
		if ( ! kfRest ) {
			setRegErr( 'Registration is not available on this site.' );
			return;
		}
		setRegLoading( true );
		try {
			const headers = {
				'Content-Type': 'application/json',
				Accept: 'application/json',
			};
			if ( cfg.nonce ) {
				headers[ 'X-WP-Nonce' ] = cfg.nonce;
			}
			const r = await fetch( kfRest + 'register', {
				method: 'POST',
				credentials: 'same-origin',
				headers,
				body: JSON.stringify( {
					first_name: firstName.trim(),
					last_name: lastName.trim(),
					email: email.trim(),
					password: password,
					kf_trap: trap,
				} ),
			} );
			const raw = await r.text();
			let data;
			try {
				data = JSON.parse( raw );
			} catch ( err ) {
				data = null;
			}
			if ( ! r.ok ) {
				const msg =
					( data && data.message ) ||
					( data && data.code ) ||
					raw ||
					'Registration failed (' + r.status + ').';
				setRegErr( msg );
				return;
			}
			if ( data && data.success ) {
				setRegOk(
					i18n.registerSuccess ||
						'Account created. Check your email and click the verification link. Then log in to book.'
				);
			}
		} catch ( err ) {
			setRegErr( err.message || String( err ) );
		} finally {
			setRegLoading( false );
		}
	};

	return (
		<div className="kennelflow-vet-bw">
			<div className="kennelflow-vet-bw-step kennelflow-vet-bw-logged-out">
				<h3>Book boarding</h3>
				<p>{ i18n.needLogin || 'Log in to continue.' }</p>
				<p>
					<a className="button button-primary" href={ cfg.loginUrl || '#' }>
						Log in
					</a>
				</p>
			</div>
			{ kfRest ? (
				<div className="kennelflow-vet-bw-step kennelflow-vet-bw-register">
					<h3>{ i18n.createAccount || 'Create an account' }</h3>
					<p className="kennelflow-vet-bw-muted">
						{ i18n.registerIntro ||
							'Create an account to book. We will email you a verification link.' }
					</p>
					{ regErr ? <p className="kennelflow-vet-bw-msg-error">{ regErr }</p> : null }
					{ regOk ? <p className="kennelflow-vet-bw-msg-ok">{ regOk }</p> : null }
					{ ! regOk ? (
						<form className="kennelflow-vet-bw-register-form" onSubmit={ submitRegister }>
							<div className="kennelflow-vet-bw-field kennelflow-vet-bw-honeypot" aria-hidden="true">
								<label htmlFor="kennelflow-vet-bw-trap">Leave blank</label>
								<input
									id="kennelflow-vet-bw-trap"
									type="text"
									name="kf_trap"
									value={ trap }
									onChange={ ( e ) => setTrap( e.target.value ) }
									tabIndex={ -1 }
									autoComplete="off"
								/>
							</div>
							<div className="kennelflow-vet-bw-field">
								<label htmlFor="kennelflow-vet-bw-reg-first">First name</label>
								<input
									id="kennelflow-vet-bw-reg-first"
									type="text"
									value={ firstName }
									onChange={ ( e ) => setFirstName( e.target.value ) }
									required
									autoComplete="given-name"
								/>
							</div>
							<div className="kennelflow-vet-bw-field">
								<label htmlFor="kennelflow-vet-bw-reg-last">Last name</label>
								<input
									id="kennelflow-vet-bw-reg-last"
									type="text"
									value={ lastName }
									onChange={ ( e ) => setLastName( e.target.value ) }
									required
									autoComplete="family-name"
								/>
							</div>
							<div className="kennelflow-vet-bw-field">
								<label htmlFor="kennelflow-vet-bw-reg-email">Email</label>
								<input
									id="kennelflow-vet-bw-reg-email"
									type="email"
									value={ email }
									onChange={ ( e ) => setEmail( e.target.value ) }
									required
									autoComplete="email"
								/>
							</div>
							<div className="kennelflow-vet-bw-field">
								<label htmlFor="kennelflow-vet-bw-reg-pass">Password</label>
								<input
									id="kennelflow-vet-bw-reg-pass"
									type="password"
									value={ password }
									onChange={ ( e ) => setPassword( e.target.value ) }
									required
									minLength={ 8 }
									autoComplete="new-password"
								/>
							</div>
							<p className="kennelflow-vet-bw-actions">
								<button type="submit" className="button button-secondary" disabled={ regLoading }>
									{ regLoading ? 'Creating…' : i18n.createAccount || 'Create an account' }
								</button>
							</p>
						</form>
					) : null }
				</div>
			) : null }
		</div>
	);
}

function BookingWizard() {
	const cfg = typeof window !== 'undefined' ? window.kennelflowVetBookingWizard || {} : {};
	const i18n = cfg.i18n || {};
	const kennelflowRestUrl = typeof cfg.kennelflowRestUrl === 'string' ? cfg.kennelflowRestUrl : '';
	const complianceUploadUrl = typeof cfg.complianceUploadUrl === 'string' ? cfg.complianceUploadUrl : '';
	const complianceUploadAvailable = !! cfg.complianceUploadAvailable;

	const allowProvider = !! cfg.allowOwnerClinicianSelection;

	const [ locations, setLocations ] = React.useState( [] );
	const [ locationKey, setLocationKey ] = React.useState( '' );
	const [ locationsReady, setLocationsReady ] = React.useState( false );

	const stepDefs = React.useMemo( () => {
		const base = allowProvider
			? [ 'location', 'pet', 'provider', 'dates', 'room', 'addons', 'done' ]
			: [ 'location', 'pet', 'dates', 'room', 'addons', 'done' ];
		if ( locationsReady && 1 === locations.length ) {
			return base.filter( ( s ) => 'location' !== s );
		}
		return base;
	}, [ allowProvider, locationsReady, locations.length ] );

	const stepLabels = {
		location: 'Location',
		pet: 'Pet',
		provider: 'Provider',
		dates: 'Dates',
		room: 'Room',
		addons: 'Add-ons',
		done: 'Done',
	};

	const [ stepIndex, setStepIndex ] = React.useState( 0 );
	const [ err, setErr ] = React.useState( '' );
	const [ ok, setOk ] = React.useState( '' );

	const [ startLocal, setStartLocal ] = React.useState( '' );
	const [ endLocal, setEndLocal ] = React.useState( '' );
	const [ startUtc, setStartUtc ] = React.useState( '' );
	const [ endUtc, setEndUtc ] = React.useState( '' );

	const [ availRooms, setAvailRooms ] = React.useState( [] );
	const [ roomId, setRoomId ] = React.useState( 0 );

	const [ pets, setPets ] = React.useState( [] );
	const [ petId, setPetId ] = React.useState( 0 );
	const [ newPetName, setNewPetName ] = React.useState( '' );
	const [ addPetLoading, setAddPetLoading ] = React.useState( false );
	const [ complianceVaccines, setComplianceVaccines ] = React.useState( [] );
	const [ complianceLoading, setComplianceLoading ] = React.useState( false );
	const [ complianceErr, setComplianceErr ] = React.useState( '' );
	const [ uploadingNorm, setUploadingNorm ] = React.useState( '' );
	const [ notes, setNotes ] = React.useState( '' );

	const [ boardingConfig, setBoardingConfig ] = React.useState( null );
	const [ boardingConfigErr, setBoardingConfigErr ] = React.useState( '' );
	const [ boardingQuote, setBoardingQuote ] = React.useState( null );
	const [ boardingQuoteLoading, setBoardingQuoteLoading ] = React.useState( false );
	const [ boardingQuoteErr, setBoardingQuoteErr ] = React.useState( '' );
	const [ petSize, setPetSize ] = React.useState( 'medium' );
	const [ petCount, setPetCount ] = React.useState( 1 );
	const [ emergencyDrop, setEmergencyDrop ] = React.useState( false );
	const [ extendedPickup, setExtendedPickup ] = React.useState( false );
	const [ kennelFood, setKennelFood ] = React.useState( false );
	const [ extraDayAfterExtended, setExtraDayAfterExtended ] = React.useState( false );
	const [ intakeEmergencyName, setIntakeEmergencyName ] = React.useState( '' );
	const [ intakeEmergencyPhone, setIntakeEmergencyPhone ] = React.useState( '' );
	const [ intakeSpecial, setIntakeSpecial ] = React.useState( '' );
	const [ interviewRequested, setInterviewRequested ] = React.useState( false );
	const [ checkoutUrl, setCheckoutUrl ] = React.useState( '' );

	const [ providers, setProviders ] = React.useState( [] );
	const [ providersLoading, setProvidersLoading ] = React.useState( false );
	const [ providersErr, setProvidersErr ] = React.useState( '' );
	/** 0 = no preference; >0 = WordPress user ID */
	const [ clinicianId, setClinicianId ] = React.useState( 0 );

	React.useEffect( () => {
		setClinicianId( 0 );
	}, [ locationKey ] );

	React.useEffect( () => {
		setBoardingConfig( null );
		setBoardingQuote( null );
		setBoardingConfigErr( '' );
		setEmergencyDrop( false );
		setExtendedPickup( false );
		setKennelFood( false );
		setExtraDayAfterExtended( false );
		setInterviewRequested( false );
		if ( ! cfg.isLoggedIn || ! locationKey ) {
			return;
		}
		let cancelled = false;
		async function loadBoarding() {
			setBoardingConfigErr( '' );
			try {
				const r = await fetch(
					cfg.restUrl + 'boarding/config?location_id=' + encodeURIComponent( locationKey ),
					{
						credentials: 'same-origin',
						headers: {
							Accept: 'application/json',
							'X-WP-Nonce': cfg.nonce,
						},
					}
				);
				if ( ! r.ok ) {
					throw new Error( 'boarding config ' + r.status );
				}
				const data = await r.json();
				if ( ! cancelled ) {
					setBoardingConfig( data );
				}
			} catch ( e ) {
				if ( ! cancelled ) {
					setBoardingConfigErr( e.message || String( e ) );
					setBoardingConfig( null );
				}
			}
		}
		loadBoarding();
		return () => {
			cancelled = true;
		};
	}, [ cfg.isLoggedIn, cfg.nonce, cfg.restUrl, locationKey ] );

	React.useEffect( () => {
		if ( ! boardingConfig || ! startUtc || ! endUtc || ! cfg.isLoggedIn ) {
			setBoardingQuote( null );
			return;
		}
		let cancelled = false;
		const t = window.setTimeout( async () => {
			setBoardingQuoteLoading( true );
			setBoardingQuoteErr( '' );
			try {
				const body = {
					location_id: parseInt( locationKey, 10 ),
					start: startUtc,
					end: endUtc,
					pet_size: petSize,
					pet_count: petCount,
					emergency_drop: emergencyDrop,
					extended_pickup: extendedPickup,
					kennel_food: kennelFood,
					extra_day_after_extended: extraDayAfterExtended,
				};
				const r = await fetch( cfg.restUrl + 'boarding/quote', {
					method: 'POST',
					credentials: 'same-origin',
					headers: {
						'Content-Type': 'application/json',
						Accept: 'application/json',
						'X-WP-Nonce': cfg.nonce,
					},
					body: JSON.stringify( body ),
				} );
				const raw = await r.text();
				let data;
				try {
					data = JSON.parse( raw );
				} catch ( e ) {
					data = null;
				}
				if ( ! r.ok ) {
					throw new Error( ( data && data.message ) || raw || 'quote ' + r.status );
				}
				if ( ! cancelled ) {
					setBoardingQuote( data );
				}
			} catch ( e ) {
				if ( ! cancelled ) {
					setBoardingQuoteErr( e.message || String( e ) );
					setBoardingQuote( null );
				}
			} finally {
				if ( ! cancelled ) {
					setBoardingQuoteLoading( false );
				}
			}
		}, 450 );
		return () => {
			cancelled = true;
			window.clearTimeout( t );
		};
	}, [
		boardingConfig,
		cfg.isLoggedIn,
		cfg.nonce,
		cfg.restUrl,
		emergencyDrop,
		endUtc,
		extendedPickup,
		extraDayAfterExtended,
		kennelFood,
		locationKey,
		petCount,
		petSize,
		startUtc,
	] );

	const [ bioModal, setBioModal ] = React.useState( null );

	const currentStep = stepDefs[ stepIndex ] || 'location';

	React.useEffect( () => {
		if ( ! bioModal ) {
			return undefined;
		}
		const onKey = ( e ) => {
			if ( 'Escape' === e.key ) {
				setBioModal( null );
			}
		};
		document.addEventListener( 'keydown', onKey );
		return () => document.removeEventListener( 'keydown', onKey );
	}, [ bioModal ] );

	React.useEffect( () => {
		let cancelled = false;
		async function loadLocs() {
			try {
				const r = await fetch( cfg.restUrl + 'locations', {
					credentials: 'same-origin',
					headers: { Accept: 'application/json' },
				} );
				if ( ! r.ok ) {
					throw new Error( 'locations ' + r.status );
				}
				const data = await r.json();
				if ( cancelled ) {
					return;
				}
				const list = Array.isArray( data ) ? data : [];
				setLocations( list );
				if ( 1 === list.length && null != list[ 0 ].id && '' !== String( list[ 0 ].id ) ) {
					setLocationKey( String( list[ 0 ].id ) );
				}
			} catch ( e ) {
				if ( ! cancelled ) {
					setErr( e.message || String( e ) );
				}
			} finally {
				if ( ! cancelled ) {
					setLocationsReady( true );
				}
			}
		}
		loadLocs();
		return () => {
			cancelled = true;
		};
	}, [ cfg.restUrl ] );

	const reloadPets = React.useCallback( async () => {
		if ( ! cfg.isLoggedIn ) {
			return [];
		}
		const r = await fetch( cfg.restUrl + 'me/pets', {
			credentials: 'same-origin',
			headers: {
				Accept: 'application/json',
				'X-WP-Nonce': cfg.nonce,
			},
		} );
		if ( ! r.ok ) {
			throw new Error( 'pets ' + r.status );
		}
		const data = await r.json();
		const list = data.pets || [];
		setPets( list );
		return list;
	}, [ cfg.isLoggedIn, cfg.nonce, cfg.restUrl ] );

	React.useEffect( () => {
		if ( ! cfg.isLoggedIn ) {
			return;
		}
		let cancelled = false;
		async function loadPets() {
			try {
				await reloadPets();
			} catch ( e ) {
				if ( ! cancelled ) {
					setErr( e.message || String( e ) );
				}
			}
		}
		loadPets();
		return () => {
			cancelled = true;
		};
	}, [ cfg.isLoggedIn, reloadPets ] );

	React.useEffect( () => {
		if ( ! petId || ! kennelflowRestUrl ) {
			setComplianceVaccines( [] );
			setComplianceErr( '' );
			return;
		}
		let cancelled = false;
		async function loadCompliance() {
			setComplianceLoading( true );
			setComplianceErr( '' );
			try {
				const r = await fetch(
					kennelflowRestUrl + 'me/pets/' + encodeURIComponent( String( petId ) ) + '/compliance-vaccines',
					{
						credentials: 'same-origin',
						headers: {
							Accept: 'application/json',
							'X-WP-Nonce': cfg.nonce,
						},
					}
				);
				if ( ! r.ok ) {
					const t = await r.text();
					throw new Error( t || 'compliance ' + r.status );
				}
				const data = await r.json();
				if ( ! cancelled ) {
					setComplianceVaccines( Array.isArray( data.vaccines ) ? data.vaccines : [] );
				}
			} catch ( e ) {
				if ( ! cancelled ) {
					setComplianceErr( e.message || String( e ) );
					setComplianceVaccines( [] );
				}
			} finally {
				if ( ! cancelled ) {
					setComplianceLoading( false );
				}
			}
		}
		loadCompliance();
		return () => {
			cancelled = true;
		};
	}, [ petId, kennelflowRestUrl, cfg.nonce ] );

	const submitAddPet = async ( e ) => {
		e.preventDefault();
		setErr( '' );
		const name = newPetName.trim();
		if ( ! kennelflowRestUrl || ! name ) {
			return;
		}
		setAddPetLoading( true );
		try {
			const r = await fetch( kennelflowRestUrl + 'me/pets', {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					Accept: 'application/json',
					'X-WP-Nonce': cfg.nonce,
				},
				body: JSON.stringify( { title: name } ),
			} );
			const raw = await r.text();
			let data;
			try {
				data = raw ? JSON.parse( raw ) : null;
			} catch {
				data = null;
			}
			if ( ! r.ok ) {
				setErr(
					( data && data.message ) ||
						raw ||
						'Could not add pet (' + r.status + ').'
				);
				return;
			}
			setNewPetName( '' );
			await reloadPets();
			if ( data && data.id ) {
				setPetId( data.id );
			}
		} catch ( err ) {
			setErr( err.message || String( err ) );
		} finally {
			setAddPetLoading( false );
		}
	};

	const uploadComplianceDoc = async ( row, fileInput ) => {
		if ( ! complianceUploadUrl || ! petId || ! row || ! fileInput ) {
			return;
		}
		const file = fileInput.files && fileInput.files[ 0 ];
		if ( ! file ) {
			return;
		}
		const mimeOk =
			file.type === 'application/pdf' ||
			file.type === 'image/png' ||
			file.type === 'image/jpeg';
		if ( ! mimeOk ) {
			setErr( 'Please choose a PDF, PNG, or JPEG file.' );
			fileInput.value = '';
			return;
		}
		if ( file.size < 1 || file.size > COMPLIANCE_MAX_BYTES ) {
			setErr( 'File must be 5 MB or smaller.' );
			fileInput.value = '';
			return;
		}
		const vaccineName = typeof row.label === 'string' ? row.label : '';
		if ( ! vaccineName ) {
			return;
		}
		const rowKey =
			typeof row.norm === 'string' && row.norm ? row.norm : vaccineName;
		setErr( '' );
		setUploadingNorm( rowKey );
		try {
			const fd = new FormData();
			fd.append( 'pet_id', String( petId ) );
			fd.append( 'vaccine_name', vaccineName );
			fd.append( 'file', file );
			const r = await fetch( complianceUploadUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'X-WP-Nonce': cfg.nonce,
				},
				body: fd,
			} );
			const body = await r.json().catch( () => ( {} ) );
			if ( ! r.ok ) {
				setErr(
					( body && body.message ) ||
						'Upload failed (' + r.status + ').'
				);
				return;
			}
			fileInput.value = '';
			const cr = await fetch(
				kennelflowRestUrl + 'me/pets/' + encodeURIComponent( String( petId ) ) + '/compliance-vaccines',
				{
					credentials: 'same-origin',
					headers: {
						Accept: 'application/json',
						'X-WP-Nonce': cfg.nonce,
					},
				}
			);
			if ( cr.ok ) {
				const d = await cr.json();
				setComplianceVaccines( Array.isArray( d.vaccines ) ? d.vaccines : [] );
			}
		} catch ( err ) {
			setErr( err.message || String( err ) );
		} finally {
			setUploadingNorm( '' );
		}
	};

	React.useEffect( () => {
		if ( ! allowProvider || ! cfg.kennelflowRestUrl ) {
			return;
		}
		if ( ! locationKey ) {
			setProviders( [] );
			setProvidersLoading( false );
			setProvidersErr( '' );
			return;
		}
		let cancelled = false;
		async function loadClinicians() {
			setProvidersLoading( true );
			setProvidersErr( '' );
			try {
				const url =
					cfg.kennelflowRestUrl +
					'public-clinicians?location_id=' +
					encodeURIComponent( locationKey );
				const r = await fetch( url, {
					credentials: 'same-origin',
					headers: { Accept: 'application/json' },
				} );
				if ( ! r.ok ) {
					const raw = await r.text();
					throw new Error( raw || 'clinicians ' + r.status );
				}
				const data = await r.json();
				if ( cancelled ) {
					return;
				}
				setProviders( Array.isArray( data ) ? data : [] );
			} catch ( e ) {
				if ( ! cancelled ) {
					setProvidersErr( e.message || String( e ) );
					setProviders( [] );
				}
			} finally {
				if ( ! cancelled ) {
					setProvidersLoading( false );
				}
			}
		}
		loadClinicians();
		return () => {
			cancelled = true;
		};
	}, [ allowProvider, cfg.kennelflowRestUrl, locationKey ] );

	const checkAvailability = async () => {
		setErr( '' );
		setOk( '' );
		const su = localToUtcMysql( startLocal );
		const eu = localToUtcMysql( endLocal );
		if ( ! locationKey ) {
			setErr( 'Select a location.' );
			return;
		}
		if ( ! su || ! eu ) {
			setErr( 'Enter valid start and end date/time.' );
			return;
		}
		let url =
			cfg.restUrl +
			'availability?location=' +
			encodeURIComponent( locationKey ) +
			'&start=' +
			encodeURIComponent( su ) +
			'&end=' +
			encodeURIComponent( eu );
		if ( clinicianId > 0 ) {
			url += '&clinician_id=' + encodeURIComponent( String( clinicianId ) );
		}
		const r = await fetch( url, { credentials: 'same-origin', headers: { Accept: 'application/json' } } );
		if ( ! r.ok ) {
			setErr( 'Availability check failed (' + r.status + ').' );
			return;
		}
		const data = await r.json();
		const rooms = data.rooms || [];
		setStartUtc( su );
		setEndUtc( eu );
		setAvailRooms( rooms );
		setRoomId( 0 );
		if ( rooms.length < 1 ) {
			setErr( 'No rooms available for those dates. Try different times.' );
			return;
		}
		setOk( rooms.length + ' room(s) available.' );
		setStepIndex( stepDefs.indexOf( 'room' ) );
	};

	const submitBooking = async () => {
		setErr( '' );
		setOk( '' );
		setCheckoutUrl( '' );
		if ( ! cfg.isLoggedIn ) {
			setErr( i18n.needLogin || 'Please log in.' );
			return;
		}
		if ( ! petId || ! roomId ) {
			setErr( 'Select a pet and a room.' );
			return;
		}
		const body = {
			pet_id: petId,
			room_id: roomId,
			start: startUtc,
			end: endUtc,
			notes: notes.trim(),
		};
		if ( clinicianId > 0 ) {
			body._kf_clinician_id = clinicianId;
		}
		if ( boardingConfig ) {
			body.boarding_pet_size = petSize;
			body.boarding_pet_count = petCount;
			body.boarding_emergency_drop = emergencyDrop;
			body.boarding_extended_pickup = extendedPickup;
			body.boarding_kennel_food = kennelFood;
			body.boarding_extra_day_after_extended = extraDayAfterExtended;
			if ( boardingConfig.boarding_intake_form_enabled ) {
				body.boarding_intake = {
					emergency_contact_name: intakeEmergencyName.trim(),
					emergency_contact_phone: intakeEmergencyPhone.trim(),
					special_instructions: intakeSpecial.trim(),
				};
			}
			if ( boardingConfig.boarding_interview_enabled ) {
				body.boarding_interview_requested = interviewRequested;
			}
		}
		const r = await fetch( cfg.restUrl + 'bookings', {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				Accept: 'application/json',
				'X-WP-Nonce': cfg.nonce,
			},
			body: JSON.stringify( body ),
		} );
		const raw = await r.text();
		let data;
		try {
			data = JSON.parse( raw );
		} catch ( e ) {
			data = null;
		}
		if ( ! r.ok ) {
			setErr(
				( data && data.message ) ||
					raw ||
					'Could not create booking (' + r.status + ').'
			);
			return;
		}
		if ( data && data.boarding_checkout_url ) {
			setCheckoutUrl( data.boarding_checkout_url );
		}
		if ( data && data.boarding_cart_error ) {
			setOk(
				'Booking request submitted (#' +
					( data.id ? data.id : '?' ) +
					'). Checkout could not be started: ' +
					data.boarding_cart_error
			);
		} else {
			setOk(
				'Booking request submitted (#' +
					( data && data.id ? data.id : '?' ) +
					'). We will confirm shortly.'
			);
		}
		setStepIndex( stepDefs.indexOf( 'done' ) );
	};

	if ( ! cfg.isLoggedIn ) {
		const kfRest =
			typeof cfg.kennelflowRestUrl === 'string' && cfg.kennelflowRestUrl
				? cfg.kennelflowRestUrl
				: '';
		return (
			<LoggedOutBookingGate
				cfg={ cfg }
				i18n={ i18n }
				kfRest={ kfRest }
			/>
		);
	}

	return (
		<div className="kennelflow-vet-bw">
			<div className="kennelflow-vet-bw-steps" aria-hidden="true">
				{ stepDefs.map( ( key, i ) => (
					<span key={ key } className={ i === stepIndex ? 'is-active' : '' }>
						{ stepLabels[ key ] || key }
					</span>
				) ) }
			</div>

			{ err ? <p className="kennelflow-vet-bw-msg-error">{ err }</p> : null }
			{ ok && currentStep !== 'done' ? <p className="kennelflow-vet-bw-msg-ok">{ ok }</p> : null }

			{ currentStep === 'location' && (
				<div className="kennelflow-vet-bw-step">
					<h3>Location</h3>
					<div className="kennelflow-vet-bw-field">
						<label htmlFor="kennelflow-vet-bw-loc">Facility</label>
						<select
							id="kennelflow-vet-bw-loc"
							value={ locationKey }
							onChange={ ( e ) => setLocationKey( e.target.value ) }
						>
							<option value="">— Select —</option>
							{ locations.map( ( loc ) => (
								<option key={ loc.id } value={ String( loc.id ) }>
									{ loc.name }
								</option>
							) ) }
						</select>
					</div>
					<div className="kennelflow-vet-bw-actions">
						<button type="button" className="button button-primary" onClick={ () => setStepIndex( stepDefs.indexOf( 'pet' ) ) } disabled={ ! locationKey }>
							Next
						</button>
					</div>
				</div>
			) }

			{ currentStep === 'pet' && (
				<div className="kennelflow-vet-bw-step">
					<h3>Pet</h3>
					<div className="kennelflow-vet-bw-field">
						<label htmlFor="kennelflow-vet-bw-pet">Your pet</label>
						<select id="kennelflow-vet-bw-pet" value={ petId } onChange={ ( e ) => setPetId( parseInt( e.target.value, 10 ) || 0 ) }>
							<option value={ 0 }>— Select —</option>
							{ pets.map( ( p ) => (
								<option key={ p.id } value={ p.id }>
									{ p.title }
								</option>
							) ) }
						</select>
					</div>
					{ kennelflowRestUrl ? (
						<form className="kennelflow-vet-bw-add-pet" onSubmit={ submitAddPet }>
							<div className="kennelflow-vet-bw-field">
								<label htmlFor="kennelflow-vet-bw-new-pet">Add a pet</label>
								<input
									id="kennelflow-vet-bw-new-pet"
									type="text"
									autoComplete="off"
									placeholder="Pet name"
									value={ newPetName }
									onChange={ ( e ) => setNewPetName( e.target.value ) }
									maxLength={ 200 }
								/>
							</div>
							<div className="kennelflow-vet-bw-actions">
								<button type="submit" className="button button-secondary" disabled={ addPetLoading || ! newPetName.trim() }>
									{ addPetLoading ? 'Adding…' : 'Add pet' }
								</button>
							</div>
						</form>
					) : null }
					{ petId > 0 && kennelflowRestUrl ? (
						<div className="kennelflow-vet-bw-compliance">
							<h4 className="kennelflow-vet-bw-compliance-heading">Vaccinations and records</h4>
							{ complianceLoading ? <p className="kennelflow-vet-bw-muted">Loading requirements…</p> : null }
							{ complianceErr ? <p className="kennelflow-vet-bw-msg-error">{ complianceErr }</p> : null }
							{ ! complianceLoading && ! complianceErr && complianceVaccines.length < 1 ? (
								<div className="kennelflow-vet-bw-compliance-empty">
									<p className="kennelflow-vet-bw-muted">
										Your facility has not set which vaccination records are required for boarding yet, or the
										list is empty. Ask the facility to configure{' '}
										<strong>KennelFlow Hub → Compliance Rules</strong> (general required vaccines, or the
										&quot;Boarding and kennel stays&quot; section). Once that is saved, required documents
										and upload fields will appear here; uploads are stored on your pet&apos;s record for
										staff review.
									</p>
									{ complianceUploadUrl ? (
										<p className="kennelflow-vet-bw-muted">
											If requirements are configured but you still see this message, refresh the page
											after your facility saves settings.
										</p>
									) : null }
								</div>
							) : null }
							<ul className="kennelflow-vet-bw-compliance-list">
								{ complianceVaccines.map( ( row ) => {
									const st = typeof row.state === 'string' ? row.state : '';
									const rowKey =
										typeof row.norm === 'string' && row.norm
											? row.norm
											: typeof row.label === 'string'
												? row.label
												: '';
									const stateBadgeText = {
										valid: 'Valid',
										expired: 'Expired',
										pending_review: 'Pending review',
										missing: 'Needed',
									};
									const badgeSuffix = st ? st.replace( /_/g, '-' ) : 'unknown';
									const canUpload =
										complianceUploadAvailable && complianceUploadUrl && st !== 'valid';
									const busy = rowKey && uploadingNorm === rowKey;
									return (
										<li key={ rowKey || row.label } className="kennelflow-vet-bw-compliance-row">
											<div className="kennelflow-vet-bw-compliance-row-head">
												<span className="kennelflow-vet-bw-compliance-label">{ row.label }</span>
												<span
													className={
														'kennelflow-vet-bw-compliance-badge kennelflow-vet-bw-compliance-badge--' + badgeSuffix
													}
												>
													{ stateBadgeText[ st ] || st }
												</span>
											</div>
											{ canUpload ? (
												<div className="kennelflow-vet-bw-compliance-upload">
													<input
														type="file"
														accept=".pdf,image/png,image/jpeg,application/pdf"
														disabled={ busy }
														className="kennelflow-vet-bw-compliance-file"
														onChange={ ( e ) => {
															const input = e.target;
															uploadComplianceDoc( row, input );
														} }
													/>
													{ busy ? <span className="kennelflow-vet-bw-muted">Uploading…</span> : null }
												</div>
											) : null }
										</li>
									);
								} ) }
							</ul>
						</div>
					) : null }
					<div className="kennelflow-vet-bw-actions">
						{ stepDefs.indexOf( 'location' ) >= 0 ? (
							<button
								type="button"
								className="button"
								onClick={ () => setStepIndex( stepDefs.indexOf( 'location' ) ) }
							>
								Back
							</button>
						) : null }
						<button
							type="button"
							className="button button-primary"
							onClick={ () => {
								if ( petId ) {
									setStepIndex( allowProvider ? stepDefs.indexOf( 'provider' ) : stepDefs.indexOf( 'dates' ) );
								}
							} }
							disabled={ ! petId }
						>
							Next
						</button>
					</div>
				</div>
			) }

			{ currentStep === 'provider' && allowProvider && (
				<div className="kennelflow-vet-bw-step">
					<h3>Choose Your Provider</h3>
					<p className="description">Select a veterinarian or choose any available provider.</p>
					{ providersLoading ? <p className="kennelflow-vet-bw-muted">Loading providers…</p> : null }
					{ providersErr ? <p className="kennelflow-vet-bw-msg-error">{ providersErr }</p> : null }
					<div className="kennelflow-vet-bw-provider-grid" role="radiogroup" aria-label="Provider">
						<button
							type="button"
							className={
								'kennelflow-vet-bw-provider-card kennelflow-vet-bw-provider-card--any' +
								( clinicianId === 0 ? ' is-selected' : '' )
							}
							onClick={ () => setClinicianId( 0 ) }
						>
							<span className="kennelflow-vet-bw-provider-card-title">No Preference / Any Available</span>
							<span className="kennelflow-vet-bw-provider-card-sub">We will assign an available clinician.</span>
						</button>
						{ providers.map( ( doc ) => {
							const spec =
								typeof doc.kf_specialties === 'string'
									? doc.kf_specialties.trim()
									: '';
							const bioHtml =
								typeof doc.kf_public_bio === 'string' ? doc.kf_public_bio : '';
							const bioPrev = getClinicianBioPreview( bioHtml );
							const showReadFull =
								!! bioHtml.trim() &&
								( bioPrev.truncated || bioPrev.hasHtml );

							return (
								<div
									key={ doc.id }
									role="button"
									tabIndex={ 0 }
									className={
										'kennelflow-vet-bw-provider-card kennelflow-vet-bw-provider-card--clinician' +
										( clinicianId === doc.id ? ' is-selected' : '' )
									}
									onClick={ () => setClinicianId( doc.id ) }
									onKeyDown={ ( e ) => {
										if ( 'Enter' === e.key || ' ' === e.key ) {
											e.preventDefault();
											setClinicianId( doc.id );
										}
									} }
								>
									{ doc.avatar_url ? (
										<img
											className="kennelflow-vet-bw-provider-avatar"
											src={ doc.avatar_url }
											alt=""
											width="48"
											height="48"
											loading="lazy"
										/>
									) : (
										<span
											className="kennelflow-vet-bw-provider-avatar kennelflow-vet-bw-provider-avatar-placeholder"
											aria-hidden="true"
										/>
									) }
									<span className="kennelflow-vet-bw-provider-card-title">
										{ doc.name || 'Provider #' + doc.id }
									</span>
									{ spec ? (
										<span className="kennelflow-vet-bw-provider-specialties">{ spec }</span>
									) : null }
									{ bioPrev.preview ? (
										<p className="kennelflow-vet-bw-provider-bio-preview">{ bioPrev.preview }</p>
									) : null }
									{ showReadFull ? (
										<button
											type="button"
											className="kennelflow-vet-bw-provider-read-bio"
											onClick={ ( e ) => {
												e.stopPropagation();
												setBioModal( {
													name: doc.name || 'Provider #' + doc.id,
													html: bioHtml,
												} );
											} }
										>
											Read full bio
										</button>
									) : null }
								</div>
							);
						} ) }
					</div>
					<div className="kennelflow-vet-bw-actions">
						<button type="button" className="button" onClick={ () => setStepIndex( stepDefs.indexOf( 'pet' ) ) }>
							Back
						</button>
						<button type="button" className="button button-primary" onClick={ () => setStepIndex( stepDefs.indexOf( 'dates' ) ) }>
							Next
						</button>
					</div>
				</div>
			) }

			{ currentStep === 'dates' && (
				<div className="kennelflow-vet-bw-step">
					<h3>Dates (your local time)</h3>
					<div className="kennelflow-vet-bw-field">
						<label htmlFor="kennelflow-vet-bw-start">Check-in</label>
						<input
							id="kennelflow-vet-bw-start"
							type="datetime-local"
							value={ startLocal }
							onChange={ ( e ) => setStartLocal( e.target.value ) }
						/>
					</div>
					<div className="kennelflow-vet-bw-field">
						<label htmlFor="kennelflow-vet-bw-end">Check-out</label>
						<input
							id="kennelflow-vet-bw-end"
							type="datetime-local"
							value={ endLocal }
							onChange={ ( e ) => setEndLocal( e.target.value ) }
						/>
					</div>
					<div className="kennelflow-vet-bw-actions">
						<button
							type="button"
							className="button"
							onClick={ () =>
								setStepIndex( allowProvider ? stepDefs.indexOf( 'provider' ) : stepDefs.indexOf( 'pet' ) )
							}
						>
							Back
						</button>
						<button type="button" className="button button-primary" onClick={ checkAvailability }>
							Check availability
						</button>
					</div>
				</div>
			) }

			{ currentStep === 'room' && (
				<div className="kennelflow-vet-bw-step">
					<h3>Choose a room</h3>
					<div className="kennelflow-vet-bw-room-list">
						{ availRooms.map( ( rm ) => (
							<label key={ rm.id }>
								<input
									type="radio"
									name="kennelflow-vet-bw-room"
									checked={ roomId === rm.id }
									onChange={ () => setRoomId( rm.id ) }
								/>{ ' ' }
								{ rm.title || 'Room #' + rm.id }
							</label>
						) ) }
					</div>
					<div className="kennelflow-vet-bw-actions">
						<button type="button" className="button" onClick={ () => setStepIndex( stepDefs.indexOf( 'dates' ) ) }>
							Back
						</button>
						<button
							type="button"
							className="button button-primary"
							onClick={ () => roomId && setStepIndex( stepDefs.indexOf( 'addons' ) ) }
							disabled={ ! roomId }
						>
							Next
						</button>
					</div>
				</div>
			) }

			{ currentStep === 'addons' && (
				<div className="kennelflow-vet-bw-step">
					<h3>Add-ons, Boarding &amp; notes</h3>
					{ boardingConfigErr ? <p className="kennelflow-vet-bw-msg-error">{ boardingConfigErr }</p> : null }
					{ boardingConfig ? (
						<div className="kennelflow-vet-bw-boarding">
							<h4>Boarding options</h4>
							<div className="kennelflow-vet-bw-field">
								<label htmlFor="kennelflow-vet-bw-pet-size">Pet size (for rate)</label>
								<select
									id="kennelflow-vet-bw-pet-size"
									value={ petSize }
									onChange={ ( e ) => setPetSize( e.target.value ) }
								>
									<option value="small">Small</option>
									<option value="medium">Medium</option>
									<option value="large">Large</option>
								</select>
							</div>
							<div className="kennelflow-vet-bw-field">
								<label htmlFor="kennelflow-vet-bw-pet-count">Number of pets</label>
								<input
									id="kennelflow-vet-bw-pet-count"
									type="number"
									min={ 1 }
									max={ 20 }
									value={ petCount }
									onChange={ ( e ) => setPetCount( Math.max( 1, parseInt( e.target.value, 10 ) || 1 ) ) }
								/>
							</div>
							{ boardingConfig.boarding_emergency_drop_enabled ? (
								<p>
									<label>
										<input
											type="checkbox"
											checked={ emergencyDrop }
											onChange={ ( e ) => setEmergencyDrop( e.target.checked ) }
										/>{ ' ' }
										Emergency drop-off (before the normal window — fee may apply)
									</label>
								</p>
							) : null }
							{ boardingConfig.boarding_extended_hours_enabled ? (
								<p>
									<label>
										<input
											type="checkbox"
											checked={ extendedPickup }
											onChange={ ( e ) => setExtendedPickup( e.target.checked ) }
										/>{ ' ' }
										Extended pick-up window (fee may apply)
									</label>
								</p>
							) : null }
							{ boardingConfig.boarding_charge_extra_day_after_extended ? (
								<p>
									<label>
										<input
											type="checkbox"
											checked={ extraDayAfterExtended }
											onChange={ ( e ) => setExtraDayAfterExtended( e.target.checked ) }
										/>{ ' ' }
										Pick-up after extended hours — charge extra day
									</label>
								</p>
							) : null }
							{ boardingConfig.boarding_food_enabled ? (
								<p>
									<label>
										<input
											type="checkbox"
											checked={ kennelFood }
											onChange={ ( e ) => setKennelFood( e.target.checked ) }
										/>{ ' ' }
										Kennel-provided food
									</label>
								</p>
							) : null }
							{ boardingQuoteLoading ? <p className="kennelflow-vet-bw-muted">Updating estimate…</p> : null }
							{ boardingQuoteErr ? <p className="kennelflow-vet-bw-msg-error">{ boardingQuoteErr }</p> : null }
							{ boardingQuote && boardingQuote.line_items ? (
								<div className="kennelflow-vet-bw-quote">
									<h5>Estimated total</h5>
									<ul className="kennelflow-vet-bw-quote-lines">
										{ boardingQuote.line_items.map( ( li, idx ) => (
											<li key={ idx }>
												{ li.label || li.code }: { li.total != null ? li.total : '' }{ ' ' }
												{ boardingQuote.currency || '' }
											</li>
										) ) }
									</ul>
									{ boardingQuote.discount_total > 0 ? (
										<p>
											Discount: −{ boardingQuote.discount_total }{ ' ' }
											{ boardingQuote.currency || '' }
											{ boardingQuote.discount_label ? ' (' + boardingQuote.discount_label + ')' : '' }
										</p>
									) : null }
									<p className="kennelflow-vet-bw-quote-total">
										<strong>
											Total: { boardingQuote.total != null ? boardingQuote.total : '—' }{ ' ' }
											{ boardingQuote.currency || '' }
										</strong>
									</p>
								</div>
							) : null }
						</div>
					) : null }
					{ boardingConfig && boardingConfig.boarding_intake_form_enabled ? (
						<div className="kennelflow-vet-bw-intake">
							<h4>Intake</h4>
							<div className="kennelflow-vet-bw-field">
								<label htmlFor="kennelflow-vet-bw-em-name">Emergency contact name</label>
								<input
									id="kennelflow-vet-bw-em-name"
									type="text"
									value={ intakeEmergencyName }
									onChange={ ( e ) => setIntakeEmergencyName( e.target.value ) }
									autoComplete="name"
								/>
							</div>
							<div className="kennelflow-vet-bw-field">
								<label htmlFor="kennelflow-vet-bw-em-phone">Emergency contact phone</label>
								<input
									id="kennelflow-vet-bw-em-phone"
									type="tel"
									value={ intakeEmergencyPhone }
									onChange={ ( e ) => setIntakeEmergencyPhone( e.target.value ) }
									autoComplete="tel"
								/>
							</div>
							<div className="kennelflow-vet-bw-field">
								<label htmlFor="kennelflow-vet-bw-intake-notes">Special instructions</label>
								<textarea
									id="kennelflow-vet-bw-intake-notes"
									rows={ 3 }
									value={ intakeSpecial }
									onChange={ ( e ) => setIntakeSpecial( e.target.value ) }
								/>
							</div>
						</div>
					) : null }
					{ boardingConfig && boardingConfig.boarding_interview_enabled ? (
						<div className="kennelflow-vet-bw-interview">
							<p>
								<label>
									<input
										type="checkbox"
										checked={ interviewRequested }
										onChange={ ( e ) => setInterviewRequested( e.target.checked ) }
									/>{ ' ' }
									Request a pre-boarding interview
								</label>
							</p>
							{ boardingConfig.boarding_interview_instructions ? (
								<p className="kennelflow-vet-bw-muted">{ boardingConfig.boarding_interview_instructions }</p>
							) : null }
						</div>
					) : null }
					<p className="description">Optional grooming or special requests (included in the booking title).</p>
					<div className="kennelflow-vet-bw-field">
						<label htmlFor="kennelflow-vet-bw-notes">Notes</label>
						<textarea id="kennelflow-vet-bw-notes" rows={ 4 } value={ notes } onChange={ ( e ) => setNotes( e.target.value ) } />
					</div>
					<div className="kennelflow-vet-bw-actions">
						<button type="button" className="button" onClick={ () => setStepIndex( stepDefs.indexOf( 'room' ) ) }>
							Back
						</button>
						<button type="button" className="button button-primary" onClick={ submitBooking }>
							Submit request
						</button>
					</div>
				</div>
			) }

			{ currentStep === 'done' && (
				<div className="kennelflow-vet-bw-step">
					<h3>Thank you</h3>
					<p className="kennelflow-vet-bw-msg-ok">{ ok }</p>
					{ checkoutUrl ? (
						<p>
							<a className="button button-primary" href={ checkoutUrl }>
								Continue to checkout
							</a>
						</p>
					) : null }
				</div>
			) }

			{ bioModal && typeof document !== 'undefined'
				? createPortal(
						<div
							className="kennelflow-vet-bw-provider-bio-modal"
							role="dialog"
							aria-modal="true"
							aria-labelledby="kennelflow-vet-bw-bio-modal-title"
						>
							<button
								type="button"
								className="kennelflow-vet-bw-provider-bio-modal-backdrop"
								aria-label="Close"
								onClick={ () => setBioModal( null ) }
							/>
							<div className="kennelflow-vet-bw-provider-bio-modal-panel">
								<h4 id="kennelflow-vet-bw-bio-modal-title" className="kennelflow-vet-bw-provider-bio-modal-title">
									{ bioModal.name }
								</h4>
								<div
									className="kennelflow-vet-bw-provider-bio-modal-body"
									dangerouslySetInnerHTML={ { __html: bioModal.html } }
								/>
								<div className="kennelflow-vet-bw-provider-bio-modal-actions">
									<button
										type="button"
										className="button button-primary"
										onClick={ () => setBioModal( null ) }
									>
										Close
									</button>
								</div>
							</div>
						</div>,
						document.body
				  )
				: null }
		</div>
	);
}

const wRoot = document.getElementById( 'kennelflow-vet-booking-wizard-root' );
if ( wRoot ) {
	createRoot( wRoot ).render( <BookingWizard /> );
}
