<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Storage;
use App\Services\TelegramBot;

class SettingsController extends Controller
{
    /* ================= COMPANY SETTINGS ================= */
    public function company()
    {
        $settings = [
            'company_name' => optional(Setting::firstWhere('key', 'company_name'))->value,
            'address' => optional(Setting::firstWhere('key', 'company_address'))->value,
            'phone' => optional(Setting::firstWhere('key', 'company_phone'))->value,
            'email' => optional(Setting::firstWhere('key', 'company_email'))->value,
            'website' => optional(Setting::firstWhere('key', 'company_website'))->value,
            'logo_url' => optional(Setting::firstWhere('key', 'company_logo'))->value,
        ];
        return view('settings.company', compact('settings'));
    }

    public function saveCompany(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
        ]);

        foreach ($validated as $key => $value) {
            Setting::updateOrCreate(
                ['key' => 'company_' . $key],
                ['value' => $value]
            );
        }

        return redirect()->route('settings.company')
            ->with('ok', 'Company profile updated successfully');
    }

    public function saveLogo(Request $request)
    {
        $request->validate([
            'logo' => 'required|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        if ($request->hasFile('logo')) {
            $oldLogo = optional(Setting::firstWhere('key', 'company_logo'))->value;
            if ($oldLogo) {
                Storage::delete('public/' . $oldLogo);
            }

            $path = $request->file('logo')->store('company/logo', 'public');
            Setting::updateOrCreate(
                ['key' => 'company_logo'],
                ['value' => $path]
            );
        }

        return redirect()->route('settings.company')
            ->with('ok', 'Company logo updated successfully');
    }

    /* ================= LICENSE MANAGEMENT ================= */
    public function license()
    {
        $license = [
            'serial_number' => optional(Setting::firstWhere('key', 'license_serial'))->value,
            'company_name' => optional(Setting::firstWhere('key', 'license_company'))->value,
            'valid_until' => optional(Setting::firstWhere('key', 'license_expiry'))->value,
            'features' => json_decode(optional(Setting::firstWhere('key', 'license_features'))->value ?? '[]'),
            'is_active' => (bool)optional(Setting::firstWhere('key', 'license_active'))->value,
        ];
        return view('settings.license', compact('license'));
    }

    public function activateLicense(Request $request)
    {
        $validated = $request->validate([
            'serial_number' => 'required|string|min:16|max:64',
            'company_name' => 'required|string|max:255'
        ]);

        try {
            // Here you would validate the license with your license server
            // This is a simplified example
            $expiryDate = now()->addYear();
            $features = ['basic', 'premium'];

            Setting::updateOrCreate(['key' => 'license_serial'], ['value' => $validated['serial_number']]);
            Setting::updateOrCreate(['key' => 'license_company'], ['value' => $validated['company_name']]);
            Setting::updateOrCreate(['key' => 'license_expiry'], ['value' => $expiryDate]);
            Setting::updateOrCreate(['key' => 'license_features'], ['value' => json_encode($features)]);
            Setting::updateOrCreate(['key' => 'license_active'], ['value' => '1']);

            return redirect()->route('settings.license')
                ->with('ok', 'License activated successfully');
        } catch (\Exception $e) {
            return redirect()->route('settings.license')
                ->with('error', 'Failed to activate license: ' . $e->getMessage());
        }
    }

    public function checkLicense()
    {
        $license = [
            'serial' => optional(Setting::firstWhere('key', 'license_serial'))->value,
            'expiry' => optional(Setting::firstWhere('key', 'license_expiry'))->value,
            'active' => (bool)optional(Setting::firstWhere('key', 'license_active'))->value,
        ];

        if (!$license['serial']) {
            return response()->json(['status' => 'invalid', 'message' => 'No license found']);
        }

        if (!$license['active']) {
            return response()->json(['status' => 'inactive', 'message' => 'License is not active']);
        }

        if (strtotime($license['expiry']) < time()) {
            return response()->json(['status' => 'expired', 'message' => 'License has expired']);
        }

        return response()->json([
            'status' => 'valid',
            'expires' => $license['expiry'],
            'features' => json_decode(optional(Setting::firstWhere('key', 'license_features'))->value ?? '[]'),
        ]);
    }

    /* ================= TELEGRAM ================= */
    public function telegram()
    {
        $token = optional(Setting::firstWhere('key','telegram_token'))->value;
        $chat = optional(Setting::firstWhere('key','telegram_chat_ids'))->value;
        $additionalBots = optional(Setting::firstWhere('key','telegram_additional_bots'))->value;
        $additionalBots = json_decode($additionalBots, true) ?? [];
        
        return view('settings.telegram', compact('token', 'chat', 'additionalBots'));
    }

    public function telegramSave(Request $r)
    {
        Setting::updateOrCreate(['key'=>'telegram_token'], ['value'=>(string)$r->token]);
        Setting::updateOrCreate(['key'=>'telegram_chat_ids'], ['value'=>(string)$r->chat_ids]);
        return back()->with('ok','Primary bot settings saved');
    }

    public function telegramSaveAdditional(Request $r)
    {
        $bots = $r->get('bots', []);
        $validBots = [];
        
        foreach ($bots as $bot) {
            if (!empty($bot['token']) && !empty($bot['name'])) {
                $validBots[] = [
                    'name' => $bot['name'],
                    'token' => $bot['token'],
                    'chat_ids' => $bot['chat_ids'] ?? ''
                ];
            }
        }
        
        Setting::updateOrCreate(
            ['key' => 'telegram_additional_bots'],
            ['value' => json_encode($validBots)]
        );
        
        return back()->with('ok', 'Additional bots saved');
    }

    public function telegramTest(Request $r)
    {
        $message = $r->get('test_message', 'Test notification');
        try {
            $bot = app(TelegramBot::class);
            $result = $bot->broadcastMessage($message);
            return back()->with('ok', "Test message sent successfully to {$result} recipients");
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to send test message: ' . $e->getMessage());
        }
    }

    /* ================= WHATSAPP ================= */
    public function whatsapp()
    {
        $url   = optional(Setting::firstWhere('key','wa_api_url'))->value;
        $token = optional(Setting::firstWhere('key','wa_token'))->value;
        $to    = optional(Setting::firstWhere('key','wa_default_to'))->value;
        return view('settings.whatsapp', compact('url','token','to'));
    }
    public function whatsappSave(Request $r)
    {
        Setting::updateOrCreate(['key'=>'wa_api_url'],    ['value'=>(string)$r->api_url]);
        Setting::updateOrCreate(['key'=>'wa_token'],      ['value'=>(string)$r->token]);
        Setting::updateOrCreate(['key'=>'wa_default_to'], ['value'=>(string)$r->default_to]);
        return back()->with('ok','Saved');
    }

    /* ================= PAYMENT (Gateway + Rekening/E-wallet) ================= */
    public function payment()
    {
        $server_key    = env('MIDTRANS_SERVER_KEY',  optional(Setting::firstWhere('key','midtrans_server_key'))->value);
        $client_key    = env('MIDTRANS_CLIENT_KEY',  optional(Setting::firstWhere('key','midtrans_client_key'))->value);
        $is_production = (bool) filter_var(
            env('MIDTRANS_IS_PRODUCTION', optional(Setting::firstWhere('key','midtrans_is_production'))->value),
            FILTER_VALIDATE_BOOLEAN
        );

        $bank_bca_no       = optional(Setting::firstWhere('key','bank_bca_no'))->value;
        $bank_bca_name     = optional(Setting::firstWhere('key','bank_bca_name'))->value;
        $bank_bri_no       = optional(Setting::firstWhere('key','bank_bri_no'))->value;
        $bank_bri_name     = optional(Setting::firstWhere('key','bank_bri_name'))->value;
        $bank_mandiri_no   = optional(Setting::firstWhere('key','bank_mandiri_no'))->value;
        $bank_mandiri_name = optional(Setting::firstWhere('key','bank_mandiri_name'))->value;

        $ewallet_gopay_no   = optional(Setting::firstWhere('key','ewallet_gopay_no'))->value;
        $ewallet_gopay_name = optional(Setting::firstWhere('key','ewallet_gopay_name'))->value;
        $ewallet_ovo_no     = optional(Setting::firstWhere('key','ewallet_ovo_no'))->value;
        $ewallet_ovo_name   = optional(Setting::firstWhere('key','ewallet_ovo_name'))->value;
        $ewallet_dana_no    = optional(Setting::firstWhere('key','ewallet_dana_no'))->value;
        $ewallet_dana_name  = optional(Setting::firstWhere('key','ewallet_dana_name'))->value;

        $gopay_qr_url = optional(Setting::firstWhere('key','ewallet_gopay_qr_url'))->value;
        $ovo_qr_url   = optional(Setting::firstWhere('key','ewallet_ovo_qr_url'))->value;
        $dana_qr_url  = optional(Setting::firstWhere('key','ewallet_dana_qr_url'))->value;

        return view('settings.payment', compact(
            'server_key','client_key','is_production',
            'bank_bca_no','bank_bca_name','bank_bri_no','bank_bri_name','bank_mandiri_no','bank_mandiri_name',
            'ewallet_gopay_no','ewallet_gopay_name','ewallet_ovo_no','ewallet_ovo_name','ewallet_dana_no','ewallet_dana_name',
            'gopay_qr_url','ovo_qr_url','dana_qr_url'
        ));
    }

    public function paymentSave(Request $r)
    {
        Setting::updateOrCreate(['key'=>'midtrans_server_key'],    ['value'=>(string)$r->server_key]);
        Setting::updateOrCreate(['key'=>'midtrans_client_key'],    ['value'=>(string)$r->client_key]);
        Setting::updateOrCreate(['key'=>'midtrans_is_production'], ['value'=> $r->is_production ? '1' : '0']);

        $pairs = [
            'bank_bca_no'       => (string)$r->bank_bca_no,
            'bank_bca_name'     => (string)$r->bank_bca_name,
            'bank_bri_no'       => (string)$r->bank_bri_no,
            'bank_bri_name'     => (string)$r->bank_bri_name,
            'bank_mandiri_no'   => (string)$r->bank_mandiri_no,
            'bank_mandiri_name' => (string)$r->bank_mandiri_name,
            'ewallet_gopay_no'   => (string)$r->ewallet_gopay_no,
            'ewallet_gopay_name' => (string)$r->ewallet_gopay_name,
            'ewallet_ovo_no'     => (string)$r->ewallet_ovo_no,
            'ewallet_ovo_name'   => (string)$r->ewallet_ovo_name,
            'ewallet_dana_no'    => (string)$r->ewallet_dana_no,
            'ewallet_dana_name'  => (string)$r->ewallet_dana_name,
        ];
        foreach ($pairs as $k => $v) {
            Setting::updateOrCreate(['key'=>$k], ['value'=>$v]);
        }

        if ($r->hasFile('gopay_qr')) {
            $path = $r->file('gopay_qr')->storeAs('public/payment','gopay.png');
            Setting::updateOrCreate(['key'=>'ewallet_gopay_qr_url'], ['value'=>asset(str_replace('public','storage',$path))]);
        }
        if ($r->hasFile('ovo_qr')) {
            $path = $r->file('ovo_qr')->storeAs('public/payment','ovo.png');
            Setting::updateOrCreate(['key'=>'ewallet_ovo_qr_url'], ['value'=>asset(str_replace('public','storage',$path))]);
        }
        if ($r->hasFile('dana_qr')) {
            $path = $r->file('dana_qr')->storeAs('public/payment','dana.png');
            Setting::updateOrCreate(['key'=>'ewallet_dana_qr_url'], ['value'=>asset(str_replace('public','storage',$path))]);
        }

        return back()->with('ok','Pengaturan pembayaran tersimpan.');
    }

    /* ================= ROLES (yang sudah ada) ================= */
    public function roles()
    {
        $users = User::orderBy('id')->get();
        $roles = Role::pluck('name')->all();
        return view('settings.roles', compact('users','roles'));
    }
    public function rolesSave(Request $r)
    {
        $data = $r->get('roles',[]);
        foreach($data as $uid=>$roles){
            $u = User::find($uid);
            if(!$u) continue;
            $u->syncRoles(array_keys($roles));
        }
        return back()->with('ok','Roles updated');
    }

    /* ================= PERMISSIONS (BARU) ================= */

    /** daftar permission yang dipakai menu/sidebar */
    private function menuPermissions()
    {
        return [
            ['group'=>'Dashboard', 'items'=>[
                ['name'=>'view dashboard',  'label'=>'Lihat Dashboard'],
            ]],
            ['group'=>'Network', 'items'=>[
                ['name'=>'manage mikrotik', 'label'=>'Kelola Mikrotik/Network'],
                ['name'=>'view mikrotik', 'label'=>'Lihat Status Mikrotik'],
            ]],
            ['group'=>'Traffic', 'items'=>[
                ['name'=>'view traffic',    'label'=>'Lihat Traffic Monitor'],
                ['name'=>'manage traffic',  'label'=>'Kelola Traffic Rules'],
            ]],
            ['group'=>'RADIUS', 'items'=>[
                ['name'=>'manage radius',   'label'=>'Kelola RADIUS (Users/Sessions)'],
                ['name'=>'view radius',     'label'=>'Lihat RADIUS Status'],
            ]],
            ['group'=>'Billing', 'items'=>[
                ['name'=>'manage billing',  'label'=>'Kelola Billing (Plans/Invoices)'],
                ['name'=>'process payments', 'label'=>'Proses Pembayaran'],
                ['name'=>'view billing',    'label'=>'Lihat Status Billing'],
            ]],
            ['group'=>'Settings', 'items'=>[
                ['name'=>'manage settings',    'label'=>'Kelola System Settings'],
                ['name'=>'manage company',     'label'=>'Kelola Company Profile'],
                ['name'=>'manage permissions', 'label'=>'Kelola User Permissions'],
                ['name'=>'manage license',     'label'=>'Kelola License'],
                ['name'=>'manage telegram',    'label'=>'Kelola Telegram Settings'],
                ['name'=>'manage whatsapp',    'label'=>'Kelola WhatsApp Settings'],
                ['name'=>'manage payment',     'label'=>'Kelola Payment Settings'],
            ]],
            ['group'=>'Reports', 'items'=>[
                ['name'=>'view reports',     'label'=>'Lihat Laporan'],
                ['name'=>'export reports',   'label'=>'Export Laporan'],
            ]],
        ];
    }

    /** pastikan permission ada di DB */
    private function ensureMenuPermissionsExist()
    {
        foreach ($this->menuPermissions() as $grp) {
            foreach ($grp['items'] as $it) {
                Permission::firstOrCreate(['name'=>$it['name']]);
            }
        }
    }

    public function permissions()
    {
        $this->ensureMenuPermissionsExist();

        $roles  = Role::orderBy('name')->get();
        $groups = $this->menuPermissions();

        // matrix[role_id][perm_name] = true/false
        $matrix = [];
        foreach ($roles as $role) {
            $names = $role->permissions->pluck('name')->all();
            foreach ($groups as $grp) {
                foreach ($grp['items'] as $it) {
                    $matrix[$role->id][$it['name']] = in_array($it['name'], $names, true);
                }
            }
        }

        return view('settings.permissions', compact('roles','groups','matrix'));
    }

    public function permissionsSave(Request $r)
    {
        $this->ensureMenuPermissionsExist();

        $roles = Role::orderBy('name')->get();
        $posted = (array) $r->get('perm', []);

        // daftar permission yang dikelola halaman ini
        $managed = [];
        foreach ($this->menuPermissions() as $grp) {
            foreach ($grp['items'] as $it) $managed[] = $it['name'];
        }

        foreach ($roles as $role) {
            foreach ($managed as $pname) {
                $checked = !empty($posted[$pname][$role->id]);
                if ($checked) {
                    if (!$role->hasPermissionTo($pname)) {
                        $role->givePermissionTo($pname);
                    }
                } else {
                    if ($role->hasPermissionTo($pname)) {
                        $role->revokePermissionTo($pname);
                    }
                }
            }
        }

        return back()->with('ok','Permissions updated');
    }
}
