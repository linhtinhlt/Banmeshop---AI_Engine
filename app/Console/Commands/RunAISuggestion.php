<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RunAISuggestion extends Command
{
    protected $signature = 'ai:run-suggestion';

    protected $description = 'Run AI suggestion system';

    public function handle()
    {
        $python = "py";

        $script = base_path('AI_engine/main.py');

        $command = $python . " " . $script;

        exec($command . " 2>&1", $output, $resultCode);

        foreach ($output as $line) {
            $this->info($line);
        }

        if ($resultCode == 0) {
            $this->info('AI chạy thành công');
        } else {
            $this->error('AI chạy thất bại');
        }

        return 0;
    }
}