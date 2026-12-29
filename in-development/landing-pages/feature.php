<?php
/**
 * In-development feature: industry landing pages.
 *
 * 'enabled'  false = not put back after a database pull (its saved files stay here).
 * 'sections' slugs of the Salient Global Sections to save and restore.
 * layouts/industry.html is what "New industry page" starts from. It is edited here, not saved from the database.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

return [
	'label'    => 'Industry pages',
	'enabled'  => true,
	'sections' => [ 'acorn-landing-page-footer', 'landing-page-testimonials' ],
];
