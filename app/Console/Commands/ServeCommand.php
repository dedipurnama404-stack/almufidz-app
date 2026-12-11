<?php

namespace App\Console\Commands;

use Illuminate\Foundation\Console\ServeCommand as BaseServeCommand;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'serve')]
class ServeCommand extends BaseServeCommand
{
    /**
     * Build the PHP development server command with a writable temp folder and 10 MB+ upload limits.
     *
     * @return array<int, string>
     */
    #[\Override]
    protected function serverCommand(): array
    {
        $uploadTmpDir = storage_path('framework/temp');

        if (! is_dir($uploadTmpDir)) {
            @mkdir($uploadTmpDir, 0755, true);
        }

        $command = parent::serverCommand();

        array_splice($command, 1, 0, [
            '-d', 'upload_tmp_dir='.$uploadTmpDir,
            '-d', 'sys_temp_dir='.$uploadTmpDir,
            '-d', 'upload_max_filesize=12M',
            '-d', 'post_max_size=16M',
        ]);

        return $command;
    }
}
