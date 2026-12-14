<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ImportLocationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'locations:import {--fresh : Truncate existing data before import}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import states and cities from JSON file';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting location data import...');

        // Path to JSON file
        $jsonPath = database_path('data/india_states_cities.json');

        if (!file_exists($jsonPath)) {
            $this->error("JSON file not found at: {$jsonPath}");
            return 1;
        }

        // Read and decode JSON
        $this->info('Reading JSON file...');
        $jsonContent = file_get_contents($jsonPath);
        $data = json_decode($jsonContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error('Error decoding JSON: ' . json_last_error_msg());
            return 1;
        }

        // Disable query logging for performance
        \DB::connection()->disableQueryLog();

        // Truncate if --fresh flag is provided
        if ($this->option('fresh')) {
            $this->warn('Truncating existing data...');
            // Disable foreign key checks temporarily
            \DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            \DB::table('cities')->truncate();
            \DB::table('states')->truncate();
            \DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        // Process the data
        $this->processCountryData($data);

        $this->info('Location data import completed successfully!');
        return 0;
    }

    /**
     * Process country data and import states/cities
     */
    protected function processCountryData(array $data)
    {
        // The JSON is an array with one country object
        $country = $data[0] ?? null;

        if (!$country || !isset($country['states'])) {
            $this->error('Invalid JSON structure');
            return;
        }

        $states = $country['states'];
        $totalStates = count($states);

        $this->info("Found {$totalStates} states to import");

        // Create progress bar
        $bar = $this->output->createProgressBar($totalStates);
        $bar->start();

        // Prepare states data for bulk insert
        $statesData = [];
        $citiesData = [];

        foreach ($states as $state) {
            $stateId = $state['id'];

            // Prepare state data
            $statesData[] = [
                'id' => $stateId,
                'name' => $state['name'],
                'state_code' => $state['state_code'] ?? null,
                'type' => $state['type'] ?? null,
                'country_id' => 101, // India
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Prepare cities data for this state
            if (isset($state['cities']) && is_array($state['cities'])) {
                foreach ($state['cities'] as $city) {
                    $citiesData[] = [
                        'id' => $city['id'],
                        'name' => $city['name'],
                        'state_id' => $stateId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        // Insert states in chunks
        $this->info('Inserting states...');
        $this->insertInChunks('states', $statesData, 500);

        // Insert cities in chunks
        $this->info('Inserting cities...');
        $this->insertInChunks('cities', $citiesData, 1000);

        $this->info("Imported {$totalStates} states and " . count($citiesData) . " cities");
    }

    /**
     * Insert data in chunks with transaction
     */
    protected function insertInChunks(string $table, array $data, int $chunkSize = 1000)
    {
        $chunks = array_chunk($data, $chunkSize);
        $totalChunks = count($chunks);

        $bar = $this->output->createProgressBar($totalChunks);
        $bar->start();

        foreach ($chunks as $chunk) {
            \DB::transaction(function () use ($table, $chunk) {
                // Use insertOrIgnore to skip duplicates instead of failing
                \DB::table($table)->insertOrIgnore($chunk);
            });

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
    }
}
