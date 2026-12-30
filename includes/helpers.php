<?php
/*
 +-------------------------------------------------------------------------+
 | Copyright (C) 2010-2022 Howard Jones                                    |
 | Copyright (C) 2004-2026 The Cacti Group                                 |
 |                                                                         |
 | This program is free software; you can redistribute it and/or           |
 | modify it under the terms of the GNU General Public License             |
 | as published by the Free Software Foundation; either version 2          |
 | of the License, or (at your option) any later version.                  |
 +-------------------------------------------------------------------------+
 */

if (!function_exists('quicktree_action_form_begin')) {
	/**
	 * Opens a QuickTree action form: prints the page header (unless
	 * suppressed via the 'header' request variable), then starts the form
	 * and its enclosing box. Called from quicktree.php before rendering an
	 * action's input fields.
	 *
	 * @param string $title The box title to display above the form.
	 *
	 * @return void Outputs HTML directly.
	 */
	function quicktree_action_form_begin(string $title): void {
		if (get_nfilter_request_var('header') == null) {
			top_header();
		}

		form_start('quicktree.php', 'quicktree_form');
		html_start_box($title, '60%', false, 3, 'center', '');
	}
}

if (!function_exists('quicktree_action_form_end')) {
	/**
	 * Closes a QuickTree action form opened by quicktree_action_form_begin():
	 * ends the enclosing box and the form itself. Called from quicktree.php
	 * after rendering an action's input fields.
	 *
	 * @return void Outputs HTML directly.
	 */
	function quicktree_action_form_end(): void {
		html_end_box();
		form_end();
	}
}

/**
 * Adds queued graphs to a tree, below the named branch or, without a branch
 * name, at the top of the tree. An existing branch of that name is reused.
 *
 * The queue's rra_id is not passed on: the tree item of a graph has no device.
 *
 * @param int                            $tree_id Tree ID, 0 when the tree could not be saved.
 * @param string                         $branch  Branch name, may be empty.
 * @param array<int,array<string,mixed>> $graphs  Queued quicktree_graphs rows.
 *
 * @return array{parent_id: int, failed: int} The branch ID, 0 for the top of the
 *                                            tree, and the number of graphs that
 *                                            are not in the tree.
 */
function quicktree_add_to_tree(int $tree_id, string $branch, array $graphs): array {
	$parent_id = 0;

	if ($tree_id > 0 && $branch !== '') {
		$parent_id = (int) db_fetch_cell_prepared('SELECT id FROM graph_tree_items
			WHERE graph_tree_id = ?
			AND title = ?
			AND local_graph_id = 0
			ORDER BY id
			LIMIT 1',
			[$tree_id, $branch]);

		if ($parent_id <= 0) {
			$parent_id = (int) api_tree_item_save(0, $tree_id, TREE_ITEM_TYPE_HEADER,
				0, $branch, 0, 0, 0, 1, TREE_ORDERING_INHERIT, false);
		}
	}

	if ($tree_id <= 0 || ($branch !== '' && $parent_id <= 0)) {
		return ['parent_id' => 0, 'failed' => cacti_sizeof($graphs)];
	}

	$failed = 0;

	foreach ($graphs as $graph) {
		$item_id = api_tree_item_save(0, $tree_id, TREE_ITEM_TYPE_GRAPH,
			$parent_id, '', $graph['local_graph_id'], 0, 0, 1, TREE_ORDERING_INHERIT, false);

		if ($item_id > 0) {
			continue;
		}

		// Cacti also refuses a graph that is already in this branch.
		$exists = db_fetch_cell_prepared('SELECT COUNT(*)
			FROM graph_tree_items
			WHERE graph_tree_id = ?
			AND parent = ?
			AND local_graph_id = ?',
			[$tree_id, $parent_id, $graph['local_graph_id']]);

		if (empty($exists)) {
			$failed++;
		}
	}

	return ['parent_id' => $parent_id, 'failed' => $failed];
}
