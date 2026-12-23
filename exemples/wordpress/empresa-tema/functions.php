<?php
// Aquest fitxer s'afegeix al functions.php del tema pare: no el substitueix.
declare(strict_types=1);

add_action('wp_enqueue_scripts', function (): void {
	wp_enqueue_style('empresa-tema', get_stylesheet_uri(), [], wp_get_theme()->get('Version'));
});
