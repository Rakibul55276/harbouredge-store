<?php

namespace App\Console\Commands;

use App\Api\StorefrontKeyRepository;
use Illuminate\Console\Command;
use Webkul\BagistoApi\Models\StorefrontKey;

/**
 * Creates the storefront API key for the HarbourEdge mobile app, once.
 *
 * The key is written to storage/app/mobile-app-key.txt (readable only by the account) instead of
 * the console, so it does not end up in deploy logs. The app sends it as X-STOREFRONT-KEY.
 */
class HarbourEdgeAppKey extends Command
{
    /**
     * The key's name in the storefront_keys table.
     */
    public const KEY_NAME = 'HarbourEdge Mobile App';

    /**
     * Requests per minute for the whole app (every customer shares this key); the package maximum.
     */
    public const RATE_LIMIT = 5000;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'harbouredge:app-key';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create the mobile app storefront API key (once) and save it to storage/app/mobile-app-key.txt';

    /**
     * Create a new command instance.
     */
    public function __construct(protected StorefrontKeyRepository $storefrontKeyRepository)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $key = $this->storefrontKeyRepository->findOneByField('name', self::KEY_NAME);

        if (! $key) {
            $key = $this->storefrontKeyRepository->create([
                'name' => self::KEY_NAME,
                'key' => StorefrontKey::generateKey(),
                'is_active' => true,
                'rate_limit' => self::RATE_LIMIT,
            ]);

            $this->components->info('Mobile app API key created.');
        } else {
            $this->components->info('Mobile app API key already exists.');
        }

        $file = storage_path('app/mobile-app-key.txt');

        file_put_contents($file, 'X-STOREFRONT-KEY: '.$key->key.PHP_EOL);

        @chmod($file, 0600);

        $this->components->info('Saved to storage/app/mobile-app-key.txt');

        return self::SUCCESS;
    }
}
