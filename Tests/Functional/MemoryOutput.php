<?php

namespace JMS\JobQueueBundle\Tests\Functional;

use Symfony\Component\Console\Output\Output;

class MemoryOutput extends Output
{
    private string $output = '';

    protected function doWrite(string $message, bool $newline): void
    {
        $this->output .= $message;

        if ($newline) {
            $this->output .= "\n";
        }
    }

    public function getOutput(): string
    {
        return $this->output;
    }
}
