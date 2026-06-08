<?php

namespace App\Console\Commands\SynapCores;

use Illuminate\Console\Command;
use App\Services\SynapCores;

class TrainModel extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'synapcores:train';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Train churn prediction model using SynapCores';

    /**
     * Execute the console command.
     */
    public function handle(SynapCores $synapcores)
    {
        $this->info('Starting model training...');

        /**
         * Step 1:
         * Create ML experiment/model.
         */
        $createExperimentSql = "
            CREATE EXPERIMENT churn_v1 AS
                SELECT
                    tier,
                    tenure_months,
                    visits_30d,
                    spend_30d,
                    last_visit_at,
                    churned AS target
                FROM loyalty_members
            WITH (
                task_type = 'binary_classification',
                target_column = 'target',
                optimization_metric = 'auc',
                max_trials = 20,
                algorithms = ['logistic_regression', 'random_forest', 'gradient_boosting']
            );
        ";

        $synapcores->execute($createExperimentSql);

        $this->info('Experiment created.');

        /**
         * Step 2:
         * Train the model.
         */
        $trainSql = "TRAIN churn_v1";

        $synapcores->execute($trainSql);

        $this->info('Model trained successfully.');
    }
}
