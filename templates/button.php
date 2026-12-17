<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WhatsApp order button template.
 *
 * Expected variables:
 *
 * @var string $whatsapp_url           Encoded WhatsApp URL.
 * @var string $button_text            Button label.
 * @var string $button_background_color Button background color.
 * @var string $button_text_color      Button text color.
 * @var string $link_target            Link target.
 * @var string $confirmation_message   Click confirmation message.
 *
 * @package MIDR_WooCommerce_WhatsApp_Orders
 */
?>
<a
	href="<?php echo esc_attr( $whatsapp_url ); ?>"
	class="button alt midr-wwao-button"
	target="<?php echo esc_attr( $link_target ); ?>"
	rel="noopener noreferrer"
	data-background-color="<?php echo esc_attr( $button_background_color ); ?>"
	data-text-color="<?php echo esc_attr( $button_text_color ); ?>"
	data-confirmation-message="<?php echo esc_attr( $confirmation_message ); ?>"
>
	<?php echo esc_html( $button_text ); ?>
</a>
