<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Resolve validated pagination page size while capping "all" to protect memory and DOM rendering.
     */
    protected function resolvePerPageLimit(
        Request $request,
        callable|int $totalCount,
        array $allowed = ['10', '20', '30', '40', '50', '100', 'all'],
        string $default = '10',
        int $maxAll = 250
    ): array {
        $perPage = (string) $request->input('per_page', $default);
        if (!in_array($perPage, $allowed, true)) {
            $perPage = $default;
        }

        if ($perPage === 'all') {
            $total = is_callable($totalCount) ? (int) $totalCount() : (int) $totalCount;

            return [
                'perPage' => $perPage,
                'limit' => max(1, min($maxAll, $total)),
                'isCapped' => $total > $maxAll,
            ];
        }

        return [
            'perPage' => $perPage,
            'limit' => (int) $perPage,
            'isCapped' => false,
        ];
    }
}
