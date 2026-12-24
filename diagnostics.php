<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

$root = __DIR__;

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatSize(int $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $size = (float) $bytes;
    $unit = 0;

    while ($size >= 1024 && $unit < count($units) - 1) {
        $size /= 1024;
        $unit++;
    }

    return ($unit === 0 ? (string) $bytes : number_format($size, 1)) . ' ' . $units[$unit];
}

/**
 * Recursively print a read-only listing.
 * Symbolic links are shown but never followed, so the listing cannot
 * escape below the directory containing this PHP file.
 */
function listDirectory(string $directory, string $relativePath = ''): void
{
    $entries = @scandir($directory);

    if ($entries === false) {
        echo '<li class="error">Cannot read this directory.</li>';
        return;
    }

    $entries = array_values(array_diff($entries, ['.', '..']));

    usort($entries, static function (string $a, string $b) use ($directory): int {
        $aIsDir = is_dir($directory . DIRECTORY_SEPARATOR . $a)
            && !is_link($directory . DIRECTORY_SEPARATOR . $a);
        $bIsDir = is_dir($directory . DIRECTORY_SEPARATOR . $b)
            && !is_link($directory . DIRECTORY_SEPARATOR . $b);

        if ($aIsDir !== $bIsDir) {
            return $aIsDir ? -1 : 1;
        }

        return strnatcasecmp($a, $b);
    });

    if ($entries === []) {
        echo '<li class="empty">(empty)</li>';
        return;
    }

    foreach ($entries as $entry) {
        $fullPath = $directory . DIRECTORY_SEPARATOR . $entry;
        $entryRelativePath = $relativePath === '' ? $entry : $relativePath . '/' . $entry;
        $modified = @filemtime($fullPath);
        $modifiedText = $modified === false ? '' : date('Y-m-d H:i', $modified);

        if (is_link($fullPath)) {
            echo '<li><span class="type">Link</span> ' . h($entryRelativePath);
            if ($modifiedText !== '') {
                echo ' <span class="meta">' . h($modifiedText) . '</span>';
            }
            echo '</li>';
            continue;
        }

        if (is_dir($fullPath)) {
            echo '<li><span class="type">Directory</span> <strong>' . h($entryRelativePath) . '/</strong>';
            if ($modifiedText !== '') {
                echo ' <span class="meta">' . h($modifiedText) . '</span>';
            }
            echo '<ul>';
            listDirectory($fullPath, $entryRelativePath);
            echo '</ul></li>';
            continue;
        }

        $size = @filesize($fullPath);
        echo '<li><span class="type">File</span> ' . h($entryRelativePath);
        echo ' <span class="meta">';
        echo $size === false ? 'size unknown' : h(formatSize($size));
        if ($modifiedText !== '') {
            echo ' &middot; ' . h($modifiedText);
        }
        echo '</span></li>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>File listing</title>
    <style>
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            line-height: 1.5;
            margin: 2rem;
            color: #1f2937;
            background: #fff;
        }
        h1 { font-size: 1.5rem; }
        ul { margin: 0.25rem 0 0.75rem 1.25rem; padding-left: 1rem; }
        li { margin: 0.2rem 0; overflow-wrap: anywhere; }
        .type {
            display: inline-block;
            min-width: 5.5rem;
            color: #4b5563;
            font-size: 0.875rem;
        }
        .meta, .empty { color: #6b7280; font-size: 0.875rem; }
        .error { color: #b91c1c; }
        @media (prefers-color-scheme: dark) {
            body { color: #e5e7eb; background: #111827; }
            .type, .meta, .empty { color: #9ca3af; }
            .error { color: #fca5a5; }
        }
    </style>
</head>
<body>
    <h1>File listing</h1>
    <p>Read-only listing of this directory and all directories below it.</p>
    <ul>
        <?php listDirectory($root); ?>
    </ul>
</body>
</html>
