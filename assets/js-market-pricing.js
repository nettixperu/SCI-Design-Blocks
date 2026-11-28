( function () {
	'use strict';
	const rootSelector = '[data-sci-market-pricing]';
	const controlSelector = '[data-sci-market-control]';

	function parse( value ) {
		try { return JSON.parse( value || '{}' ); } catch ( error ) { return {}; }
	}
	function format( amount, market ) {
		try { return new Intl.NumberFormat( market.locale || 'en', { style: 'currency', currency: market.currency || 'USD' } ).format( Number( amount ) ); }
		catch ( error ) { return String( amount ) + ' ' + ( market.currency || '' ); }
	}
	function setRoute( wrapper, planId, market ) {
		const scope = findScope( wrapper );
		const marker = Array.from( scope.querySelectorAll( '[data-sci-market-plan-id]' ) ).find( function ( node ) { return node.dataset.sciMarketPlanId === planId && node.matches( '.wp-block-button' ) && belongsToPricingWrapper( node, wrapper ); } );
		const target = marker && marker.querySelector( 'a.wp-block-button__link' );
		if ( ! target ) { return; }
		if ( ! market.formUrl ) {
			target.removeAttribute( 'href' );
			target.setAttribute( 'aria-disabled', 'true' );
			target.setAttribute( 'tabindex', '-1' );
			return;
		}
		try {
			const url = new URL( market.formUrl, window.location.href );
			url.searchParams.set( 'plan', planId );
			url.searchParams.set( 'market', market.id );
			target.href = url.toString();
			target.removeAttribute( 'aria-disabled' );
			target.removeAttribute( 'tabindex' );
		} catch ( error ) {
			target.removeAttribute( 'href' );
			target.setAttribute( 'aria-disabled', 'true' );
			target.setAttribute( 'tabindex', '-1' );
		}
	}
	function belongsToPricingWrapper( node, wrapper ) {
		const owner = node.closest( rootSelector );
		return ! owner || owner === wrapper;
	}
	function findScope( wrapper ) {
		const data = parse( wrapper.getAttribute( 'data-pricing' ) );
		const planIds = new Set( ( data.plans || [] ).map( function ( plan ) { return plan.id; } ) );
		let scope = wrapper.parentElement;
		while ( scope && scope !== document.body && scope !== document.documentElement ) {
			const hasLinkedBlock = Array.from( scope.querySelectorAll( '[data-sci-market-plan-id]' ) ).some( function ( node ) {
				return ! wrapper.contains( node ) && planIds.has( node.dataset.sciMarketPlanId ) && belongsToPricingWrapper( node, wrapper );
			} );
			if ( hasLinkedBlock ) { return scope; }
			scope = scope.parentElement;
		}
		return wrapper;
	}
	function update( wrapper, marketId, announce ) {
		const data = parse( wrapper.getAttribute( 'data-pricing' ) );
		const scope = findScope( wrapper );
		const market = ( data.markets || [] ).find( function ( item ) { return item.id === marketId && item.active; } ) || ( data.markets || [] ).find( function ( item ) { return item.id === wrapper.dataset.defaultMarket; } );
		if ( ! market ) { return; }
		wrapper.querySelectorAll( controlSelector ).forEach( function ( control ) {
			if ( control.type === 'radio' ) { control.checked = control.value === market.id; }
			else { control.value = market.id; }
		} );
		( data.plans || [] ).forEach( function ( plan ) {
			const price = plan.prices && plan.prices[market.id] ? plan.prices[market.id] : {};
			Array.from( scope.querySelectorAll( '[data-sci-market-plan-id]' ) ).filter( function ( node ) { return node.dataset.sciMarketPlanId === plan.id && belongsToPricingWrapper( node, wrapper ); } ).forEach( function ( node ) {
				if ( node.matches( 'h1, h2, h3, h4, h5, h6' ) ) {
					if ( plan.name ) { node.textContent = plan.name; }
				} else if ( node.matches( '.wp-block-button' ) && node.dataset.sciMarketButtonPrice === 'true' ) {
					const link = node.querySelector( 'a.wp-block-button__link' );
					if ( link ) {
						const formatted = price.amount ? format( price.amount, market ) : 'Consultar';
						link.textContent = formatted + ( price.amount && price.period ? ' ' + price.period : '' );
					}
				} else if ( node.matches( 'p' ) && node.dataset.sciMarketContentRole === 'annual' ) {
					const monthly = Number( price.amount );
					const annual = price.annualAmount !== '' && price.annualAmount !== undefined ? Number( price.annualAmount ) : monthly * 12;
					const hasAnnual = Number.isFinite( annual ) && annual > 0;
					node.hidden = ! hasAnnual && ! price.annualNote;
					if ( node.hidden ) { node.style.display = 'none'; } else { node.style.removeProperty( 'display' ); }
					if ( ! node.hidden ) {
						const annualText = hasAnnual ? 'Facturación anual ' + format( annual, market ) : '';
						node.textContent = [ annualText, price.annualNote || '' ].filter( Boolean ).join( ' ' );
					}
				} else if ( node.matches( 'p' ) ) {
					const formatted = price.amount ? format( price.amount, market ) : 'Consultar';
					node.textContent = formatted + ( price.amount && price.period ? ' ' + price.period : '' );
				}
			} );
			setRoute( wrapper, plan.id, market );
		} );
		wrapper.dataset.currentMarket = market.id;
		if ( announce ) {
			const status = wrapper.querySelector( '[data-sci-market-status]' );
			if ( status ) {
				const message = status.dataset.messageFormat || 'Precios actualizados para %1$s.';
				const marketLabel = [ market.name || market.id, market.currency ].filter( Boolean ).join( ' · ' );
				status.textContent = message.replace( '%1$s', marketLabel );
			}
		}
	}
	function initialize() {
		document.querySelectorAll( rootSelector ).forEach( function ( wrapper ) { update( wrapper, wrapper.dataset.defaultMarket ); } );
		document.addEventListener( 'change', function ( event ) {
			if ( ! event.target.matches || ! event.target.matches( controlSelector ) ) { return; }
			const wrapper = event.target.closest( rootSelector );
			if ( wrapper ) { update( wrapper, event.target.value, true ); }
		} );
	}
	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', initialize, { once: true } ); } else { initialize(); }
} )();
