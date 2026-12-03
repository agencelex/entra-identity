<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\MicrosoftEntra\Support;

use InvalidArgumentException;

/**
 * Provides utility methods to build, validate, and secure OData query parameters
 * and query strings for the Microsoft Graph API.
 */
trait HasODataParameters
{
    /**
     * Builds a secure and URL-encoded query string ready to append to a URI.
     *
     * @param array<string> $select List of properties to return (e.g., ['id', 'displayName'])
     * @param array<string> $expand List of relationships to load (e.g., ['members'])
     * @param int|null $top Maximum number of results to return (Pagination)
     * @param string|null $filter Raw OData filter string (e.g., "startsWith(displayName,'A')")
     * @return string The formatted query string starting with '?' (e.g., '?$select=id&$top=10'), or empty string if no params.
     *
     * @throws \InvalidArgumentException If any parameter fails security validation
     */
    public function buildODataQueryString(
        array $select = [],
        array $expand = [],
        ?int $top = null,
        ?string $filter = null
    ): string {
        // 1. Reuse the existing validation and array builder logic
        $parameters = $this->buildODataParameters($select, $expand, $top, $filter);

        if (empty($parameters)) {
            return '';
        }

        // 2. Build and URL-encode the query string (e.g., spaces become %20, quotes become %27)
        // PHP_QUERY_RFC3986 ensures spaces are encoded as %20 (required by OData/Graph), not '+'
        $queryString = http_build_query(data: $parameters, arg_separator: '&', encoding_type: PHP_QUERY_RFC3986);

        return '?' . $queryString;
    }

    /**
     * Builds and sanitizes OData query parameters into an array.
     *
     * @param array<string> $select
     * @param array<string> $expand
     * @param int|null $top
     * @param string|null $filter
     * @return array<string, string|int>
     *
     * @throws \InvalidArgumentException
     */
    protected function buildODataParameters(
        array $select = [],
        array $expand = [],
        ?int $top = null,
        ?string $filter = null
    ): array {
        $parameters = [];

        if (!empty($select)) {
            $this->validateODataIdentifiers($select, '$select');
            $parameters['$select'] = implode(',', array_map('trim', $select));
        }

        if (!empty($expand)) {
            $this->validateODataIdentifiers($expand, '$expand');
            $parameters['$expand'] = implode(',', array_map('trim', $expand));
        }

        if ($top !== null) {
            if ($top <= 0 || $top > 999) {
                throw new \InvalidArgumentException('The $top parameter must be between 1 and 999 (Microsoft Graph API limit).');
            }
            $parameters['$top'] = $top;
        }

        if ($filter !== null) {
            $trimmedFilter = trim($filter);
            if (!empty($trimmedFilter)) {
                if (preg_match('/[\x00-\x1F\x7F]/', $trimmedFilter)) {
                    throw new \InvalidArgumentException('The $filter parameter contains unauthorized control characters.');
                }
                $parameters['$filter'] = $trimmedFilter;
            }
        }

        return $parameters;
    }

    /**
     * Validates that requested fields only contain safe alphanumeric identifiers.
     *
     * @param array<string> $identifiers
     * @param string $parameterName
     *
     * @throws \InvalidArgumentException
     */
    private function validateODataIdentifiers(array $identifiers, string $parameterName): void
    {
        foreach ($identifiers as $identifier) {
            if (!preg_match('/^[a-zA-Z0-9_\.\/]+$/', trim($identifier))) {
                throw new \InvalidArgumentException(
                    sprintf('Security: Unauthorized character detected in %s parameter: "%s"', $parameterName, htmlspecialchars($identifier, ENT_QUOTES, 'UTF-8'))
                );
            }
        }
    }
}