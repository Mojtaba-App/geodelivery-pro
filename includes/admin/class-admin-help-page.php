<?php
/**
 * Admin Help / documentation hub.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Admin_Help_Page
 */
class GeoDelivery_Pro_Admin_Help_Page {

	/**
	 * Security.
	 *
	 * @var GeoDelivery_Pro_Security
	 */
	private $security;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Security $security Security.
	 */
	public function __construct( GeoDelivery_Pro_Security $security ) {
		$this->security = $security;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_page' ), 50 );
	}

	/**
	 * Help submenu.
	 *
	 * @return void
	 */
	public function register_page() {
		add_submenu_page(
			'geodelivery-pro',
			__( 'Help & Docs', 'geodelivery-pro' ),
			__( 'Help & Docs', 'geodelivery-pro' ),
			GeoDelivery_Pro_Security::CAP_MANAGE,
			'geodelivery-pro-help',
			array( $this, 'render' )
		);
	}

	/**
	 * Render help UI.
	 *
	 * @return void
	 */
	public function render() {
		$this->security->current_user_can_manage( true );

		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'start'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$allowed = array( 'start', 'checkout', 'courier', 'tools', 'developer' );
		if ( ! in_array( $section, $allowed, true ) ) {
			$section = 'start';
		}

		$doc_files = array(
			'INSTALL.md'           => __( 'Installation', 'geodelivery-pro' ),
			'USER.md'              => __( 'Store manager guide', 'geodelivery-pro' ),
			'TESTING.md'           => __( 'Live WordPress QA', 'geodelivery-pro' ),
			'DEVELOPER.md'         => __( 'Developer guide', 'geodelivery-pro' ),
			'ARCHITECTURE.md'      => __( 'Architecture', 'geodelivery-pro' ),
			'RELEASE_CHECKLIST.md' => __( 'Release checklist', 'geodelivery-pro' ),
		);

		$doc_slug = isset( $_GET['doc'] ) ? sanitize_file_name( wp_unslash( $_GET['doc'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$doc_body = '';
		$doc_title = '';
		if ( $doc_slug && isset( $doc_files[ $doc_slug ] ) ) {
			$path = GEODELIVERY_PRO_PATH . 'docs/' . $doc_slug;
			if ( is_readable( $path ) ) {
				$raw      = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
				$doc_body = $this->markdown_to_safe_html( $raw );
				$doc_title = $doc_files[ $doc_slug ];
				$section   = 'docs';
			}
		}

		include GEODELIVERY_PRO_PATH . 'templates/admin-help.php';
	}

	/**
	 * Very small Markdown → HTML converter (headings, lists, code, paragraphs).
	 *
	 * @param string $md Markdown.
	 * @return string
	 */
	private function markdown_to_safe_html( $md ) {
		$lines  = preg_split( '/\R/', (string) $md );
		$html   = array();
		$in_ul  = false;
		$in_code = false;
		$code   = array();

		foreach ( $lines as $line ) {
			if ( preg_match( '/^```/', $line ) ) {
				if ( $in_code ) {
					$html[]  = '<pre class="gdp-help__code"><code>' . esc_html( implode( "\n", $code ) ) . '</code></pre>';
					$code    = array();
					$in_code = false;
				} else {
					if ( $in_ul ) {
						$html[] = '</ul>';
						$in_ul  = false;
					}
					$in_code = true;
				}
				continue;
			}
			if ( $in_code ) {
				$code[] = $line;
				continue;
			}

			if ( preg_match( '/^(#{1,3})\s+(.+)$/', $line, $m ) ) {
				if ( $in_ul ) {
					$html[] = '</ul>';
					$in_ul  = false;
				}
				$level  = strlen( $m[1] );
				$html[] = '<h' . $level . '>' . esc_html( trim( $m[2] ) ) . '</h' . $level . '>';
				continue;
			}

			if ( preg_match( '/^\|\s*.+\s*\|/', $line ) || preg_match( '/^\|?[\s\-:|]+$/', $line ) ) {
				// Skip markdown tables as raw lines in a pre block grouping later — keep as paragraph text.
				if ( $in_ul ) {
					$html[] = '</ul>';
					$in_ul  = false;
				}
				$html[] = '<p class="gdp-help__table-line"><code>' . esc_html( $line ) . '</code></p>';
				continue;
			}

			if ( preg_match( '/^[-*]\s+(.+)$/', $line, $m ) ) {
				if ( ! $in_ul ) {
					$html[] = '<ul>';
					$in_ul  = true;
				}
				$html[] = '<li>' . $this->inline_format( $m[1] ) . '</li>';
				continue;
			}

			if ( '' === trim( $line ) ) {
				if ( $in_ul ) {
					$html[] = '</ul>';
					$in_ul  = false;
				}
				continue;
			}

			if ( $in_ul ) {
				$html[] = '</ul>';
				$in_ul  = false;
			}
			$html[] = '<p>' . $this->inline_format( $line ) . '</p>';
		}

		if ( $in_ul ) {
			$html[] = '</ul>';
		}
		if ( $in_code ) {
			$html[] = '<pre class="gdp-help__code"><code>' . esc_html( implode( "\n", $code ) ) . '</code></pre>';
		}

		return implode( "\n", $html );
	}

	/**
	 * Escape + light inline `code` and **bold**.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private function inline_format( $text ) {
		$text = esc_html( $text );
		$text = preg_replace( '/`([^`]+)`/', '<code>$1</code>', $text );
		$text = preg_replace( '/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text );
		return $text;
	}
}
