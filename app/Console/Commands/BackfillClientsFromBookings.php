<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Services\PassengerClientSync;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class BackfillClientsFromBookings extends Command
{
    protected $signature = 'clients:backfill-from-bookings
                            {--dry-run : Show what would change without writing}';

    protected $description = 'Register the people on bookings made before client auto-registration existed';

    public function handle(PassengerClientSync $sync): int
    {
        $dryRun  = (bool) $this->option('dry-run');
        $synced  = 0;
        $created = 0;
        $failed  = 0;

        foreach (array_keys(PassengerClientSync::MAPS) as $modelClass) {
            $this->newLine();
            $this->line('<comment>' . class_basename($modelClass) . '</comment>');

            $modelClass::query()
                ->orderBy('id')
                ->chunkById(100, function ($records) use ($sync, $dryRun, &$synced, &$created, &$failed) {
                    foreach ($records as $record) {
                        DB::beginTransaction();

                        try {
                            $before = Client::count();

                            $sync->sync($record);

                            $new = Client::count() - $before;

                            $this->line(sprintf(
                                '  #%-4d %-28s +%d new → client %s',
                                $record->getKey(),
                                mb_strimwidth($this->describe($record), 0, 28, '…'),
                                $new,
                                $record->client_id ?? '—'
                            ));

                            $synced++;
                            $created += $new;

                            $dryRun ? DB::rollBack() : DB::commit();
                        } catch (\Throwable $e) {
                            DB::rollBack();
                            $failed++;
                            $this->error(sprintf('  #%d failed: %s', $record->getKey(), $e->getMessage()));
                        }
                    }
                });
        }

        $this->newLine();
        $this->info($dryRun
            ? "Dry run: {$synced} booking(s) would sync and {$created} client(s) would be created. Nothing was written."
            : "Synced {$synced} booking(s), created {$created} client(s).");

        if ($failed > 0) {
            $this->warn("{$failed} booking(s) failed — see the errors above.");
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** The primary person's name, whichever column the model keeps it in. */
    private function describe(Model $record): string
    {
        $map = PassengerClientSync::MAPS[$record::class];

        return (string) ($record->{$map['name']} ?: '(no name)');
    }
}
