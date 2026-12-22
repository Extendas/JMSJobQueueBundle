<?php

namespace JMS\JobQueueBundle\Entity\Listener;

use Doctrine\DBAL\Schema\SchemaException;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Doctrine\Persistence\Mapping\MappingException;
use JMS\JobQueueBundle\Entity\Job;

class StatisticsListener
{
    /**
     * @throws SchemaException
     * @throws MappingException
     */
    public function postGenerateSchema(GenerateSchemaEventArgs $event): void
    {
        // When using multiple entity managers ignore events that are triggered by other entity managers.
        if ($event->getEntityManager()->getMetadataFactory()->isTransient(Job::class)) {
            return;
        }

        AuxiliaryTable::add(
            $event,
            'jms_job_statistics',
            array(
                'job_id' => array('type' => Types::BIGINT, 'unsigned' => true),
                'characteristic' => array('type' => Types::STRING, 'length' => 30),
                'createdAt' => array('type' => Types::DATETIME_MUTABLE),
                'charValue' => array('type' => Types::FLOAT),
            ),
            array('job_id', 'characteristic', 'createdAt')
        );
    }
}