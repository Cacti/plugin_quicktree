<?php
/*
 +-------------------------------------------------------------------------+
 | Copyright (C) 2004-2026 The Cacti Group                                 |
 +-------------------------------------------------------------------------+
*/

beforeAll(function () {
	require_once __DIR__ . '/../../includes/security.php';

	if (!function_exists('is_graph_allowed')) {
		function is_graph_allowed($local_graph_id, $user_id = 0) {
			return in_array((int) $local_graph_id, $GLOBALS['__test_allowed_graphs'], true);
		}
	}
});

beforeEach(function () {
	$GLOBALS['__test_allowed_graphs'] = [5, 9];
});

it('allows a graph the user can view', function () {
	expect(quicktree_can_view_graph(5))->toBeTrue();
});

it('denies a graph the user cannot view', function () {
	expect(quicktree_can_view_graph(7))->toBeFalse();
});

it('denies a missing graph id without consulting permissions', function () {
	$GLOBALS['__test_allowed_graphs'] = [0];

	expect(quicktree_can_view_graph(0))->toBeFalse();
});

it('drops queued graphs the user can no longer view', function () {
	$rows = [
		['id' => 1, 'local_graph_id' => '5'],
		['id' => 2, 'local_graph_id' => '7'],
		['id' => 3, 'local_graph_id' => '9'],
	];

	expect(quicktree_filter_allowed_graphs($rows))->toBe([
		['id' => 1, 'local_graph_id' => '5'],
		['id' => 3, 'local_graph_id' => '9'],
	]);
});
