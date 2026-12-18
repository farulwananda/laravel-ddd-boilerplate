<?php

use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Order\Domain\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Lang;
use Symfony\Component\Finder\Finder;

/** @return list<FormRequest> every Form Request of every module, built as an empty POST */
function moduleFormRequests(): array
{
    $requests = [];
    foreach (Finder::create()->files()->in(app_path('Modules'))->path('/Requests/')->name('*.php') as $file) {
        $class = 'App\\Modules\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
        if (is_subclass_of($class, FormRequest::class)) {
            $requests[] = $class::create('/', 'POST')->setContainer(app());
        }
    }

    return $requests;
}

/** @return iterable<SplFileInfo> the PHP that writes API responses and emails */
function messageSourceFiles(): iterable
{
    return Finder::create()->files()->name('*.php')->in([app_path(), base_path('routes'), base_path('bootstrap'), resource_path('views')])
        ->exclude(['Console', 'cache'])->notName('console.php');
}

it('names every validated field in Indonesian', function () {
    $named = array_keys(Lang::get('validation.attributes', [], 'id'));
    $missing = [];
    foreach (moduleFormRequests() as $request) {
        foreach (array_keys($request->rules()) as $field) {
            in_array($field, [...$named, ...array_keys($request->attributes())], true) || $missing[] = class_basename($request).': '.$field;
        }
    }

    expect($missing)->toBe([]);
});

it('resolves every translation key the code uses', function () {
    $missing = [];
    foreach (messageSourceFiles() as $file) {
        preg_match_all("/__\\(\"?'?((?:api|validation|enums|mail|auth|passwords)\\.[a-z0-9_.]+)/", $file->getContents(), $matches);
        foreach ($matches[1] as $key) {
            // A key ending in a dot is completed at runtime (an enum label); those are checked below.
            str_ends_with($key, '.') || Lang::has($key, 'id', false) || $missing[] = $file->getRelativePathname().': '.$key;
        }
    }

    expect($missing)->toBe([]);
});

it('labels every order status in Indonesian', function () {
    foreach (OrderStatus::cases() as $status) {
        expect($status->label())->not->toStartWith('enums.');
    }
});

it('writes no English message literals for people from code', function () {
    // A capitalised literal with spaces and an English function word is a sentence. Developer-facing exceptions
    // (rendered as a generic 500), log lines and the gateway's own protocol texts may stay English.
    $english = '/\b(the|is|are|has|have|must|cannot|only|your|please|not|already|successful(ly)?|invalid|this|was|to|of|for|with|try|again|unavailable|created|updated|deleted)\b/i';
    $developerCalls = ['LogicException', 'InvalidArgumentException', 'RuntimeException', 'PaymentGatewayException', 'TransportException', 'warning', 'info', 'error', 'debug', 'log', 'json'];
    $found = [];
    foreach (messageSourceFiles() as $file) {
        $tokens = token_get_all($file->getContents());
        foreach ($tokens as $i => $token) {
            if (! is_array($token) || $token[0] !== T_CONSTANT_ENCAPSED_STRING) {
                continue;
            }
            $text = substr($token[1], 1, -1);
            if (! preg_match('/^[A-Z]\S*( +\S+)+/', $text) || ! preg_match($english, $text)) {
                continue;
            }
            // The function or class the literal is passed to.
            $depth = 0;
            $call = '';
            for ($j = $i - 1; $j >= 0 && $call === ''; $j--) {
                if ($tokens[$j] === ')') {
                    $depth++;
                } elseif ($tokens[$j] === '(' && $depth-- === 0) {
                    for ($k = $j - 1; $k >= 0 && $call === ''; $k--) {
                        $call = is_array($tokens[$k]) && $tokens[$k][0] === T_WHITESPACE ? '' : ltrim(is_array($tokens[$k]) ? $tokens[$k][1] : $tokens[$k], '\\');
                    }
                    break;
                }
            }
            in_array($call, $developerCalls, true) || $found[] = $file->getRelativePathname().':'.$token[2].' '.$text;
        }
    }

    expect($found)->toBe([]);
});

it('answers validation errors in natural Indonesian', function () {
    $this->postJson('/api/v1/auth/login')->assertUnprocessable()
        ->assertJsonPath('message', 'Ada data yang perlu diperbaiki.')
        ->assertJsonPath('data.email.0', 'Email wajib diisi.')
        ->assertJsonPath('data.password.0', 'Kata sandi wajib diisi.');

    $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password', 'device_name' => 'web'])
        ->assertUnprocessable()->assertJsonPath('data.email.0', 'Email atau kata sandi salah.');

    $this->postJson('/api/v1/auth/register', ['name' => 'Budi', 'email' => 'bukan-email', 'password' => 'rahasia123', 'password_confirmation' => 'beda', 'device_name' => 'web'])
        ->assertJsonPath('data.email.0', 'Format email tidak valid. Contoh: nama@email.com.')
        ->assertJsonPath('data.password.0', 'Konfirmasi kata sandi tidak sama.');

    $customer = User::factory()->create();
    $product = Product::factory()->create(['name' => 'Kopi Gayo', 'stock' => 1]);
    $this->actingAsApi($customer)->postJson('/api/v1/orders', ['items' => [['product_id' => 'bukan-id', 'quantity' => 0]]])
        ->assertJsonPath('data', [
            'items.0.product_id' => ['Produk yang dipilih tidak ditemukan.'],
            'items.0.quantity' => ['Jumlah produk minimal 1.'],
        ]);
    $this->actingAsApi($customer)->postJson('/api/v1/orders', ['items' => [['product_id' => $product->public_id, 'quantity' => 3]]])
        ->assertJsonPath('data.items.0', 'Stok Kopi Gayo tinggal 1.');
    $this->actingAsApi($customer)->postJson('/api/v1/orders/'.$product->public_id.'/payments', ['method' => 'virtual_account'])
        ->assertJsonPath('data.bank.0', 'Pilih bank untuk pembayaran virtual account.');
});

it('answers other errors in Indonesian', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('message', 'Silakan masuk terlebih dahulu.');
    $this->getJson('/api/v1/products/01jfx3k9q2m8zb7t4r6wn5yh0c')->assertNotFound()->assertJsonPath('message', 'Data tidak ditemukan.');
    $this->actingAsApi(User::factory()->withRole(Role::Support)->create())->postJson('/api/backoffice/v1/categories', ['name' => 'Teh'])
        ->assertForbidden()->assertJsonPath('message', 'Kamu tidak memiliki akses.');
});
