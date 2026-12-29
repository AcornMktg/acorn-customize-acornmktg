<?php
/**
 * In-development feature: industry landing pages.
 *
 * 'enabled'   false = not put back after a database pull (its saved files stay here).
 * 'post_type' saves and restores every Global Section named for it, like acorn-landing-page-footer (lib/class-acorn-templates.php).
 * 'sections'  slugs of any other Global Sections to save and restore.
 * layouts/industry.html is what "New industry page" starts from. It is edited here, not saved from the database.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

return [
	'label'     => 'Industry pages',
	'enabled'   => true,
	'post_type' => 'acorn_landing_page',
	'sections'  => [ 'landing-page-testimonials' ],
];
