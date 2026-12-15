<?php

function appFilePath(string $path): string
{
    return dirname(__DIR__) . '/' . $path;
}

// Paths stored in the database are relative to the app root.
// Feature pages that display them are one folder below that root.
function storedImageUrl(?string $path): string
{
    if ($path === null || $path === '') {
        return '';
    }

    if (preg_match('~^(?:/|[a-z][a-z0-9+.-]*:)~i', $path)) {
        return $path;
    }

    return '../' . $path;
}
