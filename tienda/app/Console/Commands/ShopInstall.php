<?php
namespace App\Console\Commands;
use App\Services\LegacyImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ShopInstall extends Command
{
    protected $signature='shop:install';
    protected $description='Instala la tienda e importa el catálogo y pedidos anteriores sin sobrescribir datos nuevos.';

    public function handle(LegacyImportService $importer): int
    {
        // Serialize two deployment starts on the same MySQL database.
        $mysql=DB::getDriverName()==='mysql';
        $lock='garras-shop-install-'.substr(hash('sha256',config('database.connections.'.config('database.default').'.database','')),0,32);
        if ($mysql && (int) DB::selectOne('SELECT GET_LOCK(?, 60) AS acquired',[$lock])->acquired!==1) {
            $this->error('Otro instalador está trabajando. Reintenta en unos momentos.'); return self::FAILURE;
        }
        try {
            if ($this->call('migrate',['--force'=>true])!==self::SUCCESS) { return self::FAILURE; }
            $result=$importer->run();
            $this->info('Tienda preparada. Productos: '.$result['products'].'. Pedidos conservados: '.$result['orders'].'. Administradores: '.$result['administrators'].'.');
            if (!$result['administrators']) { $this->warn('Configura la cuenta propietaria antes de publicar el panel.'); }
            return self::SUCCESS;
        } finally {
            if ($mysql) { DB::select('SELECT RELEASE_LOCK(?)',[$lock]); }
        }
    }
}
