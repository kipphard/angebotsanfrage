<?php
/**
 * Uninstall-Routine: Plugin-Optionen entfernen.
 *
 * Angebotsanfragen (CPT kipphard_raq_quote) werden NICHT gelöscht – sie sind Geschäftsdaten.
 *
 * @package Kipphard\Angebotsanfrage
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'kipphard_request_a_quote_settings' );
