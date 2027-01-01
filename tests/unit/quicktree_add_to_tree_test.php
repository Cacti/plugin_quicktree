<?php
/*
 +-------------------------------------------------------------------------+
 | Copyright (C) 2004-2026 The Cacti Group                                 |
 +-------------------------------------------------------------------------+
*/

/*
 * quicktree_add_to_tree() writes the queued graphs. The stub follows Cacti's
 * api_tree_item_save(): it refuses a branch without a title and a graph that
 * is already in the branch.
 */

beforeAll(function () {
	require_once __DIR__ . '/../../includes/helpers.php';

	foreach (['TREE_ITEM_TYPE_HEADER' => 1, 'TREE_ITEM_TYPE_GRAPH' => 2, 'TREE_ORDERING_INHERIT' => 0] as $name => $value) {
		if (!defined($name)) {
			define($name, $value);
		}
	}

	if (!function_exists('api_tree_item_save')) {
		function api_tree_item_save($id, $tree_id, $type, $parent, $title, $local_graph_id, $host_id, $site_id, $host_grouping_type, $sort_children_type, $propagate_changes) {
			$GLOBALS['__test_tree_items'][] = compact('tree_id', 'type', 'parent', 'title', 'local_graph_id', 'host_id', 'site_id');

			if (in_array($local_graph_id, $GLOBALS['__test_present'], true)) {
				return false;
			}

			if (in_array($local_graph_id, $GLOBALS['__test_refused'], true) || ($type === TREE_ITEM_TYPE_HEADER && $title === '')) {
				return 0;
			}

			return $type === TREE_ITEM_TYPE_HEADER ? 70 : 100 + $local_graph_id;
		}
	}
});

beforeEach(function () {
	$GLOBALS['__test_tree_items'] = [];
	$GLOBALS['__test_present']    = [];
	$GLOBALS['__test_refused']    = [];
	$GLOBALS['__test_branch_id']  = false;

	quicktree_test_set_db_fetch_cell_prepared_return(function ($sql, $params) {
		return str_contains($sql, 'COUNT(*)') ? (string) (int) in_array($params[2], $GLOBALS['__test_present'], true) : $GLOBALS['__test_branch_id'];
	});

	$this->graphs = [['local_graph_id' => 601, 'rra_id' => 1], ['local_graph_id' => 602, 'rra_id' => 0]];
});

afterEach(function () {
	quicktree_test_set_db_fetch_cell_prepared_return('');
});

it('creates the branch and links no graph to a device', function () {
	expect(quicktree_add_to_tree(9, 'QuickTree', $this->graphs))->toBe(['parent_id' => 70, 'failed' => 0]);

	expect($GLOBALS['__test_tree_items'])->toBe([
		['tree_id' => 9, 'type' => 1, 'parent' => 0, 'title' => 'QuickTree', 'local_graph_id' => 0, 'host_id' => 0, 'site_id' => 0],
		['tree_id' => 9, 'type' => 2, 'parent' => 70, 'title' => '', 'local_graph_id' => 601, 'host_id' => 0, 'site_id' => 0],
		['tree_id' => 9, 'type' => 2, 'parent' => 70, 'title' => '', 'local_graph_id' => 602, 'host_id' => 0, 'site_id' => 0],
	]);
});

it('reuses an existing branch', function () {
	$GLOBALS['__test_branch_id'] = '33';

	expect(quicktree_add_to_tree(9, 'QuickTree', $this->graphs))->toBe(['parent_id' => 33, 'failed' => 0]);
	expect(array_column($GLOBALS['__test_tree_items'], 'parent'))->toBe([33, 33]);
});

it('adds the graphs at the top of the tree without a branch name', function () {
	expect(quicktree_add_to_tree(9, '', $this->graphs))->toBe(['parent_id' => 0, 'failed' => 0]);
	expect(array_column($GLOBALS['__test_tree_items'], 'type'))->toBe([2, 2]);
	expect(array_column($GLOBALS['__test_tree_items'], 'parent'))->toBe([0, 0]);
});

it('counts only the graphs that are not in the branch afterwards', function () {
	$GLOBALS['__test_present'] = [601];
	$GLOBALS['__test_refused'] = [602];

	expect(quicktree_add_to_tree(9, 'QuickTree', $this->graphs))->toBe(['parent_id' => 70, 'failed' => 1]);
});

it('adds nothing when the tree or the branch could not be saved', function (int $tree_id, array $refused, int $writes) {
	$GLOBALS['__test_refused'] = $refused;

	expect(quicktree_add_to_tree($tree_id, 'QuickTree', $this->graphs))->toBe(['parent_id' => 0, 'failed' => 2]);
	expect($GLOBALS['__test_tree_items'])->toHaveCount($writes);
})->with([
	'tree not saved'   => [0, [], 0],
	'branch not saved' => [9, [0], 1],
]);
