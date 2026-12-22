<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use JMS\JobQueueBundle\Entity\Listener\StatisticsListener;

return static function (ContainerConfigurator $container): void {
    $container->parameters()
        ->set('jms_job_queue.entity.statistics_listener.class', StatisticsListener::class);

    $container->services()
        ->set('jms_job_queue.entity.statistics_listener', '%jms_job_queue.entity.statistics_listener.class%')
            ->tag('doctrine.event_listener', ['event' => 'postGenerateSchema', 'lazy' => true]);
};
