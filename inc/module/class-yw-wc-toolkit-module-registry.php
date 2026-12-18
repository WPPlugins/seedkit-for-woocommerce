<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Collects every YW WC Toolkit module instance so the settings page and the
 * core plugin class can loop over "all modules" without knowing about each
 * one individually. New modules only need to be registered here (in the
 * core plugin class) — nothing else in the framework needs to change.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/inc/module
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

class YW_WC_Toolkit_Module_Registry {

	/**
	 * @var YW_WC_Toolkit_Module[]
	 */
	private $modules = array();

	/**
	 * @param YW_WC_Toolkit_Module $module
	 */
	public function register( $module ) {
		$this->modules[ $module->get_slug() ] = $module;
	}

	/**
	 * @return YW_WC_Toolkit_Module[] Keyed by module slug.
	 */
	public function get_all() {
		return $this->modules;
	}

	/**
	 * @param string $slug
	 * @return YW_WC_Toolkit_Module|null
	 */
	public function get( $slug ) {
		return isset( $this->modules[ $slug ] ) ? $this->modules[ $slug ] : null;
	}

	/**
	 * Register hooks for every enabled module. Called once during plugin bootstrap.
	 */
	public function init_all() {
		foreach ( $this->modules as $module ) {
			$module->maybe_init();
		}
	}
}
