<?php declare(strict_types=1);

/**
 * Lightweight unit-test bootstrap.
 *
 * Loads Composer autoload only. These tests mock collaborators and do not boot
 * the TYPO3 testing-framework, so CI can run with `composer install --no-dev`.
 */
$autoload = dirname(__DIR__) . '/.Build/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Composer autoload not found at {$autoload}. Run composer install.\n");
    exit(1);
}

require $autoload;

$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'] ??= [];
