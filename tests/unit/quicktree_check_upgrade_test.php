<?php
/*
 +-------------------------------------------------------------------------+
 | Copyright (C) 2004-2026 The Cacti Group                                 |
 +-------------------------------------------------------------------------+
*/

/*
 * Unit coverage for quicktree_check_upgrade() in setup.php: the page-guard
 * (only certain entry points run the check) and the version-drift branch
 * (re-enables the page_head hook, re-runs the table setup, and updates
 * plugin_config).
 */

beforeAll(function () {
	require_once __DIR__ . '/../../setup.php';
});

beforeEach(function () {
	$this->oldBase = $GLOBALS['config']['base_path'];
	$this->oldPage = $_SERVER['PHP_SELF'] ?? null;
	$this->root    = sys_get_temp_dir() . '/quicktree-' . bin2hex(random_bytes(8));

	// Upgrades prune plugin files. Only the disposable tree may be modified.
	mkdir($this->root . '/plugins/quicktree', 0700, true);
	copy(__DIR__ . '/../../INFO', $this->root . '/plugins/quicktree/INFO');
	$GLOBALS['config']['base_path']     = $this->root;
	$GLOBALS['__test_db_calls']         = [];
	$GLOBALS['__test_registered_hooks'] = [];
	quicktree_test_set_db_fetch_cell_prepared_return('');
	unset($_SERVER['PHP_SELF']);
});

afterEach(function () {
	$GLOBALS['config']['base_path'] = $this->oldBase;

	if ($this->oldPage === null) {
		unset($_SERVER['PHP_SELF']);
	} else {
		$_SERVER['PHP_SELF'] = $this->oldPage;
	}

	quicktree_test_set_db_fetch_cell_prepared_return('');
	quicktree_rmtree($this->root);
});

it('does nothing when the current page is not in the allowed list', function () {
	$_SERVER['PHP_SELF'] = '/cacti/some_other_page.php';

	quicktree_check_upgrade();

	expect($GLOBALS['__test_db_calls'])->toBeEmpty()
		->and($GLOBALS['__test_registered_hooks'])->toBeEmpty();
});

it('runs the version check when PHP_SELF is not set at all (e.g. CLI)', function () {
	quicktree_check_upgrade();

	expect($GLOBALS['__test_db_calls'][0]['fn'])->toBe('db_fetch_cell_prepared')
		->and($GLOBALS['__test_db_calls'][0]['params'])->toBe(['quicktree']);
});

it('does nothing further when the stored version already matches', function () {
	$_SERVER['PHP_SELF'] = '/cacti/plugins.php';

	$info = plugin_quicktree_version();
	quicktree_test_set_db_fetch_cell_prepared_return($info['version']);

	quicktree_check_upgrade();

	expect($GLOBALS['__test_registered_hooks'])->toBeEmpty();

	$updates = array_filter($GLOBALS['__test_db_calls'], function ($call) {
		return $call['fn'] === 'db_execute_prepared';
	});

	expect($updates)->toBeEmpty();
});

it('re-enables the page_head hook and updates plugin_config when the version drifts', function () {
	$_SERVER['PHP_SELF'] = '/cacti/quicktree.php';

	quicktree_test_set_db_fetch_cell_prepared_return('0.0.0');

	quicktree_check_upgrade();

	$pageHeadHooks = array_filter($GLOBALS['__test_registered_hooks'], function ($hook) {
		return $hook['hook'] === 'page_head' && $hook['enabled'] === true;
	});

	expect($pageHeadHooks)->not->toBeEmpty();

	$updates = array_values(array_filter($GLOBALS['__test_db_calls'], function ($call) {
		return $call['fn'] === 'db_execute_prepared' && stripos($call['sql'], 'UPDATE plugin_config') !== false;
	}));

	$info = plugin_quicktree_version();

	expect($updates)->toHaveCount(1)
		->and($updates[0]['params'])->toBe([
			$info['version'],
			$info['longname'],
			$info['author'],
			$info['homepage'],
			$info['name'],
		]);
});
