<?php

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PrivatizePaymentProofs extends Command
{
    protected $signature = 'app:privatize-payment-proofs';

    protected $description = 'Move payment proof files to private storage and remove verified public copies';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('This command requires an interactive terminal. No files were changed.');

            return self::FAILURE;
        }

        if (! $this->confirm('Copy payment proofs to private storage, verify them, and delete their public copies?', false)) {
            $this->info('Migration cancelled. No files were changed.');

            return self::SUCCESS;
        }

        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $referencedPaths = Payment::query()
            ->whereNotNull('proof_image')
            ->pluck('proof_image')
            ->all();
        $paths = array_values(array_unique(array_merge(
            $public->allFiles('payment-proofs'),
            $referencedPaths,
        )));
        $migrated = 0;
        $failures = 0;

        foreach ($paths as $path) {
            if (! is_string($path) || preg_match('#\Apayment-proofs/[A-Za-z0-9][A-Za-z0-9._-]*\.(?:jpe?g|png|webp)\z#i', $path) !== 1) {
                $this->error('Skipped an invalid or unsupported payment proof path.');
                $failures++;

                continue;
            }

            $publicExists = $public->exists($path);
            $privateExists = $private->exists($path);

            if (! $publicExists && ! $privateExists) {
                $this->error('A payment proof file is missing from both public and private storage.');
                $failures++;

                continue;
            }

            if ($publicExists && $privateExists && ! $this->filesMatch($path)) {
                $this->error('A public and private proof pair did not match; the public file was retained.');
                $failures++;

                continue;
            }

            if ($publicExists && ! $privateExists && ! $this->copyAndVerify($path)) {
                $this->error('A payment proof could not be copied and verified; its public copy was retained.');
                $failures++;

                continue;
            }

            if ($publicExists && ! $public->delete($path)) {
                $this->error('A verified public payment proof copy could not be removed.');
                $failures++;

                continue;
            }

            $migrated++;
        }

        $this->info("Private payment proof migration complete: {$migrated} files secured.");
        if ($failures > 0) {
            $this->error("{$failures} file(s) need manual review. Their public copies were retained when verification failed.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function copyAndVerify(string $path): bool
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $stream = $public->readStream($path);

        if (! is_resource($stream)) {
            return false;
        }

        $written = false;
        try {
            $written = $private->put($path, $stream);
        } finally {
            fclose($stream);
        }

        if (! $written || ! $private->exists($path) || ! $this->filesMatch($path)) {
            $private->delete($path);

            return false;
        }

        return true;
    }

    private function filesMatch(string $path): bool
    {
        $publicHash = hash_file('sha256', Storage::disk('public')->path($path));
        $privateHash = hash_file('sha256', Storage::disk('local')->path($path));

        return is_string($publicHash)
            && is_string($privateHash)
            && hash_equals($publicHash, $privateHash);
    }
}
