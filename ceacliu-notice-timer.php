<?php
/**
 * Plugin Name:       Ceacliu Notice Timer
 * Plugin URI:        https://ceacliustudio.github.io/ceacliu-notice-timer-demo/
 * Description:       Show a scheduled announcement on your WordPress site and automatically restore your regular message.
 * Version:           1.0.0
 * Author:            Ceacliu Studios
 * Author URI:        https://github.com/ceacliustudio
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ceacliu-notice-timer
 * Domain Path:       /languages
 */

namespace CeacliuNoticeTimer;

defined( 'ABSPATH' ) || exit;

const OPTION = 'ceacliu_notice_timer_settings';
const VERSION = '1.0.0';
const DATE_FORMAT = 'Y-m-d\TH:i';

function settings(): array {
	return wp_parse_args(
		get_option( OPTION, array() ),
		array( 'message' => '', 'fallback' => '', 'start' => 0, 'end' => 0, 'automatic' => false )
	);
}

function parse_date( string $value ): ?int {
	if ( ! preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}$/D', $value ) ) {
		return null;
	}
	$date = \DateTimeImmutable::createFromFormat( '!' . DATE_FORMAT, $value, wp_timezone() );
	if ( ! $date || $date->format( DATE_FORMAT ) !== $value ) {
		return null;
	}
	return $date->getTimestamp();
}

/** Key of the short-lived copy of a rejected form, so the admin does not have to type everything again. */
function draft_key(): string {
	return 'ceacliu_notice_timer_draft_' . get_current_user_id();
}

function sanitize_settings( $input ): array {
	if ( ! is_array( $input ) ) {
		return settings();
	}
	$value = static function ( string $key ) use ( $input ): string {
		return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? trim( $input[ $key ] ) : '';
	};
	$message = sanitize_textarea_field( $value( 'message' ) );
	// WordPress can sanitize an option twice on its first save.
	$start   = is_int( $input['start'] ?? null ) ? $input['start'] : parse_date( $value( 'start' ) );
	$end     = is_int( $input['end'] ?? null ) ? $input['end'] : parse_date( $value( 'end' ) );
	if ( ( $message !== '' || ! empty( $input['start'] ) || ! empty( $input['end'] ) )
		&& ( $message === '' || $start === null || $end === null || $end <= $start ) ) {
		if ( function_exists( 'add_settings_error' ) ) {
			add_settings_error(
				OPTION,
				'invalid_schedule',
				__( 'Enter a scheduled message and a valid start and end time. The end must be after the start. To remove a schedule, clear the message and both dates.', 'ceacliu-notice-timer' )
			);
		}
		// Keep what was typed for the next screen; the saved settings stay as they were.
		set_transient(
			draft_key(),
			array(
				'message'   => $message,
				'fallback'  => sanitize_textarea_field( $value( 'fallback' ) ),
				'start'     => sanitize_text_field( $value( 'start' ) ),
				'end'       => sanitize_text_field( $value( 'end' ) ),
				'automatic' => $value( 'automatic' ) === '1',
			),
			MINUTE_IN_SECONDS
		);
		return settings();
	}
	delete_transient( draft_key() );
	return array(
		'message'   => $message,
		'fallback'  => sanitize_textarea_field( $value( 'fallback' ) ),
		'start'     => $start ?? 0,
		'end'       => $end ?? 0,
		'automatic' => $value( 'automatic' ) === '1' || ( $input['automatic'] ?? false ) === true,
	);
}

function register_settings(): void {
	register_setting( 'ceacliu_notice_timer', OPTION, array( 'type' => 'array', 'sanitize_callback' => __NAMESPACE__ . '\\sanitize_settings' ) );
}

function add_settings_page(): void {
	add_options_page( 'Ceacliu Notice Timer', 'Notice Timer', 'manage_options', 'ceacliu-notice-timer', __NAMESPACE__ . '\\settings_page' );
}

function settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$options = settings();
	$start   = $options['start'] ? wp_date( DATE_FORMAT, $options['start'] ) : '';
	$end     = $options['end'] ? wp_date( DATE_FORMAT, $options['end'] ) : '';
	$draft   = get_transient( draft_key() );
	if ( is_array( $draft ) ) {
		delete_transient( draft_key() );
		$options = array_merge( $options, array_intersect_key( $draft, array_flip( array( 'message', 'fallback', 'automatic' ) ) ) );
		$start   = (string) ( $draft['start'] ?? '' );
		$end     = (string) ( $draft['end'] ?? '' );
	}
	?>
	<div class="wrap">
		<h1>Ceacliu Notice Timer</h1>
		<p><?php esc_html_e( 'Place [ceacliu_notice_timer] in a Shortcode block, or enable automatic display below.', 'ceacliu-notice-timer' ); ?></p>
		<p>
			<?php
			/* translators: %s: the site time zone, e.g. Europe/Bucharest */
			printf( esc_html__( 'Site time zone: %s', 'ceacliu-notice-timer' ), esc_html( wp_timezone_string() ) );
			?>
		</p>
		<?php settings_errors( OPTION ); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'ceacliu_notice_timer' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ceacliu-notice-timer-message"><?php esc_html_e( 'Scheduled message', 'ceacliu-notice-timer' ); ?></label></th>
					<td><textarea id="ceacliu-notice-timer-message" name="<?php echo esc_attr( OPTION ); ?>[message]" class="large-text" rows="3"><?php echo esc_textarea( $options['message'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="ceacliu-notice-timer-start"><?php esc_html_e( 'Show from', 'ceacliu-notice-timer' ); ?></label></th>
					<td><input type="datetime-local" id="ceacliu-notice-timer-start" name="<?php echo esc_attr( OPTION ); ?>[start]" value="<?php echo esc_attr( $start ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ceacliu-notice-timer-end"><?php esc_html_e( 'Hide at', 'ceacliu-notice-timer' ); ?></label></th>
					<td><input type="datetime-local" id="ceacliu-notice-timer-end" name="<?php echo esc_attr( OPTION ); ?>[end]" value="<?php echo esc_attr( $end ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ceacliu-notice-timer-fallback"><?php esc_html_e( 'Regular message', 'ceacliu-notice-timer' ); ?></label></th>
					<td>
						<textarea id="ceacliu-notice-timer-fallback" name="<?php echo esc_attr( OPTION ); ?>[fallback]" class="large-text" rows="3" aria-describedby="ceacliu-notice-timer-fallback-help"><?php echo esc_textarea( $options['fallback'] ); ?></textarea>
						<p class="description" id="ceacliu-notice-timer-fallback-help"><?php esc_html_e( 'Shown before and after the scheduled message. Leave blank to hide the banner outside its schedule.', 'ceacliu-notice-timer' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Automatic display', 'ceacliu-notice-timer' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( OPTION ); ?>[automatic]" value="1" <?php checked( $options['automatic'] ); ?>> <?php esc_html_e( 'Show at the top of the site on themes that support wp_body_open.', 'ceacliu-notice-timer' ); ?></label></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

function has_content(): bool {
	$options = settings();
	return $options['message'] !== '' || $options['fallback'] !== '';
}

/** The CSS and JS load only where a banner can appear: automatic display, or a page with the shortcode. */
function enqueue_assets(): void {
	$url = plugin_dir_url( __FILE__ );
	wp_register_style( 'ceacliu-notice-timer', $url . 'assets/ceacliu-notice-timer.css', array(), VERSION );
	wp_register_script( 'ceacliu-notice-timer', $url . 'assets/ceacliu-notice-timer.js', array(), VERSION, true );
	if ( ! has_content() ) {
		return;
	}
	$post = get_post();
	if ( settings()['automatic'] || ( is_singular() && $post && has_shortcode( (string) $post->post_content, 'ceacliu_notice_timer' ) ) ) {
		wp_enqueue_style( 'ceacliu-notice-timer' );
		wp_enqueue_script( 'ceacliu-notice-timer' );
	}
}

function render_notice(): string {
	$options = settings();
	if ( $options['message'] === '' && $options['fallback'] === '' ) {
		return '';
	}
	// The shortcode can also sit in a widget or a template: load the files there too.
	wp_enqueue_style( 'ceacliu-notice-timer' );
	wp_enqueue_script( 'ceacliu-notice-timer' );
	$now    = time();
	$active = $options['start'] <= $now && $now < $options['end'] && $options['message'] !== '';
	$text   = $active ? $options['message'] : $options['fallback'];
	return sprintf(
		'<div class="ceacliu-notice-timer" data-ceacliu-notice-timer data-start="%1$s" data-end="%2$s" aria-live="polite"><p class="ceacliu-notice-timer__message"%3$s>%4$s</p><template data-scheduled>%5$s</template><template data-regular>%6$s</template></div>',
		esc_attr( (string) $options['start'] ),
		esc_attr( (string) $options['end'] ),
		$text === '' ? ' hidden' : '',
		esc_html( $text ),
		esc_html( $options['message'] ),
		esc_html( $options['fallback'] )
	);
}

function render_automatic_notice(): void {
	if ( settings()['automatic'] ) {
		echo render_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Dynamic values are escaped in render_notice().
	}
}

function settings_link( array $links ): array {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=ceacliu-notice-timer' ) ) . '">' . esc_html__( 'Settings', 'ceacliu-notice-timer' ) . '</a>' );
	return $links;
}

add_action( 'admin_init', __NAMESPACE__ . '\\register_settings' );
add_action( 'admin_menu', __NAMESPACE__ . '\\add_settings_page' );
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_assets' );
add_action( 'wp_body_open', __NAMESPACE__ . '\\render_automatic_notice' );
add_shortcode( 'ceacliu_notice_timer', __NAMESPACE__ . '\\render_notice' );
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), __NAMESPACE__ . '\\settings_link' );
