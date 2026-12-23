<?php
// WordPress l'executa en eliminar l'extensió: no hi ha de quedar res a la base.
defined('WP_UNINSTALL_PLUGIN') || exit;
delete_option('empresa_avisos');
