/* Angebotsanfrage – Frontend JS */
( function () {
	'use strict';

	var data = window.agaData || {};

	/**
	 * AJAX-Hilfsfunktion.
	 *
	 * @param {string}   ajaxAction AJAX-Action-Name.
	 * @param {number}   productId  Produkt-ID.
	 * @param {number}   qty        Menge (nur für add relevant).
	 * @param {Function} callback   Callback: function(success, responseData).
	 */
	function doAjax( ajaxAction, productId, qty, callback ) {
		var xhr = new XMLHttpRequest();
		xhr.open( 'POST', data.ajaxUrl, true );
		xhr.setRequestHeader( 'Content-Type', 'application/x-www-form-urlencoded' );
		xhr.onreadystatechange = function () {
			if ( xhr.readyState !== 4 ) {
				return;
			}
			try {
				var result = JSON.parse( xhr.responseText );
				callback( result.success === true, result.data || {} );
			} catch ( e ) {
				callback( false, {} );
			}
		};
		var params = 'action=' + encodeURIComponent( ajaxAction )
			+ '&nonce=' + encodeURIComponent( data.nonce )
			+ '&product_id=' + encodeURIComponent( productId )
			+ '&qty=' + encodeURIComponent( qty );
		xhr.send( params );
	}

	/**
	 * Zeigt eine kurze Status-Meldung (toast) am unteren Bildschirmrand.
	 *
	 * @param {string}  message   Anzuzeigender Text.
	 * @param {boolean} success   True = Erfolg, false = Fehler.
	 * @param {string}  [linkUrl] Optionale URL für einen Aktions-Link.
	 * @param {string}  [linkLabel] Linktext.
	 */
	function showNotice( message, success, linkUrl, linkLabel ) {
		var notice = document.getElementById( 'aga-notice' );
		if ( ! notice ) {
			notice = document.createElement( 'div' );
			notice.id = 'aga-notice';
			document.body.appendChild( notice );
		}

		// Inhalt leeren (DOM-Methoden — kein innerHTML mit dynamischen Werten).
		while ( notice.firstChild ) {
			notice.removeChild( notice.firstChild );
		}

		// 'kip-ui' am Element selbst, damit Design-Tokens auf Body-Ebene auflösen.
		notice.className = 'kip-ui kip-notice ' + ( success ? 'kip-notice--success' : 'kip-notice--error' );

		notice.appendChild( document.createTextNode( message ) );

		if ( linkUrl && linkLabel ) {
			var link = document.createElement( 'a' );
			link.href = linkUrl;
			link.textContent = linkLabel;
			link.className = 'kip-notice__link';
			notice.appendChild( link );
		}

		// Kurz warten, dann einblenden (CSS-Transition).
		clearTimeout( notice._showTimer );
		notice._showTimer = setTimeout( function () {
			notice.classList.add( 'is-visible' );
		}, 10 );

		// Auto-hide; länger sichtbar wenn ein klickbarer Link vorhanden ist.
		clearTimeout( notice._hideTimer );
		notice._hideTimer = setTimeout( function () {
			notice.classList.remove( 'is-visible' );
		}, ( linkUrl && linkLabel ) ? 6000 : 3000 );
	}

	/**
	 * "Angebot anfragen"-Buttons initialisieren.
	 */
	function initAddButtons() {
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.aga-add-to-quote' );
			if ( ! btn ) {
				return;
			}
			e.preventDefault();

			var productId = parseInt( btn.getAttribute( 'data-product-id' ), 10 );
			var qty       = parseInt( btn.getAttribute( 'data-qty' ) || '1', 10 );

			if ( ! productId ) {
				return;
			}

			btn.disabled = true;

			doAjax( 'aga_add_to_quote', productId, qty, function ( success, result ) {
				btn.disabled = false;
				if ( success ) {
					var i18n      = data.i18n || {};
					var linkUrl   = ( result.redirect_url && typeof result.redirect_url === 'string' ) ? result.redirect_url : '';
					var linkLabel = linkUrl ? ( i18n.view_list || '' ) : '';
					showNotice( i18n.added || '', true, linkUrl, linkLabel );
					updateCountBadge( result.count );
				} else {
					showNotice( ( data.i18n && data.i18n.error ) ? data.i18n.error : 'Error', false );
				}
			} );
		} );
	}

	/**
	 * „Entfernen"-Buttons in der Angebotsliste initialisieren.
	 */
	function initRemoveButtons() {
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.aga-remove-from-quote' );
			if ( ! btn ) {
				return;
			}
			e.preventDefault();

			var productId = parseInt( btn.getAttribute( 'data-product-id' ), 10 );
			if ( ! productId ) {
				return;
			}

			btn.disabled = true;

			doAjax( 'aga_remove_from_quote', productId, 0, function ( success, result ) {
				if ( success ) {
					var row = btn.closest( 'tr' );
					if ( row ) {
						row.parentNode.removeChild( row );
					}
					updateCountBadge( result.count );
					// Wenn Liste leer → Formular ausblenden.
					var tbody = document.querySelector( '.aga-list-table tbody' );
					if ( tbody && tbody.children.length === 0 ) {
						var form = document.querySelector( '.aga-quote-form' );
						if ( form ) {
							form.style.display = 'none';
						}
						var table = document.querySelector( '.aga-list-table' );
						if ( table ) {
							table.style.display = 'none';
						}
						var emptyMsg = document.createElement( 'p' );
						emptyMsg.className = 'aga-empty';
						emptyMsg.textContent = data.i18n ? data.i18n.removed : '';
						var listWrap = document.querySelector( '.aga-quote-list' );
						if ( listWrap ) {
							listWrap.appendChild( emptyMsg );
						}
					}
				} else {
					btn.disabled = false;
					alert( data.i18n ? data.i18n.error : 'Error' );
				}
			} );
		} );
	}

	/**
	 * Zähler-Badge im Header oder Mini-Cart aktualisieren (falls vorhanden).
	 *
	 * @param {number|undefined} count Neue Anzahl.
	 */
	function updateCountBadge( count ) {
		if ( count === undefined ) {
			return;
		}
		var badges = document.querySelectorAll( '.aga-count-badge' );
		badges.forEach( function ( badge ) {
			badge.textContent = count;
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		initAddButtons();
		initRemoveButtons();
	} );
}() );
