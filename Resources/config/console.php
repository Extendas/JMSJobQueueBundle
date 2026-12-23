<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use JMS\JobQueueBundle\Command\CleanUpCommand;
use JMS\JobQueueBundle\Command\MarkJobIncompleteCommand;
use JMS\JobQueueBundle\Command\RunCommand;
use JMS\JobQueueBundle\Command\ScheduleCommand;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
            ->private();

    $services->set('jms_job_queue.command.clean_up', CleanUpCommand::class)
        ->args([
            service('doctrine.orm.default_entity_manager'),
            service('jms_job_queue.entity_repository.job_manager'),
        ])
        ->tag('console.command');

    $services->set('jms_job_queue.command.mark_job_incomplete', MarkJobIncompleteCommand::class)
        ->args([
            service('doctrine'),
            service('jms_job_queue.entity_repository.job_manager'),
        ])
        ->tag('console.command');

    $services->set('jms_job_queue.command.run', RunCommand::class)
        ->args([
            service('doctrine.orm.default_entity_manager'),
            service('jms_job_queue.entity_repository.job_manager'),
            service('event_dispatcher'),
            '$queueOptionsDefault' => param('jms_job_queue.queue_options_defaults'),
            '$queueOptions' => param('jms_job_queue.queue_options'),
        ])
        ->tag('console.command');

    $services->set('jms_job_queue.command.schedule', ScheduleCommand::class)
        ->args([
            service('doctrine.orm.default_entity_manager'),
            tagged_iterator('jms_job_queue.scheduler'),
            tagged_iterator('jms_job_queue.cron_command'),
        ])
        ->tag('console.command');
};
