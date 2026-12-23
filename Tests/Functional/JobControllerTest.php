<?php

namespace JMS\JobQueueBundle\Tests\Functional;

use JMS\JobQueueBundle\Entity\Job;
use Symfony\Component\ErrorHandler\Exception\FlattenException;

class JobControllerTest extends BaseTestCase
{
    public function testOverviewAndDetailsPages(): void
    {
        // The controller uses the default entity manager, so use the config which maps the Job entity on it.
        $client = self::createClient(array('config' => 'persistent_db.yml'));
        $client->disableReboot();

        if (is_file($databaseFile = self::$kernel->getCacheDir().'/database.sqlite')) {
            unlink($databaseFile);
        }
        $this->importDatabaseSchema();

        $em = self::$kernel->getContainer()->get('doctrine')->getManagerForClass(Job::class);
        $job = new Job('jms-job-queue:successful-cmd', array('--some-arg'));
        $job->setStackTrace(FlattenException::createFromThrowable(new \RuntimeException('Something went wrong.')));
        $em->persist($job);
        $em->flush();

        $client->request('GET', '/jobs/');
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('jms-job-queue:successful-cmd', $client->getResponse()->getContent());

        $client->request('GET', '/jobs/'.$job->getId());
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('(ID: '.$job->getId().')', $client->getResponse()->getContent());
        $this->assertStringContainsString('Something went wrong.', $client->getResponse()->getContent());

        $client->request('GET', '/jobs/'.($job->getId() + 1000));
        $this->assertResponseStatusCodeSame(404);
    }
}
