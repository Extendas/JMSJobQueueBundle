## Upgrading to the PHP 8.4 / Symfony 7.4 release

The bundle now requires PHP 8.4 and supports Symfony 6.4 and 7.4, Doctrine ORM 2.17+ and 3.x, and DBAL 3.6+ and 4.x.

### Web interface routes

The controller routes are attributes now. Change the route import from `type: annotation` to `type: attribute`:

```yaml
jms_job_queue:
    resource: "@JMSJobQueueBundle/Controller/"
    type: attribute
    prefix: /jobs
```

The web interface also needs `symfony/asset` with `framework.assets` enabled.

### Commands

The commands no longer have a static `getDefaultName()` method. Use the `COMMAND_NAME` constants instead, e.g. `RunCommand::COMMAND_NAME`.

### Entity aliases

Doctrine ORM 3 dropped the `JMSJobQueueBundle:Job` alias. Use `JMS\JobQueueBundle\Entity\Job::class` in your own queries and repository calls.

### `JobManager::getOrCreateIfNotExists()`

This method now flushes the whole entity manager instead of only the new job, because Doctrine ORM 3 can no longer flush a single entity. Any other pending changes in that entity manager are written at the same time.
