<?php

namespace JMS\JobQueueBundle\Console;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use JMS\JobQueueBundle\Entity\Job;
use Symfony\Bundle\FrameworkBundle\Console\Application as BaseApplication;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Records debugging information for executed commands.
 *
 * @author Johannes M. Schmitt <schmittjoh@gmail.com>
 */
class Application extends BaseApplication
{
    private ?InputInterface $input = null;

    public function __construct(KernelInterface $kernel)
    {
        parent::__construct($kernel);

        $this->getDefinition()->addOption(new InputOption('--jms-job-id', null, InputOption::VALUE_REQUIRED, 'The ID of the Job.'));
    }

    public function doRun(InputInterface $input, OutputInterface $output): int
    {
        $this->input = $input;

        try {
            $rs = parent::doRun($input, $output);
            $this->saveDebugInformation();

            return $rs;
        } catch (\Throwable $ex) {
            $this->saveDebugInformation($ex);

            throw $ex;
        }
    }

    private function saveDebugInformation(?\Throwable $ex = null): void
    {
        if ( ! $this->input->hasOption('jms-job-id') || null === $jobId = $this->input->getOption('jms-job-id')) {
            return;
        }

        $this->getConnection()->executeStatement(
            "UPDATE jms_jobs SET stackTrace = :trace, memoryUsage = :memoryUsage, memoryUsageReal = :memoryUsageReal WHERE id = :id",
            array(
                'id' => $jobId,
                'memoryUsage' => memory_get_peak_usage(),
                'memoryUsageReal' => memory_get_peak_usage(true),
                'trace' => serialize($ex ? FlattenException::createFromThrowable($ex) : null),
            ),
            array(
                'id' => ParameterType::INTEGER,
                'memoryUsage' => ParameterType::INTEGER,
                'memoryUsageReal' => ParameterType::INTEGER,
                'trace' => ParameterType::LARGE_OBJECT,
            )
        );
    }

    private function getConnection(): Connection
    {
        return $this->getKernel()->getContainer()->get('doctrine')->getManagerForClass(Job::class)->getConnection();
    }
}
