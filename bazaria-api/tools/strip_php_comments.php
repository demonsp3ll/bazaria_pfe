<?php
// Usage:
//   php tools/strip_php_comments.php app/Http/Controllers
//   php tools/strip_php_comments.php app/Http/Controllers --keep-phpdoc
//   php tools/strip_php_comments.php app/Http/Controllers/FooController.php

$root = $argv[1] ?? 'app/Http/Controllers';
$keepPhpdoc = in_array('--keep-phpdoc', $argv, true);

function stripFile(string $path, bool $keepPhpdoc): void {
    $src = file_get_contents($path);
    $tokens = token_get_all($src);
    $out = '';

    foreach ($tokens as $t) {
        if (is_array($t)) {
            [$id, $text] = $t;
            if ($id === T_COMMENT || (!$keepPhpdoc && $id === T_DOC_COMMENT)) {
                // keep line breaks so line numbers don’t shift wildly
                $out .= preg_replace('/[^\n]/', '', $text);
            } else {
                $out .= $text;
            }
        } else {
            $out .= $t; // symbols
        }
    }

    if ($out !== $src) {
        // one-time backup beside the file
        if (!file_exists($path . '.bak')) {
            @copy($path, $path . '.bak');
        }
        file_put_contents($path, $out);
        echo "Stripped: $path\n";
    } else {
        echo "Unchanged: $path\n";
    }
}

if (is_file($root)) {
    stripFile($root, $keepPhpdoc);
    exit(0);
}

$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);
foreach ($it as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        stripFile($file->getPathname(), $keepPhpdoc);
    }
}
