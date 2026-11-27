<?php if ( ! defined( 'ABSPATH' ) ) { exit; }


add_action( 'widgets_init', 'juicenet_gdpr_load_widget' );
// Register and load the widget
function juicenet_gdpr_load_widget() {
    register_widget( 'juicenet_gdpr_widget' );
}

 
// Creating the widget 
class juicenet_gdpr_widget extends WP_Widget {
 
	function __construct() {
		parent::__construct(
		 
			// Base ID of widget
			'juicenet_gdpr_widget', 
			 
			// Widget name will appear in UI
			__( 'JuiceNet GDPR Widget', 'juicenet-gdpr' ), 
			 
			// Widget description
			array( 'description' => __( 'Shows links to the privacy and cookie policy pages', 'juicenet-gdpr' ), ) 
		
		);
	}
 
	// Creating widget front-end
	 
	public function widget( $args, $instance ) {
		$title = apply_filters( 'widget_title', isset( $instance['title'] ) ? $instance['title'] : '' );
		 
		// before and after widget arguments are defined by themes
		echo wp_kses_post( $args['before_widget'] );
		if ( ! empty( $title ) )
		echo wp_kses_post( $args['before_title'] ) . esc_html( $title ) . wp_kses_post( $args['after_title'] );

		$privacy_url = juicenet_gdpr_page_url( 'privacy_page' );
		$cookie_url  = juicenet_gdpr_page_url( 'cookie_page' );
		$links = array();
		if ( '' !== $privacy_url ) {
			$links[] = '<a href="' . esc_url( $privacy_url ) . '" class="juice-cs-cookie-policy-lnk">' . esc_html__( 'Privacy policy', 'juicenet-gdpr' ) . '</a>';
		}
		if ( '' !== $cookie_url ) {
			$links[] = '<a href="' . esc_url( $cookie_url ) . '" class="juice-cs-cookie-policy-lnk">' . esc_html__( 'Cookie policy', 'juicenet-gdpr' ) . '</a>';
		}

		if ( empty( $links ) ) {
			echo esc_html__( 'Configure Link from JuiceNet GDPR Admin Page', 'juicenet-gdpr' );
		} else {
			echo implode( ' - ', $links ); // phpcs:ignore WordPress.Security.EscapeOutput -- link già escapati sopra
		}
		
		echo wp_kses_post( $args['after_widget'] );
	}
         
	// Widget Backend 
	public function form( $instance ) {
		if ( isset( $instance[ 'title' ] ) ) {
			$title = $instance[ 'title' ];
		} else {
			$title = __( 'GDPR', 'juicenet-gdpr' );
		}
		// Widget admin form
		?>
		<p>
		<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'juicenet-gdpr' ); ?></label> 
		<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
		</p>
		<?php 
	}
     
	// Updating widget replacing old instances with new
	public function update( $new_instance, $old_instance ) {
		$instance = array();
		$instance['title'] = ( ! empty( $new_instance['title'] ) ) ? sanitize_text_field( $new_instance['title'] ) : '';
		return $instance;
	}
} // Class juicenet_gdpr_widget ends here



