<?php

namespace JMS\JobQueueBundle\Entity\Listener;

use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Schema\SchemaException;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Doctrine\Persistence\Mapping\MappingException;
use JMS\JobQueueBundle\Entity\Job;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Provides many-to-any association support for jobs.
 *
 * This listener only implements the minimal support for this feature. For
 * example, currently we do not support any modification of a collection after
 * its initial creation.
 *
 * @see http://docs.jboss.org/hibernate/orm/4.1/javadocs/org/hibernate/annotations/ManyToAny.html
 * @author Johannes M. Schmitt <schmittjoh@gmail.com>
 */
class ManyToAnyListener
{
    private ManagerRegistry $registry;
    private \ReflectionProperty $ref;

    public function __construct(ManagerRegistry $registry)
    {
        $this->registry = $registry;
        $this->ref = new \ReflectionProperty(Job::class, 'relatedEntities');
    }

    public function postLoad(LifecycleEventArgs $event): void
    {
        $entity = $event->getObject();
        if ( ! $entity instanceof Job) {
            return;
        }

        $this->ref->setValue($entity, new PersistentRelatedEntitiesCollection($this->registry, $entity));
    }

    /**
     * @throws Exception
     */
    public function preRemove(LifecycleEventArgs $event): void
    {
        $entity = $event->getObject();
        if ( ! $entity instanceof Job) {
            return;
        }

        $con = $event->getObjectManager()->getConnection();
        $con->executeStatement("DELETE FROM jms_job_related_entities WHERE job_id = :id", array(
            'id' => $entity->getId(),
        ));
    }

    /**
     * @throws Exception
     */
    public function postPersist(LifecycleEventArgs $event): void
    {
        $entity = $event->getObject();
        if ( ! $entity instanceof Job) {
            return;
        }

        $con = $event->getObjectManager()->getConnection();
        foreach ($this->ref->getValue($entity) as $relatedEntity) {
            $relMetadata = $this->registry->getManagerForClass($relatedEntity::class)->getClassMetadata($relatedEntity::class);
            $relClass = $relMetadata->getName();
            $relId = $relMetadata->getIdentifierValues($relatedEntity);
            asort($relId);

            if ( ! $relId) {
                throw new \RuntimeException('The identifier for the related entity "'.$relClass.'" was empty.');
            }

            $con->executeStatement("INSERT INTO jms_job_related_entities (job_id, related_class, related_id) VALUES (:jobId, :relClass, :relId)", array(
                'jobId' => $entity->getId(),
                'relClass' => $relClass,
                'relId' => json_encode($relId),
            ));
        }
    }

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
            'jms_job_related_entities',
            array(
                'job_id' => array('type' => Types::BIGINT, 'unsigned' => true),
                'related_class' => array('type' => Types::STRING, 'length' => 150),
                'related_id' => array('type' => Types::STRING, 'length' => 100),
            ),
            array('job_id', 'related_class', 'related_id'),
            array('table' => 'jms_jobs', 'columns' => array('job_id'), 'referencedColumns' => array('id'))
        );
    }
}