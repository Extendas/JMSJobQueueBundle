<?php

use Doctrine\Deprecations\Deprecation;
use Symfony\Component\ErrorHandler\DebugClassLoader;

call_user_func(function() {
    if ( ! is_file($autoloadFile = __DIR__.'/../vendor/autoload.php')) {
        throw new \LogicException('Could not find vendor/autoload.php. Did you run "composer install"?');
    }

    require $autoloadFile;

    // Reports missing return types and other signature mismatches against Symfony/Doctrine parent classes
    // (e.g. "Method X::build() will return void") as deprecations.
    DebugClassLoader::enable();

    // doctrine/dbal 4.6 deprecates the mutable "datetime" type. Moving the Job and CronJob entities to
    // \DateTimeImmutable changes the bundle's public API (e.g. CronCommand::shouldBeScheduled()), so it is
    // not done yet; ignore only this deprecation until then.
    Deprecation::ignoreDeprecations('https://github.com/doctrine/dbal/pull/7575');
});
