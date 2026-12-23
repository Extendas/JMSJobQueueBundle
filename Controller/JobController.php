<?php

namespace JMS\JobQueueBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use JMS\JobQueueBundle\Entity\Job;
use JMS\JobQueueBundle\Entity\Repository\JobManager;
use JMS\JobQueueBundle\View\JobFilter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Routing\Attribute\Route;

class JobController extends AbstractController
{
    private JobManager $jobManager;
    private EntityManagerInterface $entityManager;

    public function __construct(
        EntityManagerInterface $entityManager,
        JobManager $jobManager
    )
    {
        $this->entityManager = $entityManager;
        $this->jobManager = $jobManager;
    }

    #[Route('/', name: 'jms_jobs_overview')]
    public function overviewAction(Request $request): Response
    {
        $jobFilter = JobFilter::fromRequest($request);

        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('j')->from(Job::class, 'j')
            ->where($qb->expr()->isNull('j.originalJob'))
            // Raw DQL part: orderBy('j.id', 'DESC') is deprecated by doctrine/orm 3.8 in favour of an enum older versions don't know.
            ->add('orderBy', 'j.id DESC');

        $lastJobsWithError = $jobFilter->isDefaultPage() ? $this->jobManager->findLastJobsWithError(5) : [];
        foreach ($lastJobsWithError as $i => $job) {
            $qb->andWhere($qb->expr()->neq('j.id', '?'.$i));
            $qb->setParameter($i, $job->getId());
        }

        if ( ! empty($jobFilter->command)) {
            $qb->andWhere($qb->expr()->orX(
                $qb->expr()->like('j.command', ':commandQuery'),
            // Doesn't work for postgres
            //$qb->expr()->like('j.args', ':commandQuery')
            ))
                ->setParameter('commandQuery', '%'.$jobFilter->command.'%');
        }

        if ( ! empty($jobFilter->state)) {
            $qb->andWhere($qb->expr()->eq('j.state', ':jobState'))
                ->setParameter('jobState', $jobFilter->state);
        }

        $perPage = 50;

        $query = $qb->getQuery();
        $query->setMaxResults($perPage + 1);
        $query->setFirstResult(($jobFilter->page - 1) * $perPage);

        $jobs = $query->getResult();

        return $this->render('@JMSJobQueue/Job/overview.html.twig', array(
            'jobsWithError' => $lastJobsWithError,
            'jobs' => array_slice($jobs, 0, $perPage),
            'jobFilter' => $jobFilter,
            'hasMore' => count($jobs) > $perPage,
            'jobStates' => Job::getStates(),
        ));
    }

    #[Route('/{id}', name: 'jms_jobs_details')]
    public function detailsAction(Job $job): Response
    {
        $relatedEntities = array();
        foreach ($job->getRelatedEntities() as $entity) {
            $metadata = $this->entityManager->getClassMetadata($entity::class);
            $relatedEntities[] = array(
                'class' => $metadata->getName(),
                'id' => json_encode($metadata->getIdentifierValues($entity)),
                'raw' => $entity,
            );
        }

        return $this->render('@JMSJobQueue/Job/details.html.twig', array(
            'job' => $job,
            'relatedEntities' => $relatedEntities,
            'incomingDependencies' => $this->jobManager->getIncomingDependencies($job),
        ));
    }

    #[Route('/{id}/retry', name: 'jms_jobs_retry_job')]
    public function retryJobAction(Job $job): RedirectResponse
    {
        $state = $job->getState();

        if (
            Job::STATE_FAILED !== $state &&
            Job::STATE_TERMINATED !== $state &&
            Job::STATE_INCOMPLETE !== $state
        ) {
            throw new HttpException(400, 'Given job can\'t be retried');
        }

        $retryJob = clone $job;

        $this->entityManager->persist($retryJob);
        $this->entityManager->flush();

        $url = $this->generateUrl('jms_jobs_details', array('id' => $retryJob->getId()));

        return new RedirectResponse($url, 201);
    }
}
