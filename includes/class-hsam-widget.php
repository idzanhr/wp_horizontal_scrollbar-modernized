<?php
/**
 * Sidebar widget.
 *
 * @package HSAM
 */

defined( 'ABSPATH' ) || exit;

/**
 * Widget showing the scrolling ticker for one group.
 */
class HSAM_Widget extends WP_Widget {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'hsam_ticker',
			__( 'Scrolling Announcement (Modernized)', 'horizontal-scrolling-announcement-modernized' ),
			array(
				'classname'             => 'widget_text hsam-widget',
				'description'           => __( 'Horizontal scrolling announcement', 'horizontal-scrolling-announcement-modernized' ),
				'show_instance_in_rest' => true,
			)
		);
	}

	/**
	 * Front-end output.
	 *
	 * @param array $args     Sidebar arguments.
	 * @param array $instance Settings.
	 */
	public function widget( $args, $instance ) {
		$instance = wp_parse_args( (array) $instance, $this->defaults() );
		$title    = apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base );

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- sidebar markup comes from the theme; ticker is escaped.
		echo $args['before_widget'];
		if ( '' !== (string) $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title'];
		}
		echo hsam_shortcode(
			array(
				'group'        => $instance['group'],
				'scrollamount' => $instance['scrollamount'],
				'scrolldelay'  => $instance['scrolldelay'],
				'direction'    => $instance['direction'],
			)
		);
		echo $args['after_widget'];
		// phpcs:enable
	}

	/**
	 * Save settings.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$new = wp_parse_args( (array) $new_instance, $this->defaults() );
		return array(
			'title'        => sanitize_text_field( $new['title'] ),
			'scrollamount' => '' === $new['scrollamount'] ? '' : (string) absint( $new['scrollamount'] ),
			'scrolldelay'  => '' === $new['scrolldelay'] ? '' : (string) absint( $new['scrolldelay'] ),
			'direction'    => in_array( $new['direction'], array( 'left', 'right' ), true ) ? $new['direction'] : '',
			'group'        => sanitize_text_field( $new['group'] ),
		);
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Settings.
	 * @return string
	 */
	public function form( $instance ) {
		$instance = wp_parse_args( (array) $instance, $this->defaults() );
		$fields   = array(
			'title'        => __( 'Title', 'horizontal-scrolling-announcement-modernized' ),
			'scrollamount' => __( 'Scroll amount (empty = default)', 'horizontal-scrolling-announcement-modernized' ),
			'scrolldelay'  => __( 'Scroll delay (empty = default)', 'horizontal-scrolling-announcement-modernized' ),
			'group'        => __( 'Group (empty = all groups)', 'horizontal-scrolling-announcement-modernized' ),
		);
		foreach ( $fields as $key => $label ) {
			printf(
				'<p><label for="%1$s">%2$s</label><input class="widefat" id="%1$s" name="%3$s" type="text" value="%4$s" /></p>',
				esc_attr( $this->get_field_id( $key ) ),
				esc_html( $label ),
				esc_attr( $this->get_field_name( $key ) ),
				esc_attr( $instance[ $key ] )
			);
		}
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'direction' ) ); ?>"><?php esc_html_e( 'Direction', 'horizontal-scrolling-announcement-modernized' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'direction' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'direction' ) ); ?>">
				<option value=""><?php esc_html_e( 'Default', 'horizontal-scrolling-announcement-modernized' ); ?></option>
				<option value="left" <?php selected( $instance['direction'], 'left' ); ?>><?php esc_html_e( 'Right to left', 'horizontal-scrolling-announcement-modernized' ); ?></option>
				<option value="right" <?php selected( $instance['direction'], 'right' ); ?>><?php esc_html_e( 'Left to right', 'horizontal-scrolling-announcement-modernized' ); ?></option>
			</select>
		</p>
		<?php
		return '';
	}

	/**
	 * Default settings.
	 *
	 * @return array<string,string>
	 */
	private function defaults() {
		return array(
			'title'        => '',
			'scrollamount' => '',
			'scrolldelay'  => '',
			'direction'    => '',
			'group'        => '',
		);
	}
}
