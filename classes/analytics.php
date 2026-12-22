<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Analytics class for Smart Search.
 *
 * @package    local_smartsearch
 * @author     BitKea Technologies LLP
 * @copyright  2026 BitKea Technologies LLP
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_smartsearch;

/**
 * Handles search analytics.
 */
class analytics {
    /** Default number of days to keep a search query. */
    public const DEFAULT_RETENTION_DAYS = 365;

    /** Longest retention a site can store. */
    public const MAX_RETENTION_DAYS = 3650;

    /** Shortest gap between two stored searches for the same user. */
    public const MIN_LOG_INTERVAL = 2;

    /** Most rows one user may add in a day. */
    public const MAX_LOGS_PER_DAY = 200;

    /** Stored query length. Matches the query column. */
    public const MAX_STORED_QUERY_LENGTH = 255;

    /**
     * Log a search query for the current user.
     *
     * Guest and not-logged-in searches are stored without a user id.
     * They share one rate-limit bucket and are removed by retention.
     *
     * @param string $query The search query
     * @param int $resultcount The number of results
     * @return bool Success
     */
    public static function log_search(string $query, int $resultcount): bool {
        global $DB, $USER;

        if (!get_config('local_smartsearch', 'enable_analytics')) {
            return false;
        }

        $userid = null;
        if (!empty($USER->id) && !isguestuser($USER)) {
            $userid = (int) $USER->id;
        }

        $query = trim($query);
        if (\core_text::strlen($query) > self::MAX_STORED_QUERY_LENGTH) {
            $query = \core_text::substr($query, 0, self::MAX_STORED_QUERY_LENGTH);
        }

        // Bound how fast one account can grow the log. Search itself still runs.
        if (!self::can_log_now($userid)) {
            return false;
        }

        $record = (object) [
            'userid' => $userid,
            'query' => $query,
            'result_count' => $resultcount,
            'clicked_result_id' => null,
            'timestamp' => time(),
        ];

        return $DB->insert_record('local_smartsearch_log', $record) !== false;
    }

    /**
     * Whether this user may store another search right now.
     *
     * Guests share one bucket because their rows are stored without a user id.
     *
     * @param int|null $userid User id, or null for a guest
     * @return bool
     */
    protected static function can_log_now(?int $userid): bool {
        global $DB;

        $sinceinterval = time() - self::MIN_LOG_INTERVAL;
        $sinceday = time() - DAYSECS;
        if ($userid) {
            $userclause = 'userid = :userid';
            $params = ['userid' => $userid];
        } else {
            $userclause = 'userid IS NULL';
            $params = [];
        }

        if (
            $DB->record_exists_select(
                'local_smartsearch_log',
                $userclause . ' AND timestamp > :since',
                $params + ['since' => $sinceinterval]
            )
        ) {
            return false;
        }

        $count = $DB->count_records_select(
            'local_smartsearch_log',
            $userclause . ' AND timestamp > :since',
            $params + ['since' => $sinceday]
        );
        return $count < self::MAX_LOGS_PER_DAY;
    }

    /**
     * Convert a configured retention value into a number of days that will actually expire.
     *
     * Values below 1, including the old "0 means forever" setting, become the default.
     * Values above the maximum are capped.
     *
     * @param mixed $retentiondays Configured retention.
     * @return int Days to keep search queries.
     */
    public static function normalise_retention($retentiondays): int {
        if ($retentiondays === false || $retentiondays === null || $retentiondays === '') {
            return self::DEFAULT_RETENTION_DAYS;
        }

        $retentiondays = (int) $retentiondays;
        if ($retentiondays < 1) {
            return self::DEFAULT_RETENTION_DAYS;
        }
        if ($retentiondays > self::MAX_RETENTION_DAYS) {
            return self::MAX_RETENTION_DAYS;
        }

        return $retentiondays;
    }

    /**
     * Delete stored search queries older than the retention period.
     *
     * This runs whether or not analytics is currently collecting new queries.
     *
     * @return int Number of records deleted
     */
    public static function cleanup_old_data(): int {
        global $DB;

        $retentiondays = self::normalise_retention(get_config('local_smartsearch', 'analytics_retention'));
        $cutoff = time() - ($retentiondays * DAYSECS);

        return $DB->delete_records_select('local_smartsearch_log', 'timestamp < ?', [$cutoff]);
    }
}
