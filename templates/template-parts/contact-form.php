<?php
/**
 * Contact form: [acorn_contact_form] / WPBakery "Contact Form".
 *
 * Our own markup and styles, posting straight to the JotForm form (same fields, so submissions,
 * notifications and the thank-you page are still set up in JotForm).
 *
 * $args['form_id']  JotForm form ID
 * $args['button']   submit button text
 * $args['el_class'] extra classes
 *
 * JotForm field names (q3_name[first] ...) must match the form; if fields are added or
 * renamed in JotForm, update them here.
 *
 * Theme override: acorn-site-customizations/template-parts/contact-form.php
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

$acorn_form_id = preg_replace( '/\D/', '', (string) ( $args['form_id'] ?? '' ) );
if ( ! $acorn_form_id ) {
	return;
}
$acorn_uid     = 'acorn-cf-' . wp_unique_id();
$acorn_classes = trim( 'acorn-contact-form ' . ( $args['el_class'] ?? '' ) );
?>
<form class="<?php echo esc_attr( $acorn_classes ); ?>" id="<?php echo esc_attr( $acorn_uid ); ?>" action="https://submit.jotform.com/submit/<?php echo esc_attr( $acorn_form_id ); ?>" method="post" accept-charset="utf-8" autocomplete="on">
	<input type="hidden" name="formID" value="<?php echo esc_attr( $acorn_form_id ); ?>">
	<input type="hidden" class="acorn-cf-spc" name="simple_spc" value="<?php echo esc_attr( $acorn_form_id ); ?>">
	<input type="hidden" name="website" value="">

	<p class="acorn-cf-field">
		<label for="<?php echo esc_attr( $acorn_uid ); ?>-first"><?php esc_html_e( 'First name', 'acorn-site-customizations' ); ?> <span class="acorn-cf-req" aria-hidden="true">*</span></label>
		<input type="text" id="<?php echo esc_attr( $acorn_uid ); ?>-first" name="q3_name[first]" autocomplete="given-name" required>
	</p>
	<p class="acorn-cf-field">
		<label for="<?php echo esc_attr( $acorn_uid ); ?>-last"><?php esc_html_e( 'Last name', 'acorn-site-customizations' ); ?> <span class="acorn-cf-req" aria-hidden="true">*</span></label>
		<input type="text" id="<?php echo esc_attr( $acorn_uid ); ?>-last" name="q3_name[last]" autocomplete="family-name" required>
	</p>
	<p class="acorn-cf-field">
		<label for="<?php echo esc_attr( $acorn_uid ); ?>-email"><?php esc_html_e( 'Email', 'acorn-site-customizations' ); ?> <span class="acorn-cf-req" aria-hidden="true">*</span></label>
		<input type="email" id="<?php echo esc_attr( $acorn_uid ); ?>-email" name="q4_email" autocomplete="email" required>
	</p>
	<p class="acorn-cf-field">
		<label for="<?php echo esc_attr( $acorn_uid ); ?>-phone"><?php esc_html_e( 'Phone', 'acorn-site-customizations' ); ?></label>
		<input type="tel" id="<?php echo esc_attr( $acorn_uid ); ?>-phone" name="q7_phoneNumber[full]" autocomplete="tel">
	</p>
	<p class="acorn-cf-field acorn-cf-wide">
		<label for="<?php echo esc_attr( $acorn_uid ); ?>-company"><?php esc_html_e( 'Company', 'acorn-site-customizations' ); ?></label>
		<input type="text" id="<?php echo esc_attr( $acorn_uid ); ?>-company" name="q5_companyName" autocomplete="organization">
	</p>
	<p class="acorn-cf-field acorn-cf-wide">
		<label for="<?php echo esc_attr( $acorn_uid ); ?>-message"><?php esc_html_e( 'What are you working on?', 'acorn-site-customizations' ); ?></label>
		<textarea id="<?php echo esc_attr( $acorn_uid ); ?>-message" name="q9_tellUs" rows="3"></textarea>
	</p>
	<p class="acorn-cf-actions acorn-cf-wide">
		<button type="submit"><?php echo esc_html( $args['button'] ?? '' ); ?></button>
	</p>
</form>
<script>
	/* JotForm's spam check: its own embed sets this value with script, so bots without JS are flagged. */
	document.querySelectorAll( '#<?php echo esc_js( $acorn_uid ); ?> .acorn-cf-spc' ).forEach( function ( el ) {
		el.value = '<?php echo esc_js( $acorn_form_id . '-' . $acorn_form_id ); ?>';
	} );
</script>
