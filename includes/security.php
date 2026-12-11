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
 |                                                                         |
 | This program is distributed in the hope that it will be useful,         |
 | but WITHOUT ANY WARRANTY; without even the implied warranty of          |
 | MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the           |
 | GNU General Public License for more details.                            |
 +-------------------------------------------------------------------------+
 | Cacti: The Complete RRDtool-based Graphing Solution                     |
 +-------------------------------------------------------------------------+
 | This code is designed, written, and maintained by the Cacti Group. See  |
 | about.php and/or the AUTHORS file for specific developer information.   |
 +-------------------------------------------------------------------------+
 | http://www.cacti.net/                                                   |
 +-------------------------------------------------------------------------+
*/

/**
 * Normalizes a requested QuickTree page location to one of two allowed
 * values, treating anything other than 'console' as 'tab'. Called from
 * quicktree.php's dispatcher to sanitize the 'location' request variable
 * before it is used to build URLs or navigation entries.
 *
 * @param string $value The raw requested location value.
 *
 * @return string Either 'console' or 'tab'.
 */
function quicktree_normalize_location($value): string {
	if ($value === 'console') {
		return 'console';
	}

	return 'tab';
}

/**
 * Authorize an existing tree before QuickTree writes any items to it.
 *
 * @param int $tree_id Existing tree ID.
 *
 * @return bool Whether the current user may edit this tree.
 */
function quicktree_can_edit_tree(int $tree_id): bool {
	$user_id = isset($_SESSION['sess_user_id']) ? (int) $_SESSION['sess_user_id'] : 0;

	if ($user_id <= 0 || $tree_id <= 0 || !is_tree_allowed($tree_id)) {
		return false;
	}

	if (function_exists('cacti_authorize_resource')) {
		return cacti_authorize_resource($user_id, $tree_id, 'graph_tree');
	}

	// Older hosts lack the ownership helper. Preserve its admin/owner policy.
	if (api_user_realm_auth('user_admin.php')) {
		return true;
	}

	$owner = db_fetch_cell_prepared('SELECT user_id FROM graph_tree WHERE id = ?', [$tree_id]);

	return $owner !== false && $owner !== null && (int) $owner === $user_id;
}

/**
 * Authorize a graph before QuickTree queues, lists or saves it.
 *
 * @param int $local_graph_id Graph ID.
 *
 * @return bool Whether the current user may view this graph.
 */
function quicktree_can_view_graph(int $local_graph_id): bool {
	return $local_graph_id > 0 && is_graph_allowed($local_graph_id);
}

/**
 * Drop queued graphs the current user can no longer view, since graph
 * permissions may have changed after the graph was queued. All IDs are
 * authorized in one lookup and the queue order is kept.
 *
 * @param array<int,array<string,mixed>> $graphs Queued quicktree_graphs rows.
 *
 * @return array<int,array<string,mixed>> The rows the user may still view.
 */
function quicktree_filter_allowed_graphs(array $graphs): array {
	$ids = [];

	foreach ($graphs as $graph) {
		$id = (int) $graph['local_graph_id'];

		if ($id > 0) {
			$ids[$id] = $id;
		}
	}

	if (!count($ids)) {
		return [];
	}

	$total_rows = 0;
	$rows       = get_allowed_graphs('gl.id IN (' . implode(',', $ids) . ')', '', '', $total_rows);
	$allowed    = array_flip(array_map('intval', array_column($rows, 'local_graph_id')));

	return array_values(array_filter($graphs, function (array $graph) use ($allowed): bool {
		return isset($allowed[(int) $graph['local_graph_id']]);
	}));
}
