<?php
namespace App\Services;

use App\Models\{AuditEvent, Catalog, Category, InventoryMovement, Order, Product, StoreSetting, User};
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** One-time, additive import. Existing new-store records are never overwritten by a redeploy. */
class LegacyImportService
{
    private const IMAGES = [
        'ALI-PERRO-ADULTO'=>'perro-adulto-2kg.jpg','ALI-GATO-ADULTO'=>'gato-adulto-1kg.webp',
        'ALI-CACHORRO'=>'cachorro-1kg.webp','ALI-PREMIOS'=>'premios-perro-150g.webp',
        'ACC-COLLAR'=>'collar-ajustable.webp','ACC-CORREA'=>'correa-paseo.webp',
        'ACC-COMEDERO'=>'comedero-acero.webp','ACC-JUGUETE'=>'pelota-juego.jpg',
    ];

    public function run(): array
    {
        $legacy = $this->hasLegacy();
        return DB::transaction(function () use ($legacy) {
            StoreSetting::firstOrCreate(['id'=>1], [
                'name'=>'Garras y Huellas','tagline'=>'Todo para cuidar sus mejores momentos','currency'=>'USD',
                'about'=>'Somos una tienda de productos para mascotas que reúne alimentos y accesorios para acompañar su cuidado cotidiano.',
                'mission'=>'Acercar productos para mascotas con información clara, atención cercana y una experiencia de compra sencilla.',
                'vision'=>'Ser una tienda digital de confianza para quienes comparten su vida con perros y gatos.',
            ]);
            $catalog=Catalog::firstOrCreate(['slug'=>'mascotas'],['name'=>'Productos para mascotas','description'=>'Alimentos y accesorios para perros y gatos.','is_active'=>true]);
            $categoryMap=[];
            if ($legacy) {
                foreach (DB::connection('legacy')->table('categorias_comercio')->orderBy('id_categoria')->get() as $row) {
                    $categoryMap[$row->id_categoria]=Category::firstOrCreate(['slug'=>Str::slug($row->nombre)],['catalog_id'=>$catalog->id,'name'=>$row->nombre,'is_active'=>true]);
                }
                $legacyProducts=DB::connection('legacy')->table('productos_comercio')->orderBy('id_producto')->get();
                $productMap=[];
                foreach ($legacyProducts as $row) {
                    $category=$categoryMap[$row->id_categoria]??null;
                    if (!$category) { continue; }
                    $product=Product::withTrashed()->firstOrCreate(['sku'=>$row->sku],[
                        'category_id'=>$category->id,'name'=>$row->nombre,'slug'=>Str::slug($row->nombre).'-'.Str::lower($row->sku),
                        'description'=>$row->descripcion,'price_cents'=>Money::cents((string)$row->precio),'stock'=>(int)$row->stock,
                        'is_active'=>(bool)$row->activo,'image_path'=>isset(self::IMAGES[$row->sku])?'assets/productos/'.self::IMAGES[$row->sku]:null,
                    ]);
                    $productMap[$row->id_producto]=$product;
                    if ($product->wasRecentlyCreated) { $this->initial($product,'Existencias trasladadas de la tienda anterior.'); }
                }
                $this->legacyAdmin();
                $this->legacyOrders($productMap);
            } else {
                $this->fallbackProducts($catalog);
            }
            $this->ownerFromEnvironment();
            return ['legacy'=>$legacy,'catalogs'=>Catalog::count(),'categories'=>Category::count(),'products'=>Product::count(),'orders'=>Order::count(),'administrators'=>User::where('role','admin')->count()];
        }, 3);
    }

    private function hasLegacy(): bool
    {
        if (!config('database.connections.legacy')) { return false; }
        try { return Schema::connection('legacy')->hasTable('productos_comercio') && Schema::connection('legacy')->hasTable('categorias_comercio'); }
        catch (\Throwable $e) { report($e); return false; }
    }

    private function initial(Product $p, string $reason): void
    {
        InventoryMovement::create(['product_id'=>$p->id,'type'=>'initial','before_stock'=>0,'quantity'=>$p->stock,'after_stock'=>$p->stock,'reason'=>$reason]);
        AuditEvent::record('product.imported',$p,'Producto incorporado al catálogo.');
    }

    private function legacyAdmin(): void
    {
        if (!Schema::connection('legacy')->hasTable('usuarios') || !Schema::connection('legacy')->hasTable('roles')) { return; }
        // No clinical clients, appointments or staff profiles are copied into the new shop.
        $admins=DB::connection('legacy')->table('usuarios as u')->join('roles as r','r.id_rol','=','u.id_rol')->where('r.nombre','Administrador')->where('u.activo',1)->select('u.nombre','u.correo','u.password_hash')->get();
        foreach ($admins as $row) {
            if (!filter_var($row->correo,FILTER_VALIDATE_EMAIL) || !preg_match('/^\$(?:2[ayb]\$|argon2)/',$row->password_hash??'')) { continue; }
            if (User::where('email',mb_strtolower($row->correo))->exists()) { continue; }
            $u=new User;
            $u->forceFill(['name'=>$row->nombre,'email'=>mb_strtolower($row->correo),'password'=>$row->password_hash,'role'=>'admin','is_active'=>true]);
            $u->save();
            AuditEvent::record('admin.imported',$u,'Acceso administrador existente trasladado; correo pendiente de verificación.');
        }
    }

    private function ownerFromEnvironment(): void
    {
        $email=mb_strtolower(trim((string)config('shop.owner_email','')));
        $password=(string)config('shop.owner_password','');
        if (!$email || !$password || User::where('email',$email)->exists()) { return; }
        if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<12) {
            throw new \RuntimeException('La cuenta propietaria requiere un correo válido y una contraseña de al menos 12 caracteres.');
        }
        $u=new User;
        $u->forceFill(['name'=>config('shop.owner_name','Administrador de tienda'),'email'=>$email,'password'=>Hash::make($password),'role'=>'admin','is_active'=>true])->save();
        AuditEvent::record('admin.created',$u,'Cuenta propietaria creada durante la instalación.');
    }

    private function legacyOrders(array $productMap): void
    {
        if (!Schema::connection('legacy')->hasTable('pedidos_comercio') || !Schema::connection('legacy')->hasTable('detalle_pedido_comercio')) { return; }
        DB::connection('legacy')->table('pedidos_comercio')->orderBy('id_pedido')->chunk(100,function ($rows) use ($productMap) {
            foreach ($rows as $row) {
                if (Order::where('number',$row->codigo)->exists()) { continue; }
                $order=Order::create([
                    'user_id'=>null,'number'=>$row->codigo,'checkout_key'=>hash('sha256','legacy-order:'.$row->id_pedido.':'.$row->codigo),
                    'customer_name'=>$row->contacto_nombre,'customer_email'=>$row->contacto_email,'customer_phone'=>$row->contacto_telefono,
                    'shipping_address'=>'Retiro en clínica indicado en la versión anterior.',
                    'subtotal_cents'=>Money::cents((string)$row->subtotal),'shipping_cents'=>0,'total_cents'=>Money::cents((string)$row->total),
                    'status'=>'confirmed','payment_status'=>'approved','notes'=>'Pedido anterior importado para consulta. Pago SIMULADO. No asociado a una cuenta de cliente.',
                    'confirmed_at'=>$row->creado_en,'created_at'=>$row->creado_en,'updated_at'=>$row->creado_en,
                ]);
                foreach (DB::connection('legacy')->table('detalle_pedido_comercio')->where('id_pedido',$row->id_pedido)->orderBy('id_detalle')->get() as $item) {
                    $product=$productMap[$item->id_producto]??null;
                    $unit=Money::cents((string)$item->precio_unitario);
                    $order->items()->create(['product_id'=>$product?->id,'product_name'=>$item->nombre,'sku'=>$product?->sku,'unit_price_cents'=>$unit,'quantity'=>(int)$item->cantidad,'line_total_cents'=>$unit*(int)$item->cantidad]);
                }
                AuditEvent::record('order.imported',$order,'Pedido anterior conservado sin alterar existencias.');
            }
        });
    }

    private function fallbackProducts(Catalog $catalog): void
    {
        $categories=[];
        foreach (['Alimentos','Accesorios'] as $name) { $categories[$name]=Category::firstOrCreate(['slug'=>Str::slug($name)],['catalog_id'=>$catalog->id,'name'=>$name,'is_active'=>true]); }
        $rows=[
            ['Alimentos','ALI-PERRO-ADULTO','Alimento para perro adulto 2 kg','Pro-can Adultos, receta original de pollo para razas medianas y grandes. Presentación de 2 kg.',1850,24],
            ['Alimentos','ALI-GATO-ADULTO','Alimento para gato adulto 1 kg','Master Cat para gatos adultos, sabor carne. Venta por 1 kg; imagen referencial de un empaque de 20 kg.',1275,30],
            ['Alimentos','ALI-CACHORRO','Alimento para cachorro 1 kg','Purina Dog Chow Extra Life para cachorros medianos y grandes. Venta por 1 kg.',1190,18],
            ['Alimentos','ALI-PREMIOS','Premios para perro 150 g',"Duke's Jerky de hígado de res para perros. Bolsa de 150 g.",450,40],
            ['Accesorios','ACC-COLLAR','Collar ajustable','Collar rosado ajustable para perros, con argolla metálica. Venta por un collar.',725,25],
            ['Accesorios','ACC-CORREA','Correa de paseo','Correa roja tipo cuerda con asa y mosquetón. Venta por una correa.',990,20],
            ['Accesorios','ACC-COMEDERO','Comedero de acero inoxidable','Comedero de acero inoxidable con base negra para agua o alimento.',850,22],
            ['Accesorios','ACC-JUGUETE','Pelota de juego','Pelota azul con relieve hexagonal. Venta por una pelota; imagen referencial.',575,35],
        ];
        foreach ($rows as [$category,$sku,$name,$description,$price,$stock]) {
            $p=Product::withTrashed()->firstOrCreate(['sku'=>$sku],['category_id'=>$categories[$category]->id,'name'=>$name,'slug'=>Str::slug($name).'-'.Str::lower($sku),'description'=>$description,'price_cents'=>$price,'stock'=>$stock,'is_active'=>true,'image_path'=>'assets/productos/'.self::IMAGES[$sku]]);
            if ($p->wasRecentlyCreated) { $this->initial($p,'Existencia inicial del catálogo.'); }
        }
    }
}
