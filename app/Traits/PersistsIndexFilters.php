<?php

namespace App\Traits;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait PersistsIndexFilters
{
    /**
     * Sincroniza en sesión los filtros activos del listado; si se solicita limpiar, redirige limpio.
     *
     * @param  list<string>  $keys
     */
    protected function syncStickyFilters(Request $request, string $scope, array $keys, string $routeName): ?RedirectResponse
    {
        if ($request->expectsJson()) {
            return null;
        }

        if ($request->boolean('clear_filters')) {
            session()->forget("sticky_filters.{$scope}");
            session()->flash('cleared_sticky_filter', $scope);

            return redirect()->route($routeName);
        }

        $filters = [];
        foreach ($keys as $key) {
            $val = $request->input($key);
            if ($val !== null && $val !== '') {
                $filters[$key] = (string) $val;
            }
        }

        if (! empty($filters)) {
            session(["sticky_filters.{$scope}" => $filters]);
        } else {
            session()->forget("sticky_filters.{$scope}");
        }

        return null;
    }

    /**
     * Redirige al listado preservando los filtros activos guardados para ese módulo.
     */
    protected function redirectWithStickyFilters(string $routeName, string $scope): RedirectResponse
    {
        $filters = session("sticky_filters.{$scope}", []);

        return redirect()->route($routeName, is_array($filters) ? $filters : []);
    }
}
