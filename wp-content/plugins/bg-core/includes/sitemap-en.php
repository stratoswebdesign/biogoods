<?php
/**
 * Az angol oldalak oldaltérképe (/wp-sitemap-en-1.xml), a WordPress beépített oldaltérképének részeként.
 */

defined( 'ABSPATH' ) || exit;

class BG_Sitemap_En extends WP_Sitemaps_Provider {

	public function __construct() {
		$this->name        = 'en';
		$this->object_type = 'en';
	}

	public function get_url_list( $page_num, $object_subtype = '' ) {
		if ( 1 !== (int) $page_num ) {
			return array();
		}
		return BG_I18n::in( 'en', function () {
			$list = array();
			$skip = array( 'fooldal', 'kosar', 'penztar', 'fiokom', 'recept', 'varos' );
			foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $p ) {
				if ( ! in_array( $p->post_name, $skip, true ) && isset( BG_I18n::data( 'slugs' )['titles'][ $p->post_name ] ) ) {
					$list[] = array( 'loc' => get_permalink( $p ) );
				}
			}
			array_unshift( $list, array( 'loc' => home_url( '/' ) ) );
			foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) ) as $t ) {
				$list[] = array( 'loc' => get_term_link( $t ) );
			}
			foreach ( bg_catalog_products() as $p ) {
				$list[] = array( 'loc' => get_permalink( $p['wid'] ), 'lastmod' => get_post_modified_time( DATE_W3C, true, $p['wid'] ) );
			}
			return $list;
		} );
	}

	public function get_max_num_pages( $object_subtype = '' ) {
		return 1;
	}
}
