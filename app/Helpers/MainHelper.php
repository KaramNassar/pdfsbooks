<?php

namespace App\Helpers;

class MainHelper
{

    public static function getUrlWithFirstParam(): string
    {
        $first_param_key = key(request()->query());
        $first_param_value = request()->input(key(request()->query()));
        if (!$first_param_key) {
            return url()->current();
        }
        return url()->current() . '?' . http_build_query([$first_param_key => $first_param_value]);
    }

}
