<?php
/**
 * Plugin Name:       Avisos d'empresa.lab
 * Description:       Mostra un avís de manteniment a tot el web. El pot canviar qui edita, sense tocar codi.
 * Version:           1.0.0
 * Requires at least: 7.0
 * Requires PHP:      8.3
 * License:           GPL-2.0-or-later
 * Text Domain:       empresa-avisos
 */
declare(strict_types=1);

namespace Empresa\Avisos;

defined('ABSPATH') || exit;     // ningú no l'ha d'obrir directament

const OPCIO = 'empresa_avisos';
const PERMIS = 'edit_others_pages';     // editors i administradors
const TIPUS = ['info' => 'Informació', 'alerta' => 'Alerta'];

/** L'avís desat, amb valors per defecte. */
function avis(): array
{
	return wp_parse_args(get_option(OPCIO, []), ['text' => '', 'tipus' => 'info', 'fins' => '']);
}

/** Neteja el que arriba del formulari abans de desar-ho. */
function neteja(mixed $entrada): array
{
	$entrada = is_array($entrada) ? $entrada : [];
	$tipus = $entrada['tipus'] ?? 'info';
	$fins = sanitize_text_field($entrada['fins'] ?? '');
	return [
		'text'  => mb_substr(sanitize_text_field($entrada['text'] ?? ''), 0, 200),
		'tipus' => is_string($tipus) && isset(TIPUS[$tipus]) ? $tipus : 'info',
		'fins'  => preg_match('/^\d{4}-\d{2}-\d{2}$/', $fins) ? $fins : '',
	];
}

/** L'HTML de l'avís, o res si no n'hi ha o ja ha caducat. */
function html(): string
{
	$a = avis();
	if ($a['text'] === '' || ($a['fins'] !== '' && $a['fins'] < wp_date('Y-m-d'))) {
		return '';
	}
	return sprintf('<div class="empresa-avis empresa-avis-%s" role="status">%s</div>', esc_attr($a['tipus']), esc_html($a['text']));
}

// --- Part pública ---
add_action('wp_body_open', function (): void {
	echo html();                        // ja surt escapat de la funció
});
add_shortcode('avis_empresa', fn(): string => html());
add_action('wp_enqueue_scripts', function (): void {
	wp_enqueue_style('empresa-avisos', plugins_url('estil.css', __FILE__), [], '1.0.0');
});

// Adaptar una funció que ja hi és: el missatge d'error no diu si l'usuari existeix.
add_filter('login_errors', fn(): string => "Usuari o contrasenya incorrectes.");

// --- Administració ---
add_action('admin_init', function (): void {
	register_setting('empresa_avisos', OPCIO, ['type' => 'array', 'sanitize_callback' => __NAMESPACE__ . '\neteja']);
});
add_filter('option_page_capability_empresa_avisos', fn(): string => PERMIS);
add_action('admin_menu', function (): void {
	add_menu_page("Avisos", "Avisos", PERMIS, 'empresa-avisos', __NAMESPACE__ . '\pagina', 'dashicons-megaphone', 30);
});

function pagina(): void
{
	if (!current_user_can(PERMIS)) {
		wp_die('No tens permís per fer això.', '', ['response' => 403]);
	}
	$a = avis();
	?>
	<div class="wrap">
		<h1>Avisos</h1>
		<?php settings_errors(); ?>
		<form method="post" action="options.php">
			<?php settings_fields('empresa_avisos');   // hi posa el nonce ?>
			<table class="form-table">
				<tr><th><label for="ea-text">Text</label></th>
					<td><input id="ea-text" class="regular-text" maxlength="200" name="<?= OPCIO ?>[text]" value="<?= esc_attr($a['text']) ?>">
					<p class="description">Buit: no es mostra cap avís.</p></td></tr>
				<tr><th><label for="ea-tipus">Tipus</label></th>
					<td><select id="ea-tipus" name="<?= OPCIO ?>[tipus]">
						<?php foreach (TIPUS as $valor => $nom): ?>
							<option value="<?= esc_attr($valor) ?>"<?php selected($a['tipus'], $valor) ?>><?= esc_html($nom) ?></option>
						<?php endforeach ?>
					</select></td></tr>
				<tr><th><label for="ea-fins">Fins al dia</label></th>
					<td><input id="ea-fins" type="date" name="<?= OPCIO ?>[fins]" value="<?= esc_attr($a['fins']) ?>"></td></tr>
			</table>
			<?php submit_button('Desa'); ?>
		</form>
	</div>
	<?php
}
