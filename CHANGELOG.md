# ChangeLog

--- 3.0.1 ---

* issue#77: Restore the four upgrade tests to Pest discovery and isolate the optional ownership helper and temporary files
* issue#80: Save graphs to a tree without linking them to an unrelated device; a graph queued from the Graph page got the number of its archive as device, and deleting that device removed the graph from the tree
* issue#80: Report graphs that could not be added to the tree instead of always showing the success message, and add the graphs at the top of an existing tree when the branch name is empty
* feature#67: Add an Emerald theme stylesheet (css/emerald.css) that matches the Emerald core theme's www.cacti.net palette

--- 3.0 ---

* security#40: Require a POST request with a valid CSRF token for the add, clear and save actions using Cacti's shared guard with a fallback for older hosts, and send the add request from the graph button as a POST
* security#41: Authorize the target tree before QuickTree adds items to an existing tree, and hide trees the user cannot edit from the tree selector
* security#8: Normalize the requested location before building redirect and breadcrumb URLs so a crafted location value is not reflected into the navigation, and make redirects terminate execution
* security#11: Migrate the QuickTree SQL helpers to prepared statements
* security: Check that the user may view a graph before adding it to QuickTree, and leave graphs the user can no longer view off the QuickTree page and out of a saved tree
* security: Escape the graph title in the messages shown after adding a graph to QuickTree
* security: Remove a graph from QuickTree only from a POST request with a CSRF token instead of a GET link
* security: Move the graph 'Add to QuickTree' icon's inline `onClick='addQuickTree()'` handler into a delegated jQuery binding in `js/quicktree.js` (via a `quicktreeAddLink` class and `data-` attributes) and replace the confirmation pages' inline `onClick='cactiReturnTo()'` Cancel buttons with the CSP-safe `cactiReturnTo` class, so the pages no longer trip Cacti's Content-Security-Policy script-src-attr directive
* security: Add a version-safe CSP nonce (`plugin_quicktree_csp_nonce()`) to every inline `<script>` tag so pages stay compatible with Cacti's Content-Security-Policy nonce enforcement, while falling back cleanly on older Cacti releases that lack the `CactiSecureHeaders` class
* issue#5: Quicktree continually registers a realm
* issue: Let two users queue the same graph; the duplicate check now looks only at the user's own QuickTree
* issue: Ignore an unknown action number instead of raising a PHP warning
* issue: Pass a boolean (not the integer 1) to api_plugin_register_hook()'s $enable argument so the hook registration stays type-correct under Cacti 1.3's strict bool type-hint (the int only coerces while the file lacks declare(strict_types=1))
* issue: Fix quicktree_show_tab() building an invalid `?location=tabtab`/`?location=tabconsole` URL, an undefined-variable text-domain typo in the QuickTree page's "no graph specified" message, and a misspelled `qucktree` text domain
* feature: Require Cacti 1.2.29 or later, move the library files into includes/, and remove files that earlier versions shipped but that have since moved or been deleted when the plugin is upgraded
* feature: Give the QuickTree add/remove graph glyphs their own theme-appropriate colors across every packaged Cacti theme, including Deepness, instead of reusing the core deviceUp/deviceDown classes
* feature: Shorten the graph 'Add to QuickTree' action icon's title to "Add to Quicktree" so it reads cleanly as a label in the Cacti graph drilldown action menu
* feature: Add translation catalogs for every language that Cacti ships
* dev: Refresh the README's release and source compatibility, installation guidance and source-checked behavior
* dev: Batch permission changes in plugin CI and fail the log check when the Cacti log is missing or unreadable. Remove unsupported Composer quality steps from the Cacti 1.2.x fixture
* dev: Run the CI poller with the shared runner group so RRD files and structured directories pass permission verification
* dev: Replace the translation-template CI check that regenerated locales/po/cacti.pot and compared it with a diff-based gate (tests/bin/check-i18n-pot.php) requiring cacti.pot to be updated only when a pull request adds, removes, or modifies an i18n function call
* dev: Measure CI coverage with xdebug instead of pcov so the plugin's own sources are instrumented (pcov auto-scopes to the Composer root and skipped cacti/plugins/, leaving the patch-coverage gate with nothing to measure)
* dev: Enforce patch coverage of changed lines in CI and remove the inert COMPOSER_ROOT_VERSION env from the Pest step
* dev: Pin the CI database image and shared test dependencies, disable persisted checkout credentials, and limit workflow permissions and runtime
* dev: Add PHP 8.5 and PHP 8.6 to the CI matrix, use PHP 8.2 idioms, and type the sources to PHPStan level 8
* dev: Migrate the test suite to Pest with a Cacti-provided test harness and CI workflow

--- 2.0 ---

- feature: Allow creation of named Trees
- feature: Allow Adding optional sub-branches to new Trees
- feature: Add more callbacks to make navaigation smoother
- feature: Move away from concept of 'Personal Trees' till Cacti arrives there


--- 1.1 ---

- issue: Correct some image issues
- issue: Made default sorting Alphabetic for new trees
- issue: Made default sorting Inherited for new branches/graphs


--- 1.0 ---

- feature: Updated to work with 1.x


--- 0.2 ---

- feature: Added option to display as a console menu item instead
- feature: Added option to save to an existing Graph Tree


--- v0.1 --- 

- Initial Release

-----------------------------------------------
Copyright (c) 2004-2026 - The Cacti Group, Inc.
