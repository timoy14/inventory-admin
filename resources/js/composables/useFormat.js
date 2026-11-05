const DEFAULT_OPTIONS = { dateStyle: 'medium' };

/**
 * Format an ISO date string for display in en-US.
 * Returns `fallback` when there is no date (default '-').
 */
export function formatDate(iso, options = DEFAULT_OPTIONS, fallback = '-') {
    return iso ? new Date(iso).toLocaleString('en-US', options) : fallback;
}
