<?php

function appFilePath(string $path): string
{
    return dirname(__DIR__) . '/' . $path;
}

function versionedAssetPath(string $path): string
{
    $file = appFilePath($path);
    $version = is_file($file) ? hash_file('sha256', $file) : false;
    return $version === false ? $path : $path . '?v=' . substr($version, 0, 12);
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
