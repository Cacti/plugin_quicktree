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

	if (!function_exists('get_allowed_graphs')) {
		function get_allowed_graphs($sql_where = '', $sql_order = '', $sql_limit = '', &$total_rows = 0, $user_id = 0, $graph_id = 0) {
			$GLOBALS['__test_allowed_graph_calls'][] = $sql_where;

			return array_map(function ($id) {
				return ['local_graph_id' => (string) $id];
			}, $GLOBALS['__test_allowed_graphs']);
		}
	}
});

beforeEach(function () {
	$GLOBALS['__test_allowed_graphs']      = [5, 9];
	$GLOBALS['__test_allowed_graph_calls'] = [];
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

it('drops queued graphs the user can no longer view with one lookup', function () {
	$rows = [
		['id' => 1, 'local_graph_id' => '9'],
		['id' => 2, 'local_graph_id' => '7'],
		['id' => 3, 'local_graph_id' => '5'],
		['id' => 4, 'local_graph_id' => '9'],
	];

	expect(quicktree_filter_allowed_graphs($rows))->toBe([
		['id' => 1, 'local_graph_id' => '9'],
		['id' => 3, 'local_graph_id' => '5'],
		['id' => 4, 'local_graph_id' => '9'],
	]);

	expect($GLOBALS['__test_allowed_graph_calls'])->toBe(['gl.id IN (9,7,5)']);
});

it('skips the permission lookup for an empty queue', function () {
	expect(quicktree_filter_allowed_graphs([['id' => 1, 'local_graph_id' => '0']]))->toBe([]);
	expect($GLOBALS['__test_allowed_graph_calls'])->toBe([]);
});
