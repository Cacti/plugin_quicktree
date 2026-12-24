<?php
/*
 +-------------------------------------------------------------------------+
 | Copyright (C) 2004-2026 The Cacti Group                                 |
 +-------------------------------------------------------------------------+
*/

/*
 * quicktree_can_edit_tree() gates every write into an existing graph tree.
 * A fresh PHP process keeps the optional helper out of the fallback tests.
 */

beforeAll(function () {
	require_once __DIR__ . '/../../includes/security.php';

	if (!function_exists('is_tree_allowed')) {
		function is_tree_allowed($tree_id) {
			return $GLOBALS['__test_tree_allowed'];
		}
	}
});

beforeEach(function () {
	$GLOBALS['__test_tree_allowed'] = true;
	$GLOBALS['__test_realm_auth']   = false;
	quicktree_test_set_db_fetch_cell_prepared_return(1);
	$_SESSION['sess_user_id'] = 1;
});

it('allows the tree owner', function () {
	expect(quicktree_can_edit_tree(5))->toBeTrue();
});

it('denies a user who does not own the tree', function () {
	quicktree_test_set_db_fetch_cell_prepared_return(2);

	expect(quicktree_can_edit_tree(5))->toBeFalse();
});

it('allows an administrator on a tree owned by someone else', function () {
	quicktree_test_set_db_fetch_cell_prepared_return(2);
	$GLOBALS['__test_realm_auth'] = true;

	expect(quicktree_can_edit_tree(5))->toBeTrue();
});

it('denies a tree the user cannot view even when they are an administrator', function () {
	$GLOBALS['__test_tree_allowed'] = false;
	$GLOBALS['__test_realm_auth']   = true;

	expect(quicktree_can_edit_tree(5))->toBeFalse();
});

it('denies an unauthenticated session', function () {
	$_SESSION['sess_user_id'] = 0;
	$GLOBALS['__test_realm_auth'] = true;

	expect(quicktree_can_edit_tree(5))->toBeFalse();
});

it('denies a missing tree id', function () {
	$GLOBALS['__test_realm_auth'] = true;

	expect(quicktree_can_edit_tree(0))->toBeFalse();
});

it('denies a tree with no owner row', function () {
	quicktree_test_set_db_fetch_cell_prepared_return(false);

	expect(quicktree_can_edit_tree(5))->toBeFalse();
});

it('defers to the host ownership helper when it exists', function (bool $allowed) {
	// Defining the optional helper in the worker would disable the fallback
	// for every later test in the same process.
	$probe = <<<'PHP'
require 'tests/bootstrap-unit.php';
require 'includes/security.php';
function is_tree_allowed($tree_id) {
	return true;
}
function cacti_authorize_resource($user_id, $tree_id, $type) {
	return $GLOBALS['__test_resource_allowed'];
}
$_SESSION['sess_user_id'] = 1;
$GLOBALS['__test_realm_auth'] = false;
$GLOBALS['__test_resource_allowed'] = (bool) $argv[1];
quicktree_test_set_db_fetch_cell_prepared_return($GLOBALS['__test_resource_allowed'] ? 2 : 1);
echo json_encode(quicktree_can_edit_tree(5), JSON_THROW_ON_ERROR);
PHP;
	$process = new Symfony\Component\Process\Process([PHP_BINARY, '-r', $probe, (string) (int) $allowed], dirname(__DIR__, 2));

	expect(json_decode($process->mustRun()->getOutput(), true, 512, JSON_THROW_ON_ERROR))->toBe($allowed);
})->with([
	'helper denies the owner'    => [false],
	'helper permits a non-owner' => [true],
]);

afterEach(function () {
	quicktree_test_set_db_fetch_cell_prepared_return('');
	$GLOBALS['__test_realm_auth'] = true;
});
