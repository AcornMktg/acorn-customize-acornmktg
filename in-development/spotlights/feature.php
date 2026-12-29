<?php
/**
 * In-development feature: the Global Sections shown under each Project Spotlight.
 * See in-development/landing-pages/feature.php for what the keys mean.
 *
 * @package acorn-site-customizations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // if accessed directly
}

return [
	'label'    => 'Project Spotlight Global Sections',
	'enabled'  => true,
	'sections' => [ 'project-spotlight-cta', 'project-spotlight-buttons' ],
];
