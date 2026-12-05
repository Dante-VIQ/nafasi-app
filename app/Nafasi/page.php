<?php

/** A link to a public page that keeps the chosen language. */
if (! function_exists('page')) {
    function page(string $route, array $parameters = []): string
    {
        return route($route, $parameters + (app()->getLocale() === 'sw' ? ['lang' => 'sw'] : []));
    }
}
