<?php
// Read-only register/export contracts against disposable, rolled-back fixtures.
require __DIR__.'/bootstrap.php';

use App\Modules\Orders\Controllers\OrderController;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

Artisan::call('migrate', ['--force' => true]);
DB::beginTransaction();
try {
    $viewer = User::forceCreate(['name'=>'Orders reader', 'email'=>'orders-register-reader@example.invalid', 'password'=>bcrypt('Synthetic123!')]);
    $other = User::forceCreate(['name'=>'Other reader', 'email'=>'orders-register-other@example.invalid', 'password'=>bcrypt('Synthetic123!')]);
    $admin = User::forceCreate(['name'=>'Orders admin', 'email'=>'orders-register-admin@example.invalid', 'password'=>bcrypt('Synthetic123!')]);
    $role=\App\Modules\Users\Models\Role::firstOrCreate(['name'=>'Admin','guard_name'=>'web']);
    $admin->assignRole($role);
    foreach(['orders.view.pending','orders.view.dispatched','orders.view.delivered'] as $permission){
        Permission::firstOrCreate(['name'=>$permission,'guard_name'=>'web']); $viewer->givePermissionTo($permission);
    }
    $party=DB::table('parties')->insertGetId(['type'=>'customer','firstname'=>'Register buyer']);
    $warehouse=DB::table('warehouses')->insertGetId(['name'=>'Register warehouse','status'=>'active']);
    $product=DB::table('products')->insertGetId(['name'=>'Register product','sku'=>'REGISTER-PARITY','slug'=>'register-parity','selling_price'=>100]);
    DB::table('stocks')->insert(['product_id'=>$product,'warehouse_id'=>$warehouse,'quantity'=>50,'reserved_qty'=>0]);
    DB::table('cancel_reasons')->insert(['reason'=>'Register cancellation reason','is_active'=>true]);
    $make=function(string $number,string $status,int $creator,?string $date=null)use($party,$warehouse,$product){
        $id=DB::table('orders')->insertGetId(['order_no'=>$number,'status'=>$status,'type'=>'sale','party_id'=>$party,'warehouse_id'=>$warehouse,'order_date'=>$date??today(),'net_amount'=>100,'created_by'=>$creator]);
        DB::table('order_items')->insert(['order_id'=>$id,'product_id'=>$product,'quantity'=>1,'unit_price'=>100,'total_amount'=>100]); return $id;
    };
    $own=$make('REGISTER-OWN','pending',$viewer->id);
    $foreign=$make('REGISTER-FOREIGN','pending',$other->id);
    $old=$make('REGISTER-OLD','pending',$viewer->id,today()->subDays(45)->toDateString());
    $invoiced=$make('REGISTER-INVOICED','confirmed',$admin->id);
    DB::table('invoices')->insert(['order_id'=>$invoiced,'invoice_no'=>'INV-REGISTER','invoice_date'=>today(),'total_amount'=>100,'tax_amount'=>0,'net_amount'=>100,'status'=>'unpaid']);
    $requested=$make('REGISTER-REQUESTED','dispatched',$viewer->id);
    DB::table('order_returns')->insert(['order_id'=>$requested,'return_no'=>'RET-REGISTER-REQUESTED','status'=>'pending','reason'=>'Test']);
    $returned=$make('REGISTER-RETURNED','delivered',$viewer->id);
    DB::table('order_returns')->insert(['order_id'=>$returned,'return_no'=>'RET-REGISTER-RETURNED','status'=>'completed','reason'=>'Test']);
    $controller=app(OrderController::class);
    $request=function(array $filters) { $r=requestFor(['search'=>'REGISTER-',...$filters],'GET'); app()->instance('request',$r); return $r; };
    $read=fn(array $filters)=>$controller->index($request($filters))->getData(true);
    $csv=function(array $filters)use($controller,$request){$response=$controller->bulkExport($request($filters)); ob_start();$response->sendContent();return ob_get_clean();};
    auth()->setUser($admin);
    $base=['status'=>'pending,unfulfillable,pending_confirmation,confirmed,processing,ready_to_ship','date'=>'30d','limit'=>25,'page'=>1,'sort_field'=>'id','sort_direction'=>'desc','include_options'=>1];
    $result=$read($base);
    check($result['orders']['total']===3,'six-status 30-day register matches the supplied web selection');
    check(isset($result['products'],$result['warehouses'],$result['reasons']['cancel'],$result['carrierProvidersMap']),'opt-in metadata exposes the same register options and active reasons as web');
    check(in_array('Register cancellation reason',array_column($result['reasons']['cancel'],'reason'),true),'reason values are read from database catalogs');
    $plain=$read(['limit'=>1]);
    check(!array_key_exists('products',$plain)&&!array_key_exists('reasons',$plain),'existing JSON clients keep the lightweight response contract');
    $body=$csv($base);
    check(str_contains($body,'REGISTER-OWN')&&!str_contains($body,'REGISTER-OLD'),'export expands the same 30-day preset as the paginated register');
    foreach(['return_requested'=>'REGISTER-REQUESTED','returned'=>'REGISTER-RETURNED'] as $status=>$expected){
        $list=$read(['status'=>$status]);$body=$csv(['status'=>$status]);
        check(count($list['orders']['data'])===1&&$list['orders']['data'][0]['order_no']===$expected&&str_contains($body,$expected),"$status uses the same derived return status in register and export");
    }
    $list=$read(['payment_status'=>'unpaid']);$body=$csv(['payment_status'=>'unpaid']);
    check($list['orders']['total']===1&&str_contains($body,'REGISTER-INVOICED')&&!str_contains($body,'REGISTER-OWN'),'payment filters apply equally to the list and CSV export');
    $invoiceId=DB::table('invoices')->where('order_id',$invoiced)->value('id');
    DB::table('payments')->insert(['payment_no'=>'PAY-REGISTER','invoice_id'=>$invoiceId,'order_id'=>$invoiced,'amount'=>100,'payment_method'=>'cash','status'=>'completed','payment_date'=>today()]);
    $request([]);
    $detail=$controller->show((string)$invoiced)->getData(true)['order'];
    check($detail['invoice']['payment_status']==='paid'&&DB::table('invoices')->where('id',$invoiceId)->value('status')==='unpaid','detail payment classification matches completed payments without rewriting stored invoice status');
    DB::table('stocks')->where('product_id',$product)->update(['quantity'=>0]);
    $request([]);$detail=$controller->show((string)$own)->getData(true)['order'];
    check($detail['is_unfulfillable']===true&&$detail['lifecycle_status']==='unfulfillable','fresh order details retain the register stock classification before confirmation');
    DB::table('stocks')->where('product_id',$product)->update(['quantity'=>50]);
    $list=$read(['status'=>'__no_status_selected__']);$body=$csv(['status'=>'__no_status_selected__']);
    check($list['orders']['total']===0&&!str_contains($body,'REGISTER-'),'clearing every status never exports all orders');
    invalid(fn()=>$csv(['payment_status'=>'invalid']),'CSV rejects invalid payment filter values');
    invalid(fn()=>$csv(['from_date'=>'2026-12-10','to_date'=>'2026-11-10']),'CSV rejects reversed date boundaries');
    auth()->setUser($viewer);
    $result=$read(['date'=>'today','include_options'=>1]);
    $numbers=array_column($result['orders']['data'],'order_no');
    check(in_array('REGISTER-OWN',$numbers)&&!in_array('REGISTER-FOREIGN',$numbers),'native register retains creator and status visibility scope');
    $todayTrend=end($result['trends']);
    check($todayTrend['orders']===3&&(float)$todayTrend['revenue']===300.0,'seven-day trends exclude other creators and unauthorized statuses');
    $viewer->revokePermissionTo(['orders.view.dispatched','orders.view.delivered']);
    $viewer->unsetRelation('permissions');
    $restricted=$read(['date'=>'today']);$restrictedTrend=end($restricted['trends']);
    check($restricted['stats']['total']===1&&$restrictedTrend['orders']===1,'permission changes do not reuse broader cached order or trend aggregates');
    $body=$csv([]);
    check(str_contains($body,'REGISTER-OWN')&&!str_contains($body,'REGISTER-FOREIGN')&&!str_contains($body,'REGISTER-INVOICED'),'export retains the same ownership/status scope');
    echo "Order register parity checks completed.\n";
} finally { DB::rollBack(); }
