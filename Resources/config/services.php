<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use JMS\JobQueueBundle\Controller\JobController;
use JMS\JobQueueBundle\Entity\Listener\ManyToAnyListener;
use JMS\JobQueueBundle\Entity\Repository\JobManager;
use JMS\JobQueueBundle\Retry\ExponentialRetryScheduler;
use JMS\JobQueueBundle\Twig\JobQueueExtension;
use Psr\Container\ContainerInterface as PsrContainerInterface;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('jms_job_queue.controller.job_controller', JobController::class)
        ->args([
            service('doctrine.orm.default_entity_manager'),
            service('parameter_bag'),
            service('jms_job_queue.entity_repository.job_manager'),
        ])
        // The subscriber's own service locator (not the full container), which exposes the private services AbstractController uses.
        ->call('setContainer', [service(PsrContainerInterface::class)])
        ->tag('container.service_subscriber');

    $services->alias(JobController::class, 'jms_job_queue.controller.job_controller')
        ->public();

    $services->set('jms_job_queue.retry.exponential_retry_scheduler', ExponentialRetryScheduler::class);

    $services->set('jms_job_queue.entity_listener.many_to_any_listener', ManyToAnyListener::class)
        ->args([service('doctrine')])
        ->tag('doctrine.event_listener', ['event' => 'postGenerateSchema', 'lazy' => true])
        ->tag('doctrine.event_listener', ['event' => 'postLoad', 'lazy' => true])
        ->tag('doctrine.event_listener', ['event' => 'postPersist', 'lazy' => true])
        ->tag('doctrine.event_listener', ['event' => 'preRemove', 'lazy' => true]);

    $services->set('jms_job_queue.twig.job_queue_extension', JobQueueExtension::class)
        ->tag('twig.extension');

    $services->alias(JobQueueExtension::class, 'jms_job_queue.twig.job_queue_extension');

    $services->set('jms_job_queue.entity_repository.job_manager', JobManager::class)
        ->args([
            service('doctrine.orm.default_entity_manager'),
            service('event_dispatcher'),
            service('jms_job_queue.retry.exponential_retry_scheduler'),
        ]);

    $services->alias(JobManager::class, 'jms_job_queue.entity_repository.job_manager');
};
