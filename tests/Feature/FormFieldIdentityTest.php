<?php

use Illuminate\Support\Facades\File;

it('gives every Blade form field an id or name', function () {
    foreach (File::allFiles(resource_path('views')) as $view) {
        if ($view->getFilename() === 'password-input.blade.php') {
            continue;
        }

        preg_match_all('/<(?:input|select|textarea)\b(?:(?!>).)*>/is', File::get($view->getPathname()), $fields);

        foreach ($fields[0] as $field) {
            expect(preg_match('/\s(?:id|name)\s*=/i', $field))
                ->toBe(1, $view->getRelativePathname().' has a form field without id or name: '.$field);
        }
    }
});

it('passes an id or name to every password input component', function () {
    foreach (File::allFiles(resource_path('views')) as $view) {
        preg_match_all('/<x-password-input\b(?:(?!>).)*>/is', File::get($view->getPathname()), $components);

        foreach ($components[0] as $component) {
            expect(preg_match('/\s(?:id|name)\s*=/i', $component))
                ->toBe(1, $view->getRelativePathname().' has a password input without id or name: '.$component);
        }
    }
});
