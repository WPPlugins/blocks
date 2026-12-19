<?php
/**
 * Geo-Targeted Coupon Popup
 *
 * Displays location-specific promotional blocks based on visitor geolocation.
 * Country codes map to WordPress Reusable Block titles.
 *
 * @package    Blocks
 * @subpackage Geo
 * @since      1.0.0
 * @license    GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Geo-targeted popup handler.
 *
 * @since 1.0.0
 */
final class Blocks_Geo_Popup {

	/**
	 * REST namespace.
	 *
	 * @var string
	 */
	const REST_NAMESPACE = 'blocks/v1';

	/**
	 * Timezone for early bird calculation.
	 *
	 * @var string
	 */
	const TIMEZONE = 'America/New_York';

	/**
	 * Country code to WordPress block title mapping.
	 *
	 * Grouped by language, ordered by traffic rank within each group.
	 *
	 * @var array
	 */
	const COUNTRY_BLOCKS = array(
		// ENGLISH.
		'us' => 'usa',
		'gb' => 'gb',
		'sg' => 'usa',
		'au' => 'usa',
		'in' => 'usa',
		'ca' => 'usa',
		'ie' => 'usa',
		'za' => 'usa',
		'ph' => 'usa',
		'pk' => 'usa',
		// ITALIAN.
		'it' => 'italian',
		// SPANISH.
		'es' => 'spanish',
		'mx' => 'spanish',
		// DUTCH.
		'nl' => 'dutch',
		'be' => 'dutch',
		// GERMAN.
		'de' => 'german',
		'at' => 'german',
		'ch' => 'german',
		// FRENCH.
		'fr' => 'french',
		// POLISH.
		'pl' => 'polish',
		// PORTUGUESE.
		'br' => 'brazil',
		'pt' => 'portuguese',
		// INDONESIAN.
		'id' => 'indonesia',
		// FINNISH.
		'fi' => 'finnish',
		// UKRAINIAN.
		'ua' => 'ukrainian',
		// GREEK.
		'gr' => 'greek',
		// DANISH.
		'dk' => 'danish',
		// SWEDISH.
		'se' => 'swedish',
		// OTHER.
		'cn' => 'usa',
		'hk' => 'usa',
		'mo' => 'usa',
	);

	/**
	 * Early bird start hour (EST, 24h).
	 *
	 * @var int
	 */
	const EARLY_BIRD_START = 4;

	/**
	 * Early bird end hour (EST, 24h).
	 *
	 * @var int
	 */
	const EARLY_BIRD_END = 10;

	/**
	 * Payment method labels.
	 *
	 * @var array
	 */
	const PAYMENT_LABELS = array(
		'visa'       => 'Visa',
		'amex'       => 'American Express',
		'mastercard' => 'Mastercard',
		'discover'   => 'Discover',
		'jcb'        => 'JCB',
		'diners'     => 'Diners Club',
		'paypal'     => 'PayPal',
	);

	/**
	 * Inline SVG payment icons.
	 *
	 * @var array
	 */
	const PAYMENT_SVGS = array(
		'visa'       => '<svg width="50" height="32" viewBox="0 0 750 471"><rect fill="#0E4595" width="750" height="471" rx="40"/><path fill="#FFF" d="M278.2,334.2L311.6,138.5h53.4L331.5,334.2H278.2z"/><path fill="#FFF" d="M524.3,142.7c-10.6-3.9-27.1-8.2-47.8-8.2c-52.7,0-89.8,26.6-90.2,64.6c-0.3,28.1,26.5,43.8,46.7,53.2c20.8,9.6,27.8,15.7,27.7,24.3c-0.2,13.1-16.6,19.1-32,19.1c-21.4,0-32.7-3-50.2-10.3l-6.9-3.1l-7.5,43.8c12.5,5.5,35.5,10.2,59.4,10.5c56.1,0,92.5-26.3,92.9-66.9c0.2-22.3-14-39.3-44.8-53.3c-18.7-9-30.1-15.1-30-24.3c0-8.1,9.7-16.8,30.6-16.8c17.4-0.3,30.1,3.5,39.9,7.5l4.8,2.3L524.3,142.7"/><path fill="#FFF" d="M661.6,138.5h-41.2c-12.8,0-22.4,3.5-28,16.2l-79.2,179.4h56.1c0,0,9.2-24.2,11.3-29.5c6.1,0,60.5,0.1,68.3,0.1c1.6,6.8,6.5,29.4,6.5,29.4h49.5L661.6,138.5z M596.2,264.9c4.4-11.3,21.3-54.7,21.3-54.7c-0.3,0.5,4.4-11.3,7.1-18.7l3.6,16.9c0,0,10.2,46.7,12.4,56.5H596.2z"/><path fill="#FFF" d="M232.9,138.5L180.7,272l-5.6-27.1c-9.7-31.3-40-65.2-73.9-82.1l47.8,171.2h56.5l84-195.6H232.9"/><path fill="#F2AE14" d="M131.9,138.5H45.9l-0.7,4.1c67,17.1,111.3,56.3,129.7,103.4l-18.7-90C153,143.3,143.5,139.6,131.9,138.5"/></svg>',
		'amex'       => '<svg width="50" height="32" viewBox="0 0 750 471"><rect fill="#2557D6" width="750" height="471" rx="40"/><path fill="#FFF" d="M0,221.2l37,0l8.1-19.5h18.2l8.1,19.5h70.9v-14.9l6.3,15h36.8l6.3-15.2v15.2H368v-32h3.4c2.4,0.1,3.1,0.3,3.1,4.2v27.8h91.1v-7.5c7.3,3.9,18.8,7.5,33.8,7.5h38.3l8.2-19.5h18.2l8,19.5h73.9v-18.5l11.2,18.5h59.2V98.7h-58.6v14.5l-8.2-14.5h-60v14.5l-7.5-14.5h-81.2c-11.4,0-23.5,1.9-33.8,7.2v-7.2h-56v7.2c-6.1-5.4-14.4-7.2-23.7-7.2H180.9l-13.7,31.6l-14.1-31.6H88.6v14.5l-7.1-14.5H26.5L0,156.9V221.2z M228.4,203.5h-21.6v-68.8l-30.7,68.8h-18.5l-30.7-68.9v68.9H84.1l-8.1-19.6H32.1l-8.1,19.6H1l38.8-87.9h31.3l35.9,83.2v-83.2h34.4l27.6,59.6l25.3-59.6h35.1V203.5z M68.8,165.7l-14.4-35l-14.3,35H68.8z M314.4,203.5h-70.4v-87.9h70.4v18.3h-49.3v15.8h48.2v18h-48.2v17.5h49.3V203.5z M413.7,139.3c0,14,10.4,21.2,16.9,23.4c-5.4,1.7-10.3,4.8-12.8,7.4c-4,4.4-4.5,8.3-4.5,16.2v17.2h-21.1v-11.1c0-5.3,0.5-13.1-3.3-17.2c-3.1-3.1-7.8-3.8-15.5-3.8h-22.5v32.1h-21.1v-87.9h48.5c10.8,0,18.7,0.3,25.6,4.2C409.6,123.8,413.7,129.5,413.7,139.3z M387,152.4c-2.8,1.7-6.3,1.8-10.4,1.8h-25.6v-19.5h26c3.7,0,7.5,0.1,10,1.4c2.7,1.3,4.4,4,4.4,7.8C391.4,148.1,389.8,150.8,387,152.4z M447.5,203.5H426v-87.9h21.5V203.5z M697.2,203.5h-29.9l-40-60.9v60.9h-43l-8.1-19.6H532.4l-8,19.6h-24.6c-10.2,0-22.2-2.3-29.6-9.7c-7.4-7.5-11.3-17.5-11.3-33.5c0-13.1,2.3-25.2,11.4-34.6c6.8-7,17.5-10.2,32-10.2h20.4v18.8h-20c-7.7,0-12,1.1-16.2,5.2c-3.6,3.7-6.1,10.7-6.1,19.9c0,9.4,1.9,16.2,5.8,20.6c3.2,3.5,9.1,4.5,14.6,4.5h9.5l29.7-68.8h31.6l35.6,83.1v-83.1h32.1l37.1,61.2v-61.2h21.6V203.5z M569.1,165.7l-14.6-35l-15,35H569.1z"/><path fill="#FFF" d="M751,343.8c-5.1,7.5-15.1,11.2-28.6,11.2h-40.7v-18.8h40.6c4,0,6.8-0.5,8.5-2.2c1.5-1.4,2.6-3.3,2.6-5.7c0-2.6-1-4.6-2.6-5.8c-1.5-1.3-3.8-2-7.4-2c-20-0.7-44.7,0.6-44.7-27.2c0-12.7,8.1-26.2,30.2-26.2h41.9v17.7h-38.4c-3.8,0-6.3,0.1-8.5,1.4c-2.3,1.4-3.1,3.5-3.1,6.3c0,3.3,2,5.6,4.6,6.6c2.2,0.8,4.6,1,8.1,1l11.4,0.3c11.4,0.3,19.3,2.3,24,7.2c4.4,4.2,6.4,9.6,6.4,18C755.3,335.1,753.3,340.1,751,343.8z M667.3,309.2c4.4,4.2,5.2,9.6,5.2,18c0,22-12.2,27.8-33.5,27.8h-41.1v-18.8h40.9c4,0,6.8-0.5,8.6-2.2c1.5-1.5,2.5-3.3,2.5-5.8c0-2.6-1-4.6-2.6-5.8c-1.8-1.3-4-2-7.4-2c-19.8-0.7-44.7,0.6-44.7-27.2c0-12.7,8-26.2,30.1-26.2h42.3v18.7h-38.7c-3.8,0-6.4,0.1-8.5,1.4c-2.3,1.4-3.2,3.5-3.2,6.3c0,3.3,2,5.6,4.7,6.6c2.2,0.8,4.6,1,8.1,1l11.4,0.3C652.5,302.3,660.4,304.3,667.3,309.2z M516,267.7h70.4v18.2h-49.3v15.9h48.1v18h-48.1v17.5h49.3v17.7H516V267.7z M488.9,314.7c4.7,1.7,8.5,4.8,10.8,7.4c3.9,4.3,4.3,8.3,4.3,16.1v16.8h-21.2v-10.9c0-5.3,0.5-13.2-3.4-17.3c-3.1-3.1-7.8-3.9-15.4-3.9h-22.6v32.1H420.3v-87.9h48.7c10.7,0,18.5,0.3,25.4,4.3C500.1,275,503.9,280.5,503.9,291.3C503.9,305.3,494.5,312.5,488.9,314.7z M477,303.6c-2.8,1.7-6.3,1.8-10.4,1.8h-25.6v-19.7h26c3.7,0,7.5,0.1,10,1.6c2.7,1.4,4.4,4.1,4.4,7.8C481.4,299.2,479.7,302,477,303.6z M409.5,296.6c0,25.4-18.3,30.5-36.7,30.5h-26.8v29.5h-32.7L292.9,331l-26.9,25.6h-83.4v-88.6h84.8l26.1,25.3l26.7-25.3h59.7c16.5,0,29.6,4.6,29.6,29.6z M241.8,337l-24.5-25.8l24.5-23.1V337z M325.4,347.1l-32.4-25.8l32.4-27V347.1z M373.2,308h-27.2v-22.4h27.5c7.6,0,12.5,2.7,12.5,10.5C386.1,304.1,381.4,308,373.2,308z"/></svg>',
		'mastercard' => '<svg width="50" height="32" viewBox="0 0 750 471"><rect fill="#F4F4F4" width="750" height="471" rx="40"/><circle fill="#EA001B" cx="280" cy="235.5" r="155"/><circle fill="#F79F1A" cx="470" cy="235.5" r="155"/><path fill="#FF5F01" d="M375,115.5c35.4,27.5,58.2,70.8,58.2,119.9s-22.8,92.5-58.2,119.9c-35.4-27.5-58.2-70.8-58.2-119.9S339.6,143,375,115.5z"/></svg>',
		'discover'   => '<svg width="50" height="32" viewBox="0 0 780 501"><path fill="#4D4D4D" d="M55,0C24.6,0,0,24.6,0,55v391c0,30.4,24.6,55,55,55h670c30.4,0,55-24.6,55-55V268.6V55c0-30.4-24.6-55-55-55H55z"/><path fill="#FFF" d="M415.1,161.2c31,0,56.1,23.6,56.1,52.7c0,29.1-25.1,52.7-56.1,52.7s-56-23.6-56-52.7C359.1,184.8,384.2,161.2,415.1,161.2z M327.2,161.9c8.8,0,16.2,1.8,25.2,6.1v22.8c-8.5-7.9-16.3-11.2-21.9-11.2c-19.9,0-35,15-35,34c0,20.1,14.7,34.2,27.3,34.2c9.3,0,17.6-3.1,25.2-10.9v22.8c-9.3,4.1-15.6,5.8-24.5,5.8c-31.3,0-55.6-22.6-55.6-51.7C267.8,184.9,296.1,161.9,327.2,161.9z M230,162.5c11.5,0,22.1,3.7,30.9,11l-10.7,13.2c-5.4-5.6-10.4-8-16.6-8c-8.9,0-15.3,4.7-15.3,11c0,5.4,3.6,8.2,16,12.5c23.4,8,30.3,15.2,30.3,30.9c0,19.2-15,32.6-36.3,32.6c-15.6,0-27-5.8-36.5-18.9l13.3-12c4.7,8.6,12.6,13.2,22.4,13.2c9.2,0,16-6,16-14c0-4.2-2.1-7.7-6.2-10.3c-2.1-1.2-6.2-3-14.2-5.7c-19.3-6.5-25.9-13.5-25.9-27.2C197.2,174.7,211.4,162.5,230,162.5z M464.8,164.2h22.4l28.1,66.6l28.4-66.6h22.3l-44.7,101.7h-11.1L464.8,164.2z M67.4,164.4h30.2c33.3,0,56.5,20.4,56.5,49.6c0,14.6-7.1,28.7-19.1,38.1c-10.1,7.9-21.6,11.4-37.6,11.4H67.4V164.4z M163.5,164.4h20.5v99.1h-20.5V164.4z M575.3,164.4h58.3v16.8h-37.7v22h36.3v16.8h-36.3v26.8h37.7v16.8h-58.3V164.4z M647.1,164.4h30.5c23.7,0,37.3,10.7,37.3,29.3c0,15.2-8.5,25.1-24,28.1l33.2,41.8h-25.3l-28.4-39.8h-2.7v39.8h-20.5V164.4z M667.7,180h6v30h-6c13.1,0,20.1-5.4,20.1-15.3C687.7,184.7,680.8,180,667.7,180z M87.9,181.2v65.6h5.5c13.3,0,21.7-2.4,28.1-7.9c7.1-6,11.4-15.5,11.4-25c0-9.5-4.3-18.7-11.4-24.7c-6.8-5.8-14.8-8-28.1-8H87.9z"/><path fill="#F47216" d="M780,288.4c-26.1,18.3-221,149.3-558.8,212.6h503.8c30.4,0,55-24.6,55-55V288.4z"/></svg>',
		'jcb'        => '<svg width="50" height="32" viewBox="0 0 750 471"><rect fill="#0E4C96" width="750" height="471" rx="40"/><path fill="#FFF" d="M617.2,346.8c0,41.6-33.7,75.4-75.4,75.4H132.8V124.2c0-41.6,33.7-75.4,75.4-75.4h409.1V346.8z"/><path fill="#007B40" d="M483.9,242c11.7,0.3,23.4-0.5,35.1,0.4c11.8,2.2,14.6,20,4.2,25.9c-7.1,3.8-15.6,1.4-23.4,2.1h-15.8V242z M525.7,209.9c2.6,9.2-6.2,17.4-15.1,16.1h-26.7c0.2-8.6-0.3-17.8,0.3-26h16.2C510.6,200.1,521.4,199.2,525.7,209.9z M590.1,74c0.5,17.5,0.1,35.9,0.2,53.8c0,72.6,0.1,145.2-0.1,217.8c-0.5,27.2-24.6,50.8-51.6,51.4c-26.9,0.1-53.9,0-80.9,0V287.3c29.5-0.2,59,0.5,88.4-0.2c13.7-0.9,28.6-9.1,29.3-24c1.6-15.1-12.4-25.5-26-27.3c-4.8-0.1-4.6-1.5,0.4-2.1c13-2.8,23.1-16.2,19.3-29.5c-3.2-13.5-18-18.5-30.3-18.3c-27.1-0.2-54.1,0.2-81.2-0.1c0.2-20.5-0.3-41,0.3-61.5c2.1-26.7,27-49.6,53.6-49.3C537.6,74,563.9,74,590.1,74z"/><path fill="#1D2970" d="M159.7,125c0.4-27.2,24.3-50.6,51.3-50.9c27,0,53.9-0.1,80.9,0c0.1,91,0.2,182,0,273c-1,26.7-24.7,49.5-51.3,50c-27.1,0.1-54.1,0-81.1,0V283.6c26.1,6.2,53.6,8.8,80.3,4.7c16-2.6,33.5-10.4,38.9-26.9c4-14.1,1.8-28.9,2.4-43.4v-33.8h-46.3c-0.2,22.4,0.6,44.9-0.4,67.1c-1.2,13.7-14.5,22.5-27.4,22c-16.1,0.2-48.1-11.6-48.1-11.6C158.9,242.4,159.4,166.8,159.7,125z"/><path fill="#E30138" d="M309.7,197.4c-2.4,0.5-0.5-8.3-1.1-11.6c0.2-21.2-0.3-42.4,0.3-63.5c2.1-26.7,27-49.6,53.7-49c27,0,53.9,0,80.9,0c-0.1,91-0.2,182,0,273c-1,26.7-24.7,49.5-51.4,50c-27,0.1-54,0-81,0V272.7c18.4,15.1,43.5,17.5,66.5,17.5c17.3,0,34.5-2.7,51.3-6.7v-22.8c-18.9,9.4-41.1,15.4-62,10c-14.7-3.6-25.6-17.8-25.4-32.9c-1.7-15.7,7.6-31.7,22.6-36.5c19.2-6,40.1-1.4,58.1,6.4c3.9,2,7.8,4.5,6.3-2l0-17.9c-30.1-7.2-62.1-9.8-92.3-2c-8.7,2.5-17.2,6.2-24.3,12z"/></svg>',
		'diners'     => '<svg width="50" height="32" viewBox="0 0 750 471"><rect fill="#0079BE" width="750" height="471" rx="40"/><path fill="#FFF" d="M584.9,237.9c0-99.4-83-169.1-173.9-169.1h-78.2c-92,0-167.7,69.7-167.7,169.1c0,90.9,75.7,165.6,167.7,165.2h78.2C501.9,373.5,584.9,298.8,584.9,237.9z"/><path fill="#0079BE" d="M333.3,83.9c-84.1,0-152.2,68.3-152.2,152.6c0,84.3,68.1,152.5,152.2,152.6c84.1,0,152.2-68.3,152.2-152.6C485.5,152.2,417.4,83.9,333.3,83.9z"/><path fill="#FFF" d="M237.1,236.1c0.1-41.2,25.7-76.3,62-90.3v180.5C262.8,312.4,237.1,277.3,237.1,236.1z M368.1,326.4V145.8c36.3,13.9,61.9,49,62,90.2C429.9,277.3,404.3,312.4,368.1,326.4z"/></svg>',
		'paypal'     => '<svg width="80" height="22" viewBox="0 0 124 33"><path fill="#253B80" d="M46.2,6.7h-6.8c-0.4,0-0.7,0.3-0.9,0.8l-2.8,17.5c0,0.4,0.2,0.7,0.6,0.7h3.3c0.4,0,0.7-0.3,0.9-0.8l0.7-4.7c0.1-0.5,0.5-0.8,0.9-0.8h2.2c4.5,0,7.1-2.2,7.8-6.5c0.3-1.9,0-3.4-0.9-4.4C50.2,7.4,48.5,6.7,46.2,6.7z M47,13.2c-0.4,2.5-2.2,2.5-4.1,2.5h-1l0.7-4.6c0-0.3,0.3-0.5,0.6-0.5h0.5c1.2,0,2.4,0,3,0.7C47.1,11.7,47.2,12.4,47,13.2z"/><path fill="#253B80" d="M66.7,13.1h-3.3c-0.3,0-0.5,0.2-0.6,0.5l-0.1,0.9l-0.2-0.3c-0.7-1-2.3-1.4-3.9-1.4c-3.6,0-6.7,2.7-7.3,6.6c-0.3,1.9,0.1,3.8,1.2,5c1,1.2,2.4,1.7,4.1,1.7c2.9,0,4.5-1.9,4.5-1.9l-0.1,0.9c0,0.4,0.2,0.7,0.6,0.7h3c0.4,0,0.7-0.3,0.9-0.8l1.8-11.2C67.3,13.4,67.1,13.1,66.7,13.1z M62.1,19.4c-0.3,1.9-1.8,3.1-3.7,3.1c-1,0-1.7-0.3-2.2-0.9c-0.5-0.6-0.7-1.4-0.5-2.3c0.3-1.9,1.8-3.2,3.7-3.2c0.9,0,1.7,0.3,2.2,0.9C62.1,17.6,62.3,18.4,62.1,19.4z"/><path fill="#253B80" d="M84.1,13.1h-3.3c-0.3,0-0.6,0.2-0.8,0.4l-4.5,6.7l-1.9-6.4c-0.1-0.4-0.5-0.7-0.9-0.7h-3.2c-0.4,0-0.7,0.3-0.5,0.8l3.6,10.6l-3.4,4.8c-0.3,0.4,0,0.9,0.5,0.9h3.3c0.3,0,0.6-0.2,0.8-0.4l11-15.8C84.9,13.5,84.6,13.1,84.1,13.1z"/><path fill="#179BD7" d="M95,6.7h-6.8c-0.4,0-0.7,0.3-0.9,0.8l-2.8,17.5c0,0.4,0.2,0.7,0.6,0.7h3.5c0.3,0,0.5-0.2,0.7-0.6l0.8-5c0.1-0.5,0.5-0.8,0.9-0.8h2.2c4.5,0,7.1-2.2,7.8-6.5c0.3-1.9,0-3.4-0.9-4.4C99,7.4,97.3,6.7,95,6.7z M95.8,13.1c-0.4,2.5-2.2,2.5-4.1,2.5h-1l0.7-4.6c0-0.3,0.3-0.5,0.6-0.5h0.5c1.2,0,2.4,0,3,0.7C95.9,11.6,96,12.3,95.8,13.1z"/><path fill="#179BD7" d="M115.4,13.1h-3.3c-0.3,0-0.5,0.2-0.6,0.5l-0.1,0.9l-0.2-0.3c-0.7-1-2.3-1.4-3.9-1.4c-3.6,0-6.7,2.7-7.3,6.6c-0.3,1.9,0.1,3.8,1.2,5c1,1.2,2.4,1.7,4.1,1.7c2.9,0,4.5-1.9,4.5-1.9l-0.1,0.9c0,0.4,0.2,0.7,0.6,0.7h3c0.4,0,0.7-0.3,0.9-0.8l1.8-11.2C116,13.4,115.8,13.1,115.4,13.1z M110.9,19.4c-0.3,1.9-1.8,3.1-3.7,3.1c-0.9,0-1.7-0.3-2.2-0.9c-0.5-0.6-0.7-1.4-0.5-2.3c0.3-1.9,1.8-3.2,3.7-3.2c0.9,0,1.7,0.3,2.2,0.9C110.9,17.6,111.1,18.4,110.9,19.4z"/><path fill="#179BD7" d="M119.3,7.2l-2.8,17.9c0,0.4,0.2,0.7,0.6,0.7h2.8c0.5,0,0.9-0.3,0.9-0.8l2.8-17.5c0-0.4-0.2-0.7-0.6-0.7h-3.2C119.6,6.7,119.4,6.9,119.3,7.2z"/><path fill="#253B80" d="M7.3,29.2l0.5-3.3l-1.2,0H1.1L4.9,1.3c0-0.1,0.1-0.2,0.3-0.3h9.4c3.1,0,5.3,0.6,6.4,1.9c0.5,0.6,0.9,1.2,1,1.9c0.2,0.7,0.2,1.6,0,2.6l0,0.1v0.7l0.5,0.3c0.4,0.2,0.8,0.5,1.1,0.8c0.5,0.5,0.7,1.2,0.9,1.9c0.1,0.8,0.1,1.7-0.1,2.8c-0.2,1.2-0.6,2.3-1.2,3.2c-0.5,0.8-1.1,1.4-1.8,2c-0.7,0.5-1.5,0.9-2.5,1.1c-0.9,0.2-1.9,0.4-3.1,0.4h-0.7c-0.5,0-1,0.2-1.4,0.5c-0.4,0.3-0.7,0.8-0.7,1.3l-0.1,0.3l-0.9,5.9l0,0.2c0,0.1,0,0.1-0.1,0.1c0,0-0.1,0-0.1,0H7.3z"/><path fill="#179BD7" d="M23,7.7c0,0.2-0.1,0.4-0.1,0.5c-1.2,6.4-5.5,8.5-10.9,8.5H9.3c-0.7,0-1.2,0.5-1.3,1.1l-1.4,8.9l-0.4,2.5c0,0.4,0.3,0.8,0.7,0.8h4.9c0.6,0,1.1-0.4,1.2-1l0-0.2l0.9-5.8l0.1-0.3c0.1-0.6,0.6-1,1.2-1h0.7c4.7,0,8.4-1.9,9.5-7.5c0.5-2.3,0.2-4.3-1-5.6C24.2,8.3,23.6,8,23,7.7z"/><path fill="#222D65" d="M21.8,7.2c-0.4-0.1-0.8-0.2-1.2-0.3c-0.4-0.1-0.8-0.1-1.3-0.2c-0.8-0.1-1.7-0.1-2.4-0.2h-7.4c-0.4,0-0.8,0.1-1.2,0.5c-0.3,0.3-0.4,0.7-0.5,1l-1.6,9.9l0,0.3c0.1-0.7,0.7-1.1,1.3-1.1h2.8c5.4,0,9.6-2.2,10.9-8.5c0-0.2,0.1-0.4,0.1-0.5c-0.3-0.2-0.7-0.3-1-0.4C21.9,7.2,21.8,7.2,21.8,7.2z"/><path fill="#253B80" d="M9.6,7.7c0.1-0.3,0.2-0.7,0.5-1c0.3-0.3,0.7-0.5,1.2-0.5h7.4c0.9,0,1.7,0.1,2.4,0.2c0.5,0.1,1,0.2,1.5,0.4c0.4,0.1,0.7,0.3,1,0.4c0.4-2.3,0-3.9-1.3-5.4C20.4,0.7,17.9,0,14.6,0H5.2C4.6,0,4,0.5,3.9,1.1L0,25.9c0,0.5,0.3,0.9,0.8,0.9h5.8l1.5-9.2L9.6,7.7z"/></svg>',
	);

	/**
	 * Register all WordPress hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_shortcode( 'locale-coupon', array( $this, 'shortcode_coupon' ) );
	}

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/coupon-popup',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_coupon_popup' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * GET /blocks/v1/coupon-popup
	 *
	 * Returns geo-targeted coupon popup HTML with city-level geolocation.
	 *
	 * @param \WP_REST_Request $request REST request object.
	 * @return \WP_REST_Response
	 */
	public function get_coupon_popup( \WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		$geo  = Blocks_Geolocation::get_location();
		$html = $this->build_popup_html( $geo );

		$response = new \WP_REST_Response(
			array(
				'html'      => $html,
				'country'   => $geo->country,
				'state'     => $geo->state,
				'city'      => $geo->city,
				'timezone'  => $geo->timezone,
				'postal'    => $geo->postal,
				'block'     => $this->get_block_title( $geo->country ),
				'timestamp' => ( new \DateTime( 'now', new \DateTimeZone( self::TIMEZONE ) ) )->format( 'c' ),
			),
			200
		);

		$response->header( 'Cache-Control', 'private, no-cache' );

		return $response;
	}

	/**
	 * Shortcode [locale-coupon].
	 *
	 * @return string
	 */
	public function shortcode_coupon() {
		$geo = Blocks_Geolocation::get_location();
		return $this->build_popup_html( $geo );
	}

	/**
	 * Get block title for country code.
	 *
	 * @param string $country Country ISO code.
	 * @return string
	 */
	private function get_block_title( $country ) {
		$country_lower = strtolower( $country );

		return isset( self::COUNTRY_BLOCKS[ $country_lower ] )
			? self::COUNTRY_BLOCKS[ $country_lower ]
			: ( $this->is_early_bird_hours() ? 'early bird' : 'usa' );
	}

	/**
	 * Check if current time is within early bird hours (EST).
	 *
	 * @return bool
	 */
	private function is_early_bird_hours() {
		$now  = new \DateTime( 'now', new \DateTimeZone( self::TIMEZONE ) );
		$hour = (int) $now->format( 'G' );

		return $hour >= self::EARLY_BIRD_START && $hour <= self::EARLY_BIRD_END;
	}

	/**
	 * Build popup HTML.
	 *
	 * @param Blocks_Geolocation_Data $geo Geolocation data.
	 * @return string
	 */
	private function build_popup_html( Blocks_Geolocation_Data $geo ) {
		$block_title   = $this->get_block_title( $geo->country );
		$classes       = $this->build_css_classes( $geo );
		$block_content = do_shortcode( sprintf( '[block title="%s"]', esc_attr( $block_title ) ) );
		$payment_icons = self::build_payment_icons();

		return sprintf(
			'<div id="locale" class="%s">%s%s</div>',
			esc_attr( $classes ),
			$block_content,
			$payment_icons
		);
	}

	/**
	 * Build CSS classes for the popup wrapper.
	 *
	 * @param Blocks_Geolocation_Data $geo Geolocation data.
	 * @return string
	 */
	private function build_css_classes( Blocks_Geolocation_Data $geo ) {
		$classes = array( 'locale' );

		if ( $geo->country_lower ) {
			$classes[] = 'locale-' . sanitize_html_class( $geo->country_lower );
		}

		if ( $geo->country_full ) {
			$classes[] = 'locale-' . sanitize_html_class( $geo->country_full );
		}

		if ( $geo->state_lower ) {
			$classes[] = 'locale-' . sanitize_html_class( $geo->state_lower );
		}

		if ( $geo->state_full ) {
			$classes[] = 'locale-' . sanitize_html_class( $geo->state_full );
		}

		if ( $geo->city ) {
			$classes[] = 'locale-' . sanitize_html_class( strtolower( $geo->city ) );
		}

		return implode( ' ', $classes );
	}

	/**
	 * Build payment method icons HTML.
	 *
	 * paymentAccepted schema belongs to LocalBusiness, not Organization, so the
	 * icon list carries no microdata.
	 *
	 * @return string
	 */
	public static function build_payment_icons() {
		$icons = array();

		foreach ( self::PAYMENT_SVGS as $slug => $svg ) {
			$label   = self::PAYMENT_LABELS[ $slug ];
			$icons[] = sprintf(
				'<span class="payment-icon payment-%s-icon" role="img" aria-label="Pay with %s" title="%s accepted">%s</span>',
				esc_attr( $slug ),
				esc_attr( $label ),
				esc_attr( $label ),
				$svg
			);
		}

		return sprintf(
			'<figure class="payment-methods tac"><figcaption class="payment-label screen-reader-text">Secure Payment Methods</figcaption><div class="payment-icons" role="group" aria-label="Accepted payment methods" style="display:flex;gap:8px;justify-content:center;align-items:center;flex-wrap:wrap">%s</div></figure>',
			implode( '', $icons )
		);
	}
}
