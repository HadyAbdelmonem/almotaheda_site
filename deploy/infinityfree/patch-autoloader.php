<?php
/**
 * InfinityFree rejects PHP files larger than 1 MB (silently: the file just
 * never appears on the server). With Filament + Livewire + PhpSpreadsheet the
 * generated Composer autoloader goes over that limit:
 *
 *   vendor/composer/autoload_classmap.php  ~1.06 MB
 *   vendor/composer/autoload_static.php    ~1.08 MB
 *
 * This script runs after `composer dump-autoload --no-dev --optimize=false`
 * and:
 *   1. splits autoload_classmap.php into <1 MB parts and writes a small
 *      merging stub in its place;
 *   2. deletes autoload_static.php and rewrites autoload_real.php to use
 *      Composer's classic (non-static) loader path, which reads
 *      autoload_namespaces.php / autoload_psr4.php / autoload_classmap.php
 *      directly.
 *
 * Nothing else changes: same classes, same files, same behaviour.
 *
 * Usage: php deploy/infinityfree/patch-autoloader.php [project-root]
 */

$root = rtrim($argv[1] ?? getcwd(), '/');
$composerDir = $root.'/vendor/composer';

$classmap = $composerDir.'/autoload_classmap.php';
$static = $composerDir.'/autoload_static.php';
$real = $composerDir.'/autoload_real.php';

$limit = 1000 * 1000; // stay clearly under 1 MB

if (! is_file($classmap)) {
    fwrite(STDERR, "missing {$classmap}\n");
    exit(1);
}

// --- 1. split the classmap -------------------------------------------------
// Composer writes its own classmap with $vendorDir / $baseDir so the tree works
// wherever it is uploaded. The split parts have to keep that property: baking
// this machine's absolute paths into them breaks the site on the host
// (open_basedir refuses the old paths).
$map = require $classmap;
$vendorPrefix = $root.'/vendor/';
$rootPrefix = $root.'/';
$renderPath = static function (string $path) use ($vendorPrefix, $rootPrefix): string {
    if (str_starts_with($path, $vendorPrefix)) {
        return '$vendorDir . '.var_export('/'.substr($path, strlen($vendorPrefix)), true);
    }
    if (str_starts_with($path, $rootPrefix)) {
        return '$baseDir . '.var_export('/'.substr($path, strlen($rootPrefix)), true);
    }
    return var_export($path, true);
};
$parts = [];
$current = [];
$currentSize = 0;
foreach ($map as $class => $path) {
    $entry = var_export((string) $class, true).' => '.$renderPath((string) $path).",\n";
    if ($currentSize + strlen($entry) > $limit && $current !== []) {
        $parts[] = $current;
        $current = [];
        $currentSize = 0;
    }
    $current[$class] = $path;
    $currentSize += strlen($entry);
}
if ($current !== []) {
    $parts[] = $current;
}

foreach (glob($composerDir.'/autoload_classmap_part*.php') ?: [] as $old) {
    unlink($old);
}

$requires = [];
foreach ($parts as $i => $part) {
    $file = $composerDir.'/autoload_classmap_part'.($i + 1).'.php';
    $body = '';
    foreach ($part as $class => $path) {
        $body .= '  '.var_export((string) $class, true).' => '.$renderPath((string) $path).",\n";
    }
    file_put_contents(
        $file,
        "<?php\n\n// part ".($i + 1)." of the split Composer classmap (1 MB upload limit)\n\n"
        ."\$vendorDir = dirname(__DIR__);\n\$baseDir = dirname(\$vendorDir);\n\n"
        ."return array (\n".$body.");\n"
    );
    $requires[] = "require __DIR__.'/".basename($file)."';";
    printf("wrote %s (%d classes, %.1f KB)\n", basename($file), count($part), filesize($file) / 1024);
}

$stub = "<?php\n\n// Merged Composer classmap, split into parts because the host rejects PHP\n// files larger than 1 MB. Regenerate with deploy/infinityfree/patch-autoloader.php.\n\n";
$stub .= "\$map = [];\n";
foreach (array_keys($parts) as $i) {
    $stub .= "\$map += require __DIR__.'/autoload_classmap_part".($i + 1).".php';\n";
}
$stub .= "\nreturn \$map;\n";
file_put_contents($classmap, $stub);
printf("wrote autoload_classmap.php stub (%.1f KB)\n", filesize($classmap) / 1024);

// --- 2. drop the static loader, use the classic path ----------------------
if (is_file($static)) {
    unlink($static);
    echo "removed autoload_static.php\n";
}

$realCode = file_get_contents($real);
$staticUse = <<<'CODE'
        require __DIR__ . '/autoload_static.php';
        call_user_func(\Composer\Autoload\ComposerStaticInitCLASSHASH::getInitializer($loader));

        $loader->register(true);

        $filesToLoad = \Composer\Autoload\ComposerStaticInitCLASSHASH::$files;
CODE;
$classic = <<<'CODE'
        // Patched for InfinityFree: classic Composer loader (no autoload_static.php,
        // which exceeds the host's 1 MB PHP file limit).
        $map = require __DIR__ . '/autoload_namespaces.php';
        foreach ($map as $namespace => $path) {
            $loader->set($namespace, $path);
        }

        $map = require __DIR__ . '/autoload_psr4.php';
        foreach ($map as $namespace => $path) {
            $loader->setPsr4($namespace, $path);
        }

        $classMap = require __DIR__ . '/autoload_classmap.php';
        if ($classMap) {
            $loader->addClassMap($classMap);
        }

        $loader->register(true);

        $filesToLoad = require __DIR__ . '/autoload_files.php';
CODE;

if (preg_match('/ComposerStaticInit([A-Za-z0-9]+)/', $realCode, $m)) {
    $hash = $m[1];
    $needle = str_replace('CLASSHASH', $hash, $staticUse);
    if (str_contains($realCode, $needle)) {
        file_put_contents($real, str_replace($needle, $classic, $realCode));
        echo "patched autoload_real.php (classic loader path)\n";
    } elseif (str_contains($realCode, 'autoload_classmap.php')) {
        echo "autoload_real.php already on the classic path\n";
    } else {
        fwrite(STDERR, "could not find the static-loader block in autoload_real.php\n");
        exit(1);
    }
} else {
    fwrite(STDERR, "could not find the autoloader hash\n");
    exit(1);
}

// --- 3. report ------------------------------------------------------------
$bad = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/vendor')) as $file) {
    if ($file->isFile() && str_ends_with($file->getFilename(), '.php') && $file->getSize() > 1024 * 1024) {
        $bad[] = $file->getPathname().' ('.round($file->getSize() / 1024).' KB)';
    }
}
echo $bad === [] ? "OK: no PHP file in vendor/ is over 1 MB\n" : "STILL TOO BIG:\n  ".implode("\n  ", $bad)."\n";
