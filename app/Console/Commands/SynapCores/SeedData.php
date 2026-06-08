<?php

namespace App\Console\Commands\SynapCores;

use Illuminate\Console\Command;
use App\Models\LoyaltyMember;
use App\Services\SynapCores;

class SeedData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'synapcores:seed';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed fake loyalty member data for SynapCores ML training';

    /**
     * Execute the console command.
     */
    public function handle(SynapCores $synapcores)
    {
        $this->info('Drop loyalty_members Table if exists.');

        $dropTableSql = "DROP TABLE IF EXISTS loyalty_members CASCADE;";

        $synapcores->execute($dropTableSql);

        $this->info('Create loyalty_members Table.');

        $createTableSql = "
            CREATE TABLE loyalty_members (
                id BIGINT PRIMARY KEY,
                tier VARCHAR(20) NOT NULL,
                tenure_months INTEGER NOT NULL,
                visits_30d INTEGER NOT NULL,
                spend_30d DECIMAL(10,2) NOT NULL,
                last_visit_at TIMESTAMP NULL DEFAULT NULL,
                churned BOOLEAN NOT NULL
            );
        ";

        $synapcores->execute($createTableSql);

        $this->info('Insert Data.');

        $batchSize = 500; // batch size for insert sql query
        $loyalty_members = LoyaltyMember::select('id', 'tier', 'tenure_months', 'visits_30d', 'spend_30d', 'last_visit_at', 'churned')->get();
        
        // $batchSize = 3;
        // $loyalty_members = LoyaltyMember::select('id', 'tier', 'tenure_months', 'visits_30d', 'spend_30d', 'last_visit_at', 'churned')->limit(10)->get();

        foreach($loyalty_members->chunk($batchSize) as $chunk) {
            $firstId = $chunk->first()->id;
            $lastId = $chunk->last()->id;

            $insertDataArr = [];

            foreach ($chunk as $index => $loyalty_member) {
                // add data in insert query
                $insertDataArr[] = "($loyalty_member->id, '$loyalty_member->tier', $loyalty_member->tenure_months, $loyalty_member->visits_30d, $loyalty_member->spend_30d, '$loyalty_member->last_visit_at', $loyalty_member->churned)";
            }

            // run base sql query
            $insertDataSql = "INSERT INTO loyalty_members (id, tier, tenure_months, visits_30d, spend_30d, last_visit_at, churned) VALUES "
                .implode(',', $insertDataArr)
                .";";

            $synapcores->execute($insertDataSql);

            $this->info('Form ID = '.$firstId.' to '.$lastId.' data inserted successfully.');
        }

        $this->info('task completed successfully.');
    }
}
